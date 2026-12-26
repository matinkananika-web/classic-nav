<?php
/**
 * چهار وضعیت مستقل کالا و اجرای محدودیت خرید در سرور.
 *
 * وضعیت در _cn_status نگه داشته می‌شود. قاعده‌ی اصلی: فقط کالایی قابل خرید است که وضعیتش صریحاً «قابل خرید» باشد؛
 * کالایی که قیمت ندارد یا تعداد واقعی‌اش هنوز وارد نشده، خریدنی نیست.
 */

defined( 'ABSPATH' ) || exit;

const CNS_STATUS      = '_cn_status';
const CNS_BEFORE_SOLD = '_cn_status_before_sold'; // وضعیت پیش از تمام شدن خودکار موجودی؛ برای برگشت بعد از لغو سفارش.

const CNS_BUYABLE = 'buyable';
const CNS_INQUIRY = 'inquiry';
const CNS_NOPRICE = 'noprice';
const CNS_SOLD    = 'sold';

function cns_statuses(): array {
	return array(
		CNS_BUYABLE => 'موجود و قابل خرید',
		CNS_INQUIRY => 'قیمت‌دار، فقط استعلام',
		CNS_NOPRICE => 'بدون قیمت، استعلامی',
		CNS_SOLD    => 'فروخته‌شده و آرشیوی',
	);
}

/** وضعیت کالا. اگر وضعیتی ثبت نشده باشد، از قیمت و موجودی ووکامرس معلوم می‌شود. */
function cns_status( WC_Product $product ): string {
	if ( $product->is_type( 'variation' ) ) {
		$product = wc_get_product( $product->get_parent_id() );
		if ( ! $product ) {
			return CNS_INQUIRY;
		}
	}
	$status = (string) $product->get_meta( CNS_STATUS );
	if ( isset( cns_statuses()[ $status ] ) ) {
		return $status;
	}
	if ( 'outofstock' === $product->get_stock_status() ) {
		return CNS_SOLD;
	}
	if ( (float) $product->get_regular_price() <= 0 ) {
		return CNS_NOPRICE;
	}
	return $product->get_manage_stock() ? CNS_BUYABLE : CNS_INQUIRY;
}

/** آیا تعداد این کالا واقعی است؟ فقط کالاهای قدیمی که تعدادشان را کسی وارد نکرده، علامت «no» دارند. */
function cns_stock_confirmed( WC_Product $product ): bool {
	if ( $product->is_type( 'variation' ) ) {
		$product = wc_get_product( $product->get_parent_id() );
	}
	return $product && 'no' !== $product->get_meta( CNS_STOCK_CONFIRMED );
}

/** آیا همین حالا می‌شود این کالا را خرید؟ */
function cns_can_buy( WC_Product $product ): bool {
	return CNS_BUYABLE === cns_status( $product )
		&& (float) $product->get_price() > 0
		&& $product->managing_stock()
		&& ( cns_trial() || cns_stock_confirmed( $product ) )
		&& $product->is_in_stock();
}

/* ---- محدودیت خرید در سرور: دکمه، نشانی دستی، AJAX، Store API و سبدهای قدیمی همه از این‌جا رد می‌شوند. ---- */

add_filter( 'woocommerce_is_purchasable', fn( $ok, $product ) => $ok && cns_can_buy( $product ), 999, 2 );
add_filter( 'woocommerce_variation_is_purchasable', fn( $ok, $product ) => $ok && cns_can_buy( $product ), 999, 2 );

add_filter( 'woocommerce_cart_product_cannot_be_purchased_message', function ( $message, $product ) {
	return CNS_SOLD === cns_status( $product ) ? 'این کالا فروخته شده است.' : 'این کالا فقط با استعلام فروخته می‌شود.';
}, 10, 2 );

