<?php
/**
 * سبد خرید: همان سبد ووکامرس، با ظاهر و رفتار سایت.
 */

defined( 'ABSPATH' ) || exit;

/** کد کالاهای داخل سبد. */
function classicnav_bag() {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return array();
	}
	return array_values( array_filter( array_map( fn( $pid ) => classicnav_item( 'pid', $pid )['id'] ?? '', array_unique( array_column( WC()->cart->get_cart(), 'product_id' ) ) ) ) );
}

/** تعداد یک کالا در سبد؛ صفر یعنی در سبد نیست. */
function classicnav_bag_quantity( $pid ) {
	$total = 0;
	foreach ( function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart() : array() as $row ) {
		$total += $row['product_id'] === $pid ? (int) $row['quantity'] : 0;
	}
	return $total;
}

/* ---- کالایی که دیگر خریدنی نیست ---- */

add_filter( 'woocommerce_cart_item_removed_message', function ( $message, $product ) {
	return $product instanceof WC_Product ? '«' . $product->get_name() . '» دیگر قابل خرید نیست و از سبد برداشته شد.' : $message;
}, 10, 2 );

/** پیام‌های سبد: کالای برداشته‌شده، کمبود موجودی و تغییر قیمت. بعد از نشان دادن، دوباره نمی‌آیند. */
function classicnav_bag_alerts(): array {
	$out  = array();
	$cart = WC()->cart;
	foreach ( function_exists( 'cns_price_changes' ) ? cns_price_changes() : array() as $key => [ $old, $new ] ) {
		$out[] = sprintf( 'قیمت «%s» از %s به %s تغییر کرده است.', $cart->get_cart_item( $key )['data']->get_name(), classicnav_money( $old ), classicnav_money( $new ) );
	}
	if ( $out ) {
		cns_prices_seen();
	}
	foreach ( $cart->get_cart() as $row ) {
		$product = $row['data'];
		$left    = $product->managing_stock() ? (int) $product->get_stock_quantity() : 0;
		if ( ! $product->is_in_stock() || ( $product->managing_stock() && $left < 1 ) ) {
			$out[] = sprintf( '«%s» همین حالا در دسترس نیست. برای ادامه آن را از سبد بردارید یا به علاقه‌مندی‌ها ببرید.', $product->get_name() );
		} elseif ( $product->managing_stock() && $row['quantity'] > $left ) {
			$out[] = sprintf( 'از «%s» فقط %s عدد مانده است. تعداد را کم کنید.', $product->get_name(), classicnav_number( $left ) );
		}
	}
	foreach ( wc_get_notices( 'error' ) as $notice ) {
		$text = trim( wp_strip_all_tags( $notice['notice'] ) );
		if ( preg_match( '/[آ-ی]/u', $text ) && ! str_contains( implode( ' ', $out ), $text ) && ! preg_match( '/موجودی|انبار/u', $text ) ) { // کمبود موجودی را خودمان روشن‌تر گفتیم.
			$out[] = $text;
		}
	}
	wc_clear_notices();
	return $out;
}
function classicnav_alerts_html( array $alerts, bool $bad = false ): string {
	return $alerts ? '<div class="cn-alert' . ( $bad ? ' is-bad' : '' ) . '" role="alert">' . implode( '', array_map( fn( $t ) => '<p>' . esc_html( $t ) . '</p>', $alerts ) ) . '</div>' : '';
}

/* ---- بخش‌ها ---- */

/** عکس کوچک کالا، یا نشان بی‌عکس. */
function classicnav_small_photo( string $url ): string {
	return $url ? '<img alt="" loading="lazy" src="' . esc_url( $url ) . '">' : '<span class="no-thumb" aria-hidden="true">' . classicnav_icon( 'frame' ) . '</span>';
}

/** کد تخفیف فقط وقتی پرسیده می‌شود که فروشگاه کدی ساخته باشد. */
function classicnav_has_coupons(): bool {
	return wc_coupons_enabled() && ( WC()->cart->get_applied_coupons() || (int) ( wp_count_posts( 'shop_coupon' )->publish ?? 0 ) > 0 );
}

