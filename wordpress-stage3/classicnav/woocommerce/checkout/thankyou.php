<?php
/**
 * وضعیت سفارش بعد از ثبت.
 *
 * @version 11.2.0
 */
defined( 'ABSPATH' ) || exit;

if ( $order ) {
	do_action( 'woocommerce_before_thankyou', $order->get_id() );
	classicnav_order_view( $order );
} else {
	printf( '<div class="bag-empty"><h1>سفارش پیدا نشد</h1><p>اگر با حساب خرید کرده‌اید وارد شوید؛ وگرنه لینک پیامک سفارش را باز کنید یا با شماره‌ی سفارش و موبایل پیگیری کنید.</p><p class="bag-empty-links"><a class="button button-dark" href="%s">پیگیری سفارش</a><a class="text-link" href="%s">ورود به حساب</a></p></div>', esc_url( cns_track_url() ), esc_url( classicnav_account_url() ) );
}
