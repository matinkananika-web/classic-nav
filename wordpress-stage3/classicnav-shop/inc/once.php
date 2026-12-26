<?php
/**
 * یک سفارش از یک فرم: زدن چندباره‌ی دکمه یا فرستادن دوباره بعد از قطع اینترنت، سفارش دوم نمی‌سازد.
 * هر فرم یک نشان تصادفی دارد. درخواست‌های هم‌نشان پشت سر هم بررسی می‌شوند و دومی به همان سفارش اول می‌رسد.
 */

defined( 'ABSPATH' ) || exit;

const CNS_ONCE = '_cns_once';

function cns_once_field(): string {
	return '<input type="hidden" name="cns_once" value="' . esc_attr( bin2hex( random_bytes( 16 ) ) ) . '">';
}
function cns_once_posted(): string {
	$once = $_POST['cns_once'] ?? ''; // phpcs:ignore WordPress.Security -- قالبش همین پایین بررسی می‌شود.
	return is_string( $once ) && preg_match( '/^[0-9a-f]{32}$/', $once ) ? $once : '';
}

/** پیش از کار خود ووکامرس، هم در فرستادن با جاوااسکریپت و هم بدون آن. */
function cns_once_check(): void {
	global $wpdb;
	$once = cns_once_posted();
	if ( '' === $once || ( ! isset( $_POST['woocommerce_checkout_place_order'] ) && ! wp_doing_ajax() && 'checkout' !== ( $_GET['wc-ajax'] ?? '' ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$free = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 25)', 'cns_f_' . $once ) ); // phpcs:ignore WordPress.DB
	$ids  = $free ? wc_get_orders( array( 'meta_key' => CNS_ONCE, 'meta_value' => $once, 'limit' => 1, 'return' => 'ids', 'status' => array_diff( array_keys( wc_get_order_statuses() ), array( 'wc-pending', 'wc-failed', 'wc-checkout-draft' ) ) ) ) : array(); // phpcs:ignore WordPress.DB.SlowDBQuery
	if ( $free && ! $ids ) {
		return; // قفل تا پایان همین درخواست می‌ماند.
	}
	$order = $ids ? wc_get_order( $ids[0] ) : null;
	$to    = $order ? $order->get_checkout_order_received_url() : wc_get_checkout_url();
	if ( 'checkout' === ( $_GET['wc-ajax'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_send_json( $order ? array( 'result' => 'success', 'redirect' => $to ) : array( 'result' => 'failure', 'messages' => '<ul class="woocommerce-error"><li>سفارش شما در حال ثبت است. چند لحظه بعد دوباره دکمه را بزنید.</li></ul>' ) );
	}
	wp_safe_redirect( $to );
	exit;
}
add_action( 'wc_ajax_checkout', 'cns_once_check', 1 );
add_action( 'wp_loaded', fn() => isset( $_POST['woocommerce_checkout_place_order'] ) && ! wp_doing_ajax() && ! isset( $_GET['wc-ajax'] ) && cns_once_check(), 15 ); // phpcs:ignore WordPress.Security.NonceVerification

add_action( 'woocommerce_checkout_create_order', function ( WC_Order $order ) {
	$once = cns_once_posted();
	if ( '' !== $once ) {
		$order->update_meta_data( CNS_ONCE, $once );
	}
}, 12 );

/* ---- قیمت: آنچه خریدار دیده با آنچه سفارش می‌شود یکی باشد ---- */

const CNS_SEEN = 'cns_seen'; // قیمتی که این بازدیدکننده در سبد دیده است.

add_filter( 'woocommerce_add_cart_item', function ( $row ) {
	$row[ CNS_SEEN ] = (float) $row['data']->get_price();
	return $row;
} );

/** کالاهایی که قیمتشان بعد از افزودن به سبد عوض شده: [کلید => [قبلی، تازه]] */
function cns_price_changes(): array {
	$out = array();
	foreach ( WC()->cart->get_cart() as $key => $row ) {
		$now = (float) $row['data']->get_price();
		if ( isset( $row[ CNS_SEEN ] ) && abs( $row[ CNS_SEEN ] - $now ) > 0.001 ) {
			$out[ $key ] = array( (float) $row[ CNS_SEEN ], $now );
		}
	}
	return $out;
}
/** بعد از آنکه تغییر به خریدار نشان داده شد. */
function cns_prices_seen(): void {
	foreach ( array_keys( cns_price_changes() ) as $key ) {
		WC()->cart->cart_contents[ $key ][ CNS_SEEN ] = (float) WC()->cart->cart_contents[ $key ]['data']->get_price();
	}
	WC()->cart->set_session();
}

add_action( 'woocommerce_after_checkout_validation', function ( $data, WP_Error $errors ) {
	$changes = cns_price_changes();
	if ( ! $changes ) {
		return;
	}
	$names = array_map( fn( $key ) => '«' . WC()->cart->get_cart_item( $key )['data']->get_name() . '»', array_keys( $changes ) );
	$errors->add( 'cns_price', 'قیمت ' . implode( '، ', $names ) . ' همین حالا عوض شد. مبلغ تازه را ببینید و اگر موافقید دوباره ثبت کنید.' );
	cns_prices_seen();
	WC()->session->set( 'refresh_totals', true );
}, 5, 2 );