/** جمع خرید، تخفیف، ارسال و مبلغ نهایی. */
function classicnav_totals(): string {
	$cart = WC()->cart;
	$cut  = (float) $cart->get_discount_total();
	$fees = array_filter( $cart->get_fees(), fn( $fee ) => (float) $fee->total );
	[ $ship, $text, $cost ] = function_exists( 'cns_cart_shipping' ) ? cns_cart_shipping() : array( 'پست پیشتاز', 'رایگان', 0.0 );
	$html = sprintf( '<div><dt>جمع خرید</dt><dd>%s</dd></div>', esc_html( classicnav_money( $cart->get_subtotal() ) ) );
	if ( $cut > 0 ) {
		$html .= sprintf( '<div class="is-cut"><dt>تخفیف</dt><dd>%s</dd></div>', esc_html( '−' . classicnav_money( $cut ) ) );
	}
	foreach ( $fees as $fee ) {
		$html .= sprintf( '<div><dt>%s</dt><dd>%s</dd></div>', esc_html( $fee->name ), esc_html( classicnav_money( $fee->total ) ) );
	}
	if ( $ship ) {
		$html .= sprintf( '<div><dt>ارسال با %s</dt><dd>%s</dd></div>', esc_html( $ship ), esc_html( $cost > 0 ? classicnav_money( $cost ) : $text ) );
	}
	return '<dl class="flow-totals">' . $html . sprintf( '<div class="is-final"><dt>مبلغ نهایی</dt><dd>%s</dd></div>', esc_html( classicnav_money( $cart->get_total( 'edit' ) ) ) ) . '</dl>';
}

/** سبد خالی */
function classicnav_empty_bag(): string {
	return classicnav_hook_html( 'woocommerce_cart_is_empty' ) . sprintf(
		'<div class="bag-empty">%s<h1>سبد خرید شما خالی است</h1><p>هر قطعه‌ای که از ویترین انتخاب کنید، اینجا منتظر شما می‌ماند.</p><p class="bag-empty-links"><a class="button button-dark" data-empty-shop href="%s">تماشای ویترین</a><button type="button" class="text-link" data-show-saved hidden>علاقه‌مندی‌های شما</button><a class="text-link" href="%s">پیگیری سفارش</a></p></div>',
		classicnav_icon( 'coin' ),
		esc_url( classicnav_shop_url() ),
		esc_url( function_exists( 'cns_track_url' ) ? cns_track_url() : classicnav_account_url() )
	);
}

/** محتوای صفحه‌ی سبد. */
function classicnav_basket() {
	classicnav_quiet( 'cart' );
	$cart   = WC()->cart;
	$alerts = classicnav_alerts_html( classicnav_bag_alerts() );
	if ( $cart->is_empty() ) {
		return $alerts . classicnav_empty_bag();
	}
	$html = classicnav_hook_html( 'woocommerce_before_cart' ) . classicnav_hook_html( 'woocommerce_before_cart_table' ) . classicnav_hook_html( 'woocommerce_before_cart_contents' );
	$ok   = true;
	classicnav_prime( array_column( $cart->get_cart(), 'product_id' ) );
	foreach ( $cart->get_cart() as $key => $row ) {
		$item = classicnav_item( 'pid', $row['product_id'] );
		if ( ! $item ) {
			continue;
		}
		$product = $row['data'];
		$short   = ! $product->is_in_stock() || ! $product->has_enough_stock( $row['quantity'] );
		$ok      = $ok && ! $short;
		$price   = (float) $product->get_price();
		$pick    = classicnav_quantity( $item, $row['quantity'] );
		$html   .= sprintf(
			'<li class="bag-item%s"><a class="bag-photo" href="%s" tabindex="-1" aria-hidden="true">%s</a><div class="bag-text"><h2><a href="%2$s">%s</a></h2><p class="bag-code">کد کالا <bdi>%s</bdi></p>%s<div class="bag-tools">%s<button type="button" class="text-link" data-keep="%s">انتقال به علاقه‌مندی‌ها</button><a class="text-link" href="%s" data-remove="%8$s" data-title="%s" data-count="%d" aria-label="%s">حذف</a></div></div><dl class="bag-price"><div><dt>قیمت واحد</dt><dd>%s</dd></div><div><dt>قیمت کل</dt><dd>%s</dd></div></dl></li>',
			$short ? ' is-short' : '',
			esc_url( $item['url'] ),
			classicnav_small_photo( (string) $item['thumb'] ),
			esc_html( $item['name'] ),
			esc_html( strtoupper( $item['id'] ) ),
			classicnav_hook_html( 'woocommerce_after_cart_item_name', $row, $key ),
			$pick ? $pick : '<span class="bag-one">' . esc_html( classicnav_number( $row['quantity'] ) ) . ' عدد</span>',
			esc_attr( $item['id'] ),
			esc_url( wc_get_cart_remove_url( $key ) ),
			esc_attr( $item['name'] ),
			(int) $row['quantity'],
			esc_attr( 'حذف ' . $item['name'] ),
			esc_html( classicnav_money( $price ) ),
			esc_html( classicnav_money( $price * $row['quantity'] ) )
		);
	}
	$more = '';
	foreach ( array( 'cart_contents', 'cart_coupon', 'cart_actions', 'after_cart_contents', 'after_cart_table', 'before_cart_collaterals', 'cart_collaterals', 'before_cart_totals', 'cart_totals_before_shipping', 'cart_totals_after_shipping', 'cart_totals_before_order_total', 'cart_totals_after_order_total' ) as $hook ) {
		$more .= classicnav_hook_html( 'woocommerce_' . $hook );
	}
	$coupon = '';
	if ( classicnav_has_coupons() ) {
		foreach ( $cart->get_applied_coupons() as $code ) {
			$coupon .= sprintf( '<p class="coupon-on">کد <bdi>%1$s</bdi> <button type="button" class="text-link" data-uncoupon="%1$s">برداشتن</button></p>', esc_attr( $code ) );
		}
		$coupon .= '<form class="coupon" data-coupon><label for="coupon">کد تخفیف</label><div><input id="coupon" name="coupon" autocomplete="off" dir="auto" maxlength="60"><button type="submit" class="button">ثبت</button></div></form>';
	}
	$after = '';
	foreach ( array( 'proceed_to_checkout', 'after_cart_totals', 'after_cart' ) as $hook ) {
		$after .= classicnav_hook_html( 'woocommerce_' . $hook );
	}
	return sprintf(
		'<h1>سبد خرید</h1><div class="flow-grid"><div class="flow-main">%s<ul class="bag-list">%s</ul></div><aside class="flow-side"><div class="flow-sum"><h2>خلاصه‌ی خرید</h2>%s%s%s<a class="button button-dark" id="next" href="%s"%s>ادامه و تکمیل سفارش</a><p class="flow-note">کالا با افزودن به سبد رزرو نمی‌شود. با ثبت سفارش، تا پایان مهلت پرداخت برای شما کنار گذاشته می‌شود.</p>%s</div></aside></div>',
		$alerts,
		$html,
		$more,
		classicnav_totals(),
		$coupon,
		esc_url( wc_get_checkout_url() ),
		$ok ? '' : ' aria-disabled="true"',
		$after
	);
}

