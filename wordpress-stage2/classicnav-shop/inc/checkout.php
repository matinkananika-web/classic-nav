<?php
/**
 * فرم گیرنده، بررسی آن در سرور و کد رهگیری پست.
 */

defined( 'ABSPATH' ) || exit;

/** پنج خانه‌ی فرم سایت؛ کشور همیشه ایران است. */
add_filter( 'woocommerce_checkout_fields', function ( $fields ) {
	$keep = array( 'billing_first_name', 'billing_last_name', 'billing_address_1', 'billing_postcode', 'billing_phone' );
	$out  = array();
	foreach ( $keep as $key ) {
		$out[ $key ] = array_merge( $fields['billing'][ $key ] ?? array( 'type' => 'text' ), array( 'required' => false, 'validate' => array() ) );
	}
	$fields['billing']  = $out;
	$fields['shipping'] = array();
	$fields['order']    = array();
	return $fields;
}, 50 );
add_filter( 'woocommerce_enable_order_notes_field', '__return_false' );
add_filter( 'woocommerce_cart_needs_shipping_address', '__return_false' );
add_filter( 'default_checkout_billing_country', fn() => 'IR' );
add_filter( 'woocommerce_customer_default_location', fn() => 'IR' );

add_filter( 'woocommerce_checkout_posted_data', function ( $data ) {
	foreach ( array( 'billing_phone', 'billing_postcode' ) as $key ) {
		$data[ $key ] = preg_replace( '/[\s-]/', '', cns_en_digits( $data[ $key ] ?? '' ) );
	}
	$data['billing_country'] = 'IR';
	return $data;
} );

/** همان بررسی‌ها و همان پیام‌های سایت، این بار سمت سرور. */
function cns_check_recipient( array $d ) {
	if ( '' === trim( $d['billing_first_name'] ?? '' ) || '' === trim( $d['billing_last_name'] ?? '' ) || mb_strlen( trim( $d['billing_address_1'] ?? '' ) ) < 12 ) {
		return 'نام، نام خانوادگی و نشانی کامل را وارد کنید.';
	}
	if ( ! preg_match( '/^\d{10}$/', $d['billing_postcode'] ?? '' ) ) {
		return 'کد پستی ۱۰ رقمی را بررسی کنید.';
	}
	if ( ! preg_match( '/^09\d{9}$/', $d['billing_phone'] ?? '' ) ) {
		return 'شماره موبایل ۱۱ رقمی را بررسی کنید.';
	}
	return '';
}
add_action( 'woocommerce_after_checkout_validation', function ( $data, WP_Error $errors ) {
	$message = cns_check_recipient( $data );
	if ( $message ) {
		$errors->add( 'classicnav', $message );
	}
}, 10, 2 );

add_action( 'woocommerce_checkout_create_order', function ( WC_Order $order, $data ) {
	$order->set_billing_country( 'IR' );
	$order->set_shipping_first_name( $data['billing_first_name'] );
	$order->set_shipping_last_name( $data['billing_last_name'] );
	$order->set_shipping_address_1( $data['billing_address_1'] );
	$order->set_shipping_postcode( $data['billing_postcode'] );
	$order->set_shipping_country( 'IR' );
	$user = wp_get_current_user();
	if ( $user->exists() && $user->user_email && ! $order->get_billing_email() ) {
		$order->set_billing_email( $user->user_email );
	}
}, 10, 2 );

/** کد رهگیری پست در صفحه‌ی ویرایش سفارش؛ بعد از «ارسال شده» به خریدار نشان داده می‌شود. */
add_action( 'woocommerce_admin_order_data_after_shipping_address', function ( WC_Order $order ) {
	woocommerce_wp_text_input( array( 'id' => '_cn_tracking', 'label' => 'کد رهگیری پست', 'value' => $order->get_meta( '_cn_tracking' ), 'wrapper_class' => 'form-field-wide' ) );
} );
add_action( 'woocommerce_process_shop_order_meta', function ( $order_id ) {
	if ( ! isset( $_POST['_cn_tracking'] ) || ! current_user_can( 'edit_shop_orders' ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- ووکامرس nonce را بررسی کرده است.
		return;
	}
	$order = wc_get_order( $order_id );
	$order->update_meta_data( '_cn_tracking', sanitize_text_field( wp_unslash( $_POST['_cn_tracking'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$order->save();
	cns_sms_tracking( $order );
}, 60 );