/** آخرین بررسی پیش از ثبت سفارش، با اطلاعات تازه‌ی پایگاه داده. */
add_action( 'woocommerce_check_cart_items', function () {
	foreach ( WC()->cart->get_cart() as $key => $row ) {
		$product = wc_get_product( $row['variation_id'] ? $row['variation_id'] : $row['product_id'] );
		if ( ! $product || ! cns_can_buy( $product ) ) {
			WC()->cart->remove_cart_item( $key );
			wc_add_notice( ( $product ? '«' . $product->get_name() . '» ' : 'یک کالا ' ) . 'دیگر قابل خرید نیست و از سبد برداشته شد.', 'error' );
		}
	}
}, 1 );

/* ---- هماهنگ ماندن وضعیت، قیمت و موجودی؛ در هر راه ذخیره (فرم، ویرایش سریع، درون‌ریزی، REST، سفارش). ---- */

function cns_normalize( WC_Product $product ): void {
	if ( $product->is_type( 'variation' ) ) {
		return;
	}
	$status    = $product->get_meta( CNS_STATUS );
	$status    = isset( cns_statuses()[ $status ] ) ? $status : cns_status( $product );
	$has_price = $product->is_type( 'simple' ) ? (float) $product->get_regular_price( 'edit' ) > 0 : (float) $product->get_price( 'edit' ) > 0;

	// تعداد را کارمند از هر راهی (ویرایش سریع، REST) عوض کرد؛ پس دیگر نامشخص نیست. کالای بی‌تعداد خریدنی نمی‌شود و عددی هم ساخته نمی‌شود.
	if ( $product->get_id() && array_key_exists( 'stock_quantity', $product->get_changes() ) && null !== $product->get_stock_quantity( 'edit' )
		&& 'no' === $product->get_meta( CNS_STOCK_CONFIRMED ) && current_user_can( 'edit_products' ) && ! doing_action( 'wp_ajax_woocommerce_do_ajax_product_import' ) ) {
		$product->update_meta_data( CNS_STOCK_CONFIRMED, 'yes' );
	}
	$product->set_backorders( 'no' );

	$empty = $product->get_manage_stock( 'edit' )
		? (float) $product->get_stock_quantity( 'edit' ) <= 0
		: 'outofstock' === $product->get_stock_status( 'edit' );

	if ( $empty && CNS_SOLD !== $status ) {
		// آخرین عدد فروخته شد.
		$product->update_meta_data( CNS_BEFORE_SOLD, $status );
		$status = CNS_SOLD;
	} elseif ( ! $empty && CNS_SOLD === $status ) {
		$before = $product->get_meta( CNS_BEFORE_SOLD );
		if ( isset( cns_statuses()[ $before ] ) ) {
			// سفارش لغو شد یا مدیر دوباره موجودی گذاشت.
			$product->delete_meta_data( CNS_BEFORE_SOLD );
			$status = $before;
		} elseif ( $product->get_manage_stock( 'edit' ) ) {
			$product->set_stock_quantity( 0 ); // مدیر خودش آرشیو کرده است.
			$product->set_stock_status( 'outofstock' );
		} else {
			$product->set_stock_status( 'outofstock' );
		}
	}

	// قیمت و وضعیت با هم بخوانند. کالای بی‌قیمت با گرفتن قیمت خریدنی می‌شود؛ «فقط استعلام» انتخاب خود مدیر است و می‌ماند.
	if ( CNS_SOLD !== $status ) {
		if ( ! $has_price ) {
			$status = CNS_NOPRICE;
		} elseif ( CNS_NOPRICE === $status ) {
			$status = CNS_BUYABLE;
		}
	}
	$product->update_meta_data( CNS_STATUS, $status );
}
add_action( 'woocommerce_before_product_object_save', 'cns_normalize', 99 );

/** تغییر وضعیت به خواست مدیر. */
function cns_set_status( WC_Product $product, string $status ): void {
	$current = cns_status( $product );
	if ( ! isset( cns_statuses()[ $status ] ) || $current === $status ) {
		return;
	}
	$product->delete_meta_data( CNS_BEFORE_SOLD );
	if ( CNS_SOLD === $current && ! $product->get_manage_stock( 'edit' ) ) {
		$product->set_stock_status( 'instock' );
	}
	$product->update_meta_data( CNS_STATUS, $status );
}
