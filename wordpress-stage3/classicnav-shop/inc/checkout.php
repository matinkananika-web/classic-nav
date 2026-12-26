<?php
/**
 * فرم سفارش: سفارش‌دهنده، گیرنده و نشانی. همه‌چیز در سرور دوباره بررسی می‌شود.
 *
 * موبایل این فرم فقط برای خبر دادن و تحویل همین سفارش است و به شماره‌ی ورود یا مالک حساب کاری ندارد.
 */

defined( 'ABSPATH' ) || exit;

/** خانه‌های فرم: [کلید => بیشترین طول]. کشور همیشه ایران است. */
function cns_form_fields(): array {
	return array(
		'billing_first_name' => 40,
		'billing_last_name'  => 48,
		'billing_phone'      => 20,
		'billing_state'      => 3,
		'billing_city'       => 60,
		'billing_address_1'  => 450,
		'billing_plaque'     => 20,
		'billing_unit'       => 20,
		'billing_postcode'   => 20,
	);
}
function cns_form_more(): array {
	return array(
		'cns_other'      => 1,
		'cns_to_first'   => 40,
		'cns_to_last'    => 48,
		'cns_to_phone'   => 20,
		'cns_save'       => 1,
		'order_comments' => 500,
	);
}

add_filter( 'woocommerce_checkout_fields', function ( $fields ) {
	$quiet = array( 'required' => false, 'validate' => array() );
	$out   = array();
	foreach ( cns_form_fields() as $key => $max ) {
		$out[ $key ] = array_merge( $fields['billing'][ $key ] ?? array( 'type' => 'text' ), $quiet );
	}
	$fields['billing']  = $out;
	$fields['shipping'] = array();
	$fields['order']    = array_map( fn() => array( 'type' => 'text' ) + $quiet, cns_form_more() );
	$fields['order']['order_comments']['type'] = 'textarea';
	return $fields;
}, 50 );
add_filter( 'woocommerce_cart_needs_shipping_address', '__return_false' );
add_filter( 'default_checkout_billing_country', fn() => 'IR' );
add_filter( 'woocommerce_customer_default_location', fn() => 'IR' );

/** موبایل با رقم فارسی، فاصله، +۹۸ یا بدون صفر اول هم پذیرفته می‌شود: 09123456789 */
function cns_mobile( $text ): string {
	return preg_replace( '/^(0098|98)?0?(?=9\d{9}$)/', '0', preg_replace( '/[\s()+-]/', '', cns_en_digits( $text ) ) );
}

add_filter( 'woocommerce_checkout_posted_data', function ( $data ) {
	foreach ( array( 'billing_phone', 'cns_to_phone' ) as $key ) {
		$data[ $key ] = cns_mobile( $data[ $key ] ?? '' );
	}
	$data['billing_postcode'] = preg_replace( '/[\s-]/', '', cns_en_digits( $data['billing_postcode'] ?? '' ) );
	foreach ( cns_form_fields() + cns_form_more() as $key => $max ) {
		$data[ $key ] = mb_substr( trim( (string) ( $data[ $key ] ?? '' ) ), 0, $max );
	}
	$data['billing_country'] = 'IR';
	return $data;
} );

/** سفارش از فرم قالب نسخه‌ی پیش آمده که استان و شهر را جدا نمی‌پرسید؛ فقط میان به‌روزرسانی. */
function cns_old_form(): bool {
	return isset( $_POST['billing_address_1'] ) && ! isset( $_POST['billing_city'] ); // phpcs:ignore WordPress.Security.NonceVerification
}

