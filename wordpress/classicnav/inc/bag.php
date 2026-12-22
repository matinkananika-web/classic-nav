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
	$pids = array_column( WC()->cart->get_cart(), 'product_id' );
	return array_values( array_map( fn( $i ) => $i['id'], array_filter( classicnav_items(), fn( $i ) => in_array( $i['pid'], $pids, true ) ) ) );
}

/** محتوای کادر سبد. */
function classicnav_basket() {
	$cart = WC()->cart;
	if ( $cart->is_empty() ) {
		return sprintf( '<p>سبد خرید خالی است.</p><a data-empty-shop href="%s">ادامه خرید از ویترین</a>', esc_url( classicnav_shop_url() ) );
	}
	$html = '';
	foreach ( $cart->get_cart() as $row ) {
		$item = classicnav_item( 'pid', $row['product_id'] );
		if ( ! $item ) {
			continue;
		}
		$html .= sprintf(
			'<div class="item">%s<div><a href="%s">%s</a><br><span>%s عدد · %s</span></div><button class="remove" data-remove="%s" aria-label="%s">حذف</button></div>',
			$item['photos'] ? '<img alt="" src="' . esc_url( $item['photos'][0]['small'] ) . '">' : '',
			esc_url( $item['url'] ),
			esc_html( $item['name'] ),
			esc_html( classicnav_number( $row['quantity'] ) ),
			esc_html( classicnav_money( $row['data']->get_price() ) ),
			esc_attr( $item['id'] ),
			esc_attr( 'حذف ' . $item['name'] )
		);
	}
	$html .= sprintf( '<p>جمع کالاها <strong>%s</strong></p>', esc_html( classicnav_money( $cart->get_total( 'edit' ) ) ) );
	$html .= sprintf( '<p>ارسال با پست پیشتاز رایگان است.%s</p><button id="next">ادامه سفارش</button>', classicnav_confirms_first() ? ' پرداخت پس از تأیید موجودی انجام می‌شود.' : '' );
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
		$ok = in_array( $item['id'], classicnav_bag(), true ) || ( $item['checkout'] && $cart->add_to_cart( $item['pid'] ) );
	}
	wc_clear_notices();
	$cart->calculate_totals();
	wp_send_json( array( 'ok' => (bool) $ok, 'bag' => classicnav_bag(), 'basket' => classicnav_basket() ) );
} );
