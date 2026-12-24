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

/** محتوای کادر سبد. */
function classicnav_basket() {
	classicnav_quiet( 'cart' );
	$cart = WC()->cart;
	if ( $cart->is_empty() ) {
		return classicnav_hook_html( 'woocommerce_cart_is_empty' ) . sprintf( '<p>سبد خرید خالی است.</p><a data-empty-shop href="%s">ادامه خرید از ویترین</a>', esc_url( classicnav_shop_url() ) );
	}
	$html  = classicnav_hook_html( 'woocommerce_before_cart' ) . classicnav_hook_html( 'woocommerce_before_cart_table' ) . classicnav_hook_html( 'woocommerce_before_cart_contents' );
	classicnav_prime( array_column( $cart->get_cart(), 'product_id' ) );
	foreach ( $cart->get_cart() as $key => $row ) {
		$item = classicnav_item( 'pid', $row['product_id'] );
		if ( ! $item ) {
			continue;
		}
		$html .= sprintf(
			'<div class="item">%s<div><a href="%s">%s</a>%s<br><span>%s عدد · %s</span>%s</div><button class="remove" data-remove="%s" data-title="%s" aria-label="%s">حذف</button></div>',
			$item['thumb'] ? '<img alt="" src="' . esc_url( $item['thumb'] ) . '">' : '',
			esc_url( $item['url'] ),
			esc_html( $item['name'] ),
			classicnav_hook_html( 'woocommerce_after_cart_item_name', $row, $key ),
			esc_html( classicnav_number( $row['quantity'] ) ),
			esc_html( classicnav_money( $row['data']->get_price() ) ),
			classicnav_quantity( $item, $row['quantity'] ),
			esc_attr( $item['id'] ),
			esc_attr( $item['name'] ),
			esc_attr( 'حذف ' . $item['name'] )
		);
	}
	foreach ( array( 'cart_contents', 'cart_coupon', 'cart_actions', 'after_cart_contents', 'after_cart_table', 'before_cart_collaterals', 'cart_collaterals', 'before_cart_totals', 'cart_totals_before_shipping', 'cart_totals_after_shipping', 'cart_totals_before_order_total' ) as $hook ) {
		$html .= classicnav_hook_html( 'woocommerce_' . $hook );
	}
	$html .= sprintf( '<p>جمع کالاها <strong>%s</strong></p>', esc_html( classicnav_money( $cart->get_total( 'edit' ) ) ) );
	$html .= classicnav_hook_html( 'woocommerce_cart_totals_after_order_total' );
	$html .= sprintf( '<p>ارسال با پست پیشتاز رایگان است.%s</p><button id="next">ادامه سفارش</button>', classicnav_confirms_first() ? ' پرداخت پس از تأیید موجودی انجام می‌شود.' : '' );
	foreach ( array( 'proceed_to_checkout', 'after_cart_totals', 'after_cart' ) as $hook ) {
		$html .= classicnav_hook_html( 'woocommerce_' . $hook );
	}
	return $html;
}

/** آیا کارت به کارت اول منتظر تأیید موجودی می‌ماند؟ (تنظیم افزونه‌ی کارت به کارت) */
function classicnav_confirms_first() {
	return ! function_exists( 'cncr_confirm_first' ) || cncr_confirm_first();
}

// افزودن و حذف بدون بارگذاری دوباره‌ی صفحه.
add_action( 'wc_ajax_cn_bag', function () {
	// phpcs:disable WordPress.Security.NonceVerification -- مثل افزودن به سبد خود ووکامرس؛ فقط سبد همین بازدیدکننده عوض می‌شود.
	$item = classicnav_item( 'id', sanitize_text_field( wp_unslash( $_POST['id'] ?? '' ) ) );
	$op   = sanitize_key( $_POST['op'] ?? '' );
	$qty  = max( 1, absint( $_POST['qty'] ?? 1 ) );
	// phpcs:enable
	$cart = WC()->cart;
	$ok   = false;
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
	}
	wc_clear_notices();
	$cart->calculate_totals();
	wp_send_json( array( 'ok' => (bool) $ok, 'bag' => classicnav_bag(), 'basket' => classicnav_basket() ) );
} );