/** ایرادهای فرم: [خانه => پیام]. خالی یعنی درست است. */
function cns_recipient_errors( array $d, bool $old = false ): array {
	$get = fn( $key ) => trim( (string) ( $d[ $key ] ?? '' ) );
	$out = array();
	if ( '' === $get( 'billing_first_name' ) ) {
		$out['billing_first_name'] = 'نام را بنویسید.';
	}
	if ( '' === $get( 'billing_last_name' ) ) {
		$out['billing_last_name'] = 'نام خانوادگی را بنویسید.';
	}
	if ( ! preg_match( '/^09\d{9}$/', $get( 'billing_phone' ) ) ) {
		$out['billing_phone'] = 'شماره موبایل ۱۱ رقمی را بررسی کنید.';
	}
	if ( $get( 'cns_other' ) ) {
		if ( '' === $get( 'cns_to_first' ) ) {
			$out['cns_to_first'] = 'نام گیرنده را بنویسید.';
		}
		if ( '' === $get( 'cns_to_last' ) ) {
			$out['cns_to_last'] = 'نام خانوادگی گیرنده را بنویسید.';
		}
		if ( ! preg_match( '/^09\d{9}$/', $get( 'cns_to_phone' ) ) ) {
			$out['cns_to_phone'] = 'شماره موبایل ۱۱ رقمی گیرنده را بررسی کنید.';
		}
	}
	if ( ! $old ) {
		if ( ! isset( cns_states()[ $get( 'billing_state' ) ] ) ) {
			$out['billing_state'] = 'استان را انتخاب کنید.';
		}
		if ( mb_strlen( $get( 'billing_city' ) ) < 2 || preg_match( '/\d/', cns_en_digits( $get( 'billing_city' ) ) ) ) {
			$out['billing_city'] = 'شهر را انتخاب کنید.';
		}
		if ( '' === $get( 'billing_plaque' ) ) {
			$out['billing_plaque'] = 'پلاک را بنویسید؛ اگر ندارد بنویسید «ندارد».';
		}
	}
	if ( mb_strlen( $get( 'billing_address_1' ) ) < ( $old ? 12 : 6 ) ) {
		$out['billing_address_1'] = 'نشانی کامل را بنویسید.';
	}
	if ( ! preg_match( '/^[1-9]\d{9}$/', $get( 'billing_postcode' ) ) || preg_match( '/^(\d)\1{9}$/', $get( 'billing_postcode' ) ) ) {
		$out['billing_postcode'] = 'کد پستی ۱۰ رقمی را بررسی کنید.';
	}
	return $out;
}
function cns_check_recipient( array $d ): string {
	return implode( ' ', array_slice( cns_recipient_errors( $d, cns_old_form() || empty( $d['billing_city'] ) ), 0, 1 ) );
}
add_action( 'woocommerce_after_checkout_validation', function ( $data, WP_Error $errors ) {
	foreach ( cns_recipient_errors( $data, cns_old_form() ) as $field => $message ) {
		$errors->add( $field . '_validation', $message, array( 'id' => $field ) );
	}
}, 10, 2 );

/** «پلاک ۱۲، واحد ۳» */
function cns_plaque_text( string $plaque, string $unit ): string {
	return implode( '، ', array_filter( array( '' !== $plaque ? 'پلاک ' . $plaque : '', '' !== $unit ? 'واحد ' . $unit : '' ) ) );
}

add_action( 'woocommerce_checkout_create_order', function ( WC_Order $order, $data ) {
	$other  = ! empty( $data['cns_other'] );
	$second = cns_plaque_text( $data['billing_plaque'] ?? '', $data['billing_unit'] ?? '' );
	$order->set_billing_country( 'IR' );
	$order->set_billing_address_2( $second );
	$order->set_shipping_first_name( $other ? $data['cns_to_first'] : $data['billing_first_name'] );
	$order->set_shipping_last_name( $other ? $data['cns_to_last'] : $data['billing_last_name'] );
	$order->set_shipping_phone( $other ? $data['cns_to_phone'] : $data['billing_phone'] );
	$order->set_shipping_state( $data['billing_state'] ?? '' );
	$order->set_shipping_city( $data['billing_city'] ?? '' );
	$order->set_shipping_address_1( $data['billing_address_1'] );
	$order->set_shipping_address_2( $second );
	$order->set_shipping_postcode( $data['billing_postcode'] );
	$order->set_shipping_country( 'IR' );
	if ( $other ) {
		$order->update_meta_data( '_cns_other', 1 );
	}
	$user = wp_get_current_user();
	if ( $user->exists() && $user->user_email && ! $order->get_billing_email() ) {
		$order->set_billing_email( $user->user_email );
	}
}, 10, 2 );

/** نشانی گیرنده در یک خط، برای نمایش. */
function cns_order_address( WC_Order $order ): string {
	$state = cns_states()[ $order->get_shipping_state() ] ?? '';
	$city  = $order->get_shipping_city();
	return implode( '، ', array_filter( array( $state === $city ? '' : $state, $city, $order->get_shipping_address_1(), $order->get_shipping_address_2() ) ) );
}

/** چند پیام ووکامرس که در مسیر خرید دیده می‌شوند، اگر بسته‌ی زبان فارسی نصب نباشد. */
add_filter( 'gettext_woocommerce', function ( $out, $text ) {
	return $out !== $text ? $out : ( array(
		'Sorry, your session has expired.' => 'این صفحه مدت زیادی باز مانده است. صفحه را تازه کنید و دوباره ادامه دهید.',
		'Not enough units of %s are available in stock to fulfil this order.' => '«%s» همین حالا برای خریدار دیگری کنار گذاشته شد. اگر پرداختش کامل نشود، دوباره موجود می‌شود.',
		'Sorry, we do not have enough "%1$s" in stock to fulfill your order (%2$s available). We apologize for any inconvenience caused.' => 'از «%1$s» فقط %2$s عدد موجود است. تعداد را در سبد کمتر کنید.',
		'An item which is no longer available was removed from your cart.' => 'یکی از کالاها دیگر در فروشگاه نیست و از سبد برداشته شد.',
		'Return to shop'                   => 'بازگشت به ویترین',
		'We were unable to process your order, please try again.' => 'سفارش ثبت نشد. دوباره تلاش کنید.',
	)[ $text ] ?? $out );
}, 10, 2 );
