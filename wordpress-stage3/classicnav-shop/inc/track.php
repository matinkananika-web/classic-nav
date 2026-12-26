<?php
/**
 * صفحه‌ی «پیگیری سفارش»: با شماره‌ی سفارش و موبایل. چون این دو رمز نیستند، فقط مسیر سفارش و اطلاعات مرسوله نشان داده می‌شود؛
 * نام، نشانی، مبلغ، کارت و فاکتور فقط در صفحه‌ی خود سفارش (ورود به حساب یا لینک امن) است.
 */

defined( 'ABSPATH' ) || exit;

const CNS_TRACK = 'order-tracking';

add_action( 'init', function () {
	add_rewrite_rule( '^' . CNS_TRACK . '/?$', 'index.php?cns_track=1', 'top' );
} );
add_action( 'wp_loaded', function () {
	if ( get_option( 'cns_rules' ) !== CNS_VERSION ) {
		cns_404_install();
		flush_rewrite_rules( false );
		update_option( 'cns_rules', CNS_VERSION, true );
	}
} );
add_filter( 'query_vars', fn( $vars ) => array_merge( $vars, array( 'cns_track' ) ) );

function cns_track_url(): string {
	return get_option( 'permalink_structure' ) ? home_url( user_trailingslashit( '/' . CNS_TRACK ) ) : add_query_arg( 'cns_track', 1, home_url( '/' ) );
}
function cns_is_track(): bool {
	return did_action( 'wp' ) && (bool) get_query_var( 'cns_track' );
}

add_action( 'wp', function () {
	if ( cns_is_track() && ! is_admin() ) {
		nocache_headers();
		header( 'Cache-Control: no-store, private, max-age=0' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		global $wp_query;
		$wp_query->is_home = false;
	}
} );
add_filter( 'wp_robots', fn( $robots ) => cns_is_track() ? array( 'noindex' => true, 'nofollow' => true ) : $robots, 99 );
add_filter( 'pre_get_document_title', fn( $title ) => cns_is_track() ? 'پیگیری سفارش | ' . get_bloginfo( 'name' ) : $title, 99 );

/** چند بار از یک اینترنت؛ تا کسی شماره‌ی سفارش‌ها را حدس نزند. */
function cns_track_blocked(): bool {
	$key  = 'cns_track_' . substr( cns_ip_hash(), 0, 30 );
	$used = (int) get_transient( $key );
	set_transient( $key, $used + 1, 15 * MINUTE_IN_SECONDS );
	return $used >= 12;
}

/** جواب فرم پیگیری: سفارش، یا متن خطا، یا null اگر چیزی پرسیده نشده. @return WC_Order|string|null */
function cns_track_find() {
	// phpcs:disable WordPress.Security.NonceVerification -- فقط خواندن است و چیزی را عوض نمی‌کند.
	if ( ! isset( $_POST['cns_order'], $_POST['cns_phone'] ) || ! is_string( $_POST['cns_order'] ) || ! is_string( $_POST['cns_phone'] ) ) {
		return null;
	}
	$number = preg_replace( '/\D/', '', cns_en_digits( wp_unslash( $_POST['cns_order'] ) ) );
	$phone  = preg_replace( '/\D/', '', cns_en_digits( wp_unslash( $_POST['cns_phone'] ) ) );
	// phpcs:enable
	$phone = preg_replace( '/^(0098|98)?0?(?=9\d{9}$)/', '0', $phone );
	if ( '' === $number || ! preg_match( '/^09\d{9}$/', $phone ) ) {
		return 'شماره‌ی سفارش و موبایل ۱۱ رقمی را درست بنویسید.';
	}
	if ( cns_track_blocked() ) {
		return 'چند بار پشت سر هم تلاش شده است. یک ربع بعد دوباره امتحان کنید.';
	}
	$order = strlen( $number ) < 12 ? wc_get_order( (int) $number ) : null;
	$owner = $order instanceof WC_Order ? preg_replace( '/[\s-]/', '', cns_en_digits( $order->get_billing_phone() ) ) : '';
	if ( '' === $owner || ! hash_equals( $owner, $phone ) ) {
		return 'سفارشی با این شماره و موبایل پیدا نشد. شماره‌ی سفارش در پیامک ثبت سفارش نوشته شده است.';
	}
	return $order;
}
