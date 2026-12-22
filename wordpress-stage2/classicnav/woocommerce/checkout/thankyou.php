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
	echo '<p>سفارش پیدا نشد.</p>';
}
