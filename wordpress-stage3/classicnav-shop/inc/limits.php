<?php
/**
 * جلوگیری از رزروهای غیرواقعی و سفارش‌های باز متعدد. در سرور و درست پیش از ساخته شدن سفارش بررسی می‌شود.
 */

defined( 'ABSPATH' ) || exit;

const CNS_IP = '_cns_ip'; // فقط اثر درهم‌شده‌ی IP نگه داشته می‌شود.

/** نشانی واقعی اتصال. سرآیندهایی که خود بازدیدکننده می‌تواند بنویسد به حساب نمی‌آیند. */
function cns_ip_hash(): string {
	$ip = function_exists( 'cnl_ip' ) ? cnl_ip() : sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	return $ip ? wp_hash( 'cns' . $ip ) : '';
}

/** سفارش‌هایی که کالا را نگه داشته‌اند ولی هنوز رسید یا پرداختی ندارند. */
function cns_open_orders( array $who ): int {
	$held = wc_get_orders( $who + array( 'status' => array( CNS_O_STOCK, CNS_O_PAY, 'on-hold' ), 'limit' => 200, 'return' => 'ids' ) );
	// سفارش ناتمام درگاه فقط تا پایان قفل کوتاه موجودی حساب می‌شود.
	$now = wc_get_orders( $who + array( 'status' => 'pending', 'date_created' => '>' . ( time() - HOUR_IN_SECONDS ), 'limit' => 200, 'return' => 'ids' ) );
	return count( $held ) + count( $now );
}

/** متن خطا، یا خالی اگر مانعی نیست. */
function cns_order_limit_error( string $phone, int $user_id ): string {
	global $wpdb;
	$o   = cns_options();
	$ip  = cns_ip_hash();
	$who = array_filter( array(
		$phone ? array( 'billing_phone' => $phone ) : null,
		$user_id ? array( 'customer_id' => $user_id ) : null,
	) );

	// دو درخواست هم‌زمان یک مشتری پشت سر هم بررسی می‌شوند؛ قفل با پایان همین درخواست آزاد می‌شود.
	foreach ( array_unique( array_filter( array( $phone, $user_id ? 'u' . $user_id : '', $ip ) ) ) as $key ) {
		if ( ! (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 15)', 'cns_' . substr( wp_hash( $key ), 0, 40 ) ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return 'سفارش دیگری از شما در حال ثبت است. چند لحظه بعد دوباره تلاش کنید.';
		}
	}

	foreach ( $who as $w ) {
		if ( $o['open_customer'] && cns_open_orders( $w ) >= $o['open_customer'] ) {
			return 'تعداد سفارش‌های باز به سقف رسیده است. اول سفارش‌های قبلی را کامل کنید یا با ما تماس بگیرید.';
		}
		if ( $o['noshow'] ) {
			$gone = wc_get_orders( $w + array( 'status' => 'cancelled', 'date_created' => '>' . ( time() - 30 * DAY_IN_SECONDS ), 'meta_key' => CNS_NOSHOW, 'meta_value' => '1', 'limit' => 50, 'return' => 'ids' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			if ( count( $gone ) >= $o['noshow'] ) {
				return 'برای ثبت سفارش تازه لطفاً با ما تماس بگیرید.';
			}
			// پرداخت آنلاینِ رها شده معمولاً مشکل بانک است؛ فقط وقتی پشت سر هم تکرار شود، مدتی صبر لازم است.
			$gone = wc_get_orders( $w + array( 'status' => 'cancelled', 'date_created' => '>' . ( time() - 6 * HOUR_IN_SECONDS ), 'meta_key' => CNS_NOSHOW, 'meta_value' => '2', 'limit' => 50, 'return' => 'ids' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			if ( count( $gone ) >= 5 ) {
				return 'چند سفارش شما پرداخت نشده و لغو شده است. چند ساعت بعد دوباره تلاش کنید یا با ما تماس بگیرید.';
			}
		}
	}
	if ( $o['open_ip'] && $ip && cns_open_orders( array( 'meta_key' => CNS_IP, 'meta_value' => $ip ) ) >= $o['open_ip'] ) { // phpcs:ignore WordPress.DB.SlowDBQuery
		return 'از این اینترنت سفارش‌های باز زیادی ثبت شده است. کمی بعد تلاش کنید یا با ما تماس بگیرید.';
	}
	return '';
}

add_action( 'woocommerce_after_checkout_validation', function ( $data, WP_Error $errors ) {
	if ( ! $errors->has_errors() ) {
		$message = cns_order_limit_error( (string) ( $data['billing_phone'] ?? '' ), get_current_user_id() );
		if ( $message ) {
			$errors->add( 'cns_limit', $message );
		}
	}
}, 99, 2 );

add_action( 'woocommerce_checkout_create_order', function ( WC_Order $order ) {
	$order->update_meta_data( CNS_IP, cns_ip_hash() );
} );

/** همان بررسی‌ها برای کسی که فرم سایت را دور بزند و مستقیم از Store API سفارش بدهد. */
add_action( 'woocommerce_store_api_checkout_update_order_from_request', function ( WC_Order $order, $request ) {
	if ( 'POST' !== $request->get_method() ) {
		return;
	}
	$order->set_billing_phone( preg_replace( '/[\s-]/', '', cns_en_digits( $order->get_billing_phone() ) ) );
	$order->set_billing_postcode( preg_replace( '/[\s-]/', '', cns_en_digits( $order->get_billing_postcode() ) ) );
	$message = cns_check_recipient( array(
		'billing_first_name' => $order->get_billing_first_name(),
		'billing_last_name'  => $order->get_billing_last_name(),
		'billing_address_1'  => $order->get_billing_address_1(),
		'billing_postcode'   => $order->get_billing_postcode(),
		'billing_phone'      => $order->get_billing_phone(),
	) );
	$message = $message ? $message : cns_order_limit_error( $order->get_billing_phone(), get_current_user_id() );
	if ( $message ) {
		throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'cns_checkout', esc_html( $message ), 400 );
	}
	$order->update_meta_data( CNS_IP, cns_ip_hash() );
	$order->update_meta_data( CNS_SINCE, time() );
}, 10, 2 );
