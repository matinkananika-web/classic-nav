<?php
/**
 * سبد، مشخصات گیرنده و وضعیت سفارش؛ هر سه در همان صفحه‌ی «سبد خرید» سایت.
 */

defined( 'ABSPATH' ) || exit;

// این صفحه‌ها همیشه با طرح سایت دیده می‌شوند؛ فرقی ندارد برگه بلوک داشته باشد یا کد کوتاه.
add_filter( 'template_include', function ( $template ) {
	if ( ! function_exists( 'is_woocommerce' ) ) {
		return $template;
	}
	if ( is_cart() || is_checkout() ) {
		return get_theme_file_path( 'templates/cart.php' );
	}
	if ( is_account_page() && ! is_user_logged_in() ) {
		return get_theme_file_path( 'templates/login.php' );
	}
	return $template;
}, 99 );

// سبد خالی در صفحه‌ی پرداخت، همان سبد خالی سایت است و به جای دیگری نمی‌پرد.
add_filter( 'woocommerce_checkout_redirect_empty_cart', '__return_false' );
add_filter( 'woocommerce_checkout_update_order_review_expired', '__return_false' );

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
		$data[ $key ] = preg_replace( '/[\s-]/', '', classicnav_en_digits( $data[ $key ] ?? '' ) );
	}
	$data['billing_country'] = 'IR';
	return $data;
} );

/** همان بررسی‌ها و همان پیام‌های سایت، این بار سمت سرور. */
function classicnav_check_recipient( array $d ) {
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
	$message = classicnav_check_recipient( $data );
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

add_filter( 'woocommerce_order_button_text', fn() => 'ادامه به پرداخت' );

/** متن وضعیت سفارش برای خریدار. */
function classicnav_order_status( WC_Order $order ) {
	if ( $order->has_status( 'completed' ) ) {
		$tracking = $order->get_meta( '_cn_tracking' );
		return trim( 'ارسال شد. ' . $tracking );
	}
	if ( $order->has_status( 'processing' ) ) {
		return 'واریز تأیید شد. سفارش در حال آماده‌سازی است.';
	}
	if ( $order->has_status( array( 'cancelled', 'refunded' ) ) ) {
		return 'سفارش لغو شد.';
	}
	if ( 'cncr' === $order->get_payment_method() && function_exists( 'cncr_stage' ) ) {
		return array(
			'pending' => 'در انتظار تأیید موجودی. فعلاً واریز نکنید.',
			'pay'     => 'مبلغ زیر را فقط یک بار به کارت مقصد واریز کنید و رسید را در همین صفحه بفرستید.',
			'review'  => 'رسید دریافت شد و در انتظار بررسی است. دوباره واریز نکنید.',
		)[ cncr_stage( $order ) ] ?? '';
	}
	return $order->needs_payment() ? 'پرداخت این سفارش کامل نشده است.' : 'سفارش ثبت شد و در انتظار بررسی است.';
}

/** کادر وضعیت سفارش، در صفحه‌ی بعد از ثبت سفارش. */
function classicnav_order_view( WC_Order $order ) {
	$names = array_map( fn( $i ) => $i->get_name(), $order->get_items() );
	printf( '<h2>سفارش %s</h2><p>%s</p><p>%s</p>', esc_html( $order->get_order_number() ), esc_html( implode( '، ', $names ) ), esc_html( classicnav_order_status( $order ) ) );
	printf( '<p>%s</p>', esc_html( classicnav_money( $order->get_total() ) ) );
	if ( $order->needs_payment() ) {
		printf( '<p><a href="%s">پرداخت سفارش</a></p>', esc_url( $order->get_checkout_payment_url() ) );
	}
	do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() );
	do_action( 'woocommerce_thankyou', $order->get_id() );
	printf( '<button type="button" data-refresh data-last-order="%s">به‌روزرسانی وضعیت</button>', esc_url( $order->get_checkout_order_received_url() ) );
}
// جدول ساده‌ی ووکامرس لازم نیست؛ کادر بالا همه‌چیز را دارد.
remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', 10 );

/** کد رهگیری پست در صفحه‌ی ویرایش سفارش؛ بعد از «تکمیل شده» به خریدار نشان داده می‌شود. */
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
}, 60 );