// افزودن و حذف بدون بارگذاری دوباره‌ی صفحه.
add_action( 'wc_ajax_cn_bag', function () {
	// phpcs:disable WordPress.Security.NonceVerification -- مثل افزودن به سبد خود ووکامرس؛ فقط سبد همین بازدیدکننده عوض می‌شود.
	$item = classicnav_item( 'id', sanitize_text_field( wp_unslash( $_POST['id'] ?? '' ) ) );
	$op   = sanitize_key( $_POST['op'] ?? '' );
	$qty  = max( 1, absint( $_POST['qty'] ?? 1 ) );
	$code = wc_format_coupon_code( wp_unslash( is_string( $_POST['id'] ?? null ) ? $_POST['id'] : '' ) );
	// phpcs:enable
	$cart = WC()->cart;
	$ok   = false;
	$say  = '';
	if ( $item && 'remove' === $op ) {
		foreach ( $cart->get_cart() as $key => $row ) {
			if ( $row['product_id'] === $item['pid'] ) {
				$cart->remove_cart_item( $key );
			}
		}
		$ok = true;
	} elseif ( $item && 'add' === $op ) {
		$ok = in_array( $item['id'], classicnav_bag(), true ) || ( $item['checkout'] && apply_filters( 'woocommerce_add_to_cart_validation', true, $item['pid'], $qty ) && $cart->add_to_cart( $item['pid'], $qty ) );
	} elseif ( $item && 'set' === $op ) {
		// موجودی از خود پایگاه داده خوانده می‌شود، همین لحظه.
		$product = wc_get_product( $item['pid'] );
		if ( $product && $product->is_purchasable() && $product->has_enough_stock( $qty ) && ( 1 === $qty || ! $product->is_sold_individually() ) ) {
			foreach ( $cart->get_cart() as $key => $row ) {
				if ( $row['product_id'] === $item['pid'] && apply_filters( 'woocommerce_update_cart_validation', true, $key, $row, $qty ) ) {
					$ok = $cart->set_quantity( $key, $qty );
				}
			}
		}
	} elseif ( 'coupon' === $op && wc_coupons_enabled() && '' !== $code ) {
		$ok  = $cart->has_discount( $code ) || $cart->apply_coupon( $code );
		$say = $ok ? '' : 'این کد تخفیف برای این سبد معتبر نیست.';
	} elseif ( 'uncoupon' === $op ) {
		$ok = $cart->remove_coupon( $code );
	}
	wc_clear_notices();
	$cart->calculate_totals();
	wp_send_json( array( 'ok' => (bool) $ok, 'say' => $say, 'bag' => classicnav_bag(), 'basket' => empty( $_POST['full'] ) ? '' : classicnav_basket() ) ); // phpcs:ignore WordPress.Security.NonceVerification
} );
