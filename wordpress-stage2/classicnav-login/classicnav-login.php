<?php
/**
 * Plugin Name: ورود با کد (کلاسیک ناو)
 * Description: ثبت‌نام و ورود مشتری با شماره‌ی موبایل یا ایمیل و کد یک‌بارمصرف، به‌جای نام کاربری و رمز. پیامک با کاوه‌نگار، آی‌پی‌پنل یا ملی‌پیامک فرستاده می‌شود. تنظیمات: ووکامرس › ورود با کد.
 * Version: 1.2.0
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * Author: Classic Nav
 * License: GPLv2 or later
 * Text Domain: classicnav-login
 */

defined( 'ABSPATH' ) || exit;

const CNL_VERSION    = '1.2.0';
const CNL_OPTION     = 'cnl_settings';
const CNL_PHONE_META = 'cnl_phone';
const CNL_CODE_TTL   = 600;  // اعتبار کد: ۱۰ دقیقه.
const CNL_RESEND     = 60;   // فاصله‌ی دو بار فرستادن به یک شماره یا ایمیل.
const CNL_TRIES      = 5;    // دفعات مجاز وارد کردن کد اشتباه.
const CNL_IP_HOURLY  = 8;    // سقف درخواست کد از یک IP در ساعت.

require __DIR__ . '/inc/sms.php';
require __DIR__ . '/inc/settings.php';
require __DIR__ . '/inc/account.php';

add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

/** تنظیمات با مقدار پیش‌فرض. */
function cnl_settings(): array {
	return wp_parse_args( get_option( CNL_OPTION, array() ), array(
		'provider' => '',
		'api_key'  => '',
		'username' => '',
		'password' => '',
		'sender'   => '',
		'template' => '',
		'param'    => 'code',
		'email'    => 'yes',
	) );
}
function cnl_phone_ready(): bool {
	$s = cnl_settings();
	return match ( $s['provider'] ) {
		'kavenegar'   => $s['api_key'] && $s['template'],
		'ippanel'     => $s['api_key'] && $s['sender'] && $s['template'],
		'melipayamak' => $s['username'] && $s['password'] && $s['template'],
		default       => false,
	};
}
function cnl_email_ready(): bool {
	return 'yes' === cnl_settings()['email'];
}

/** ۰۹۱۲…، ۹۱۲…، +98912… یا 0098912… → +98912… ؛ نامعتبر → ''. */
function cnl_phone( string $value ): string {
	$value = strtr( $value, array_combine( preg_split( '//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY ), str_split( '01234567890123456789' ) ) );
	$value = preg_replace( '/[\s()\-]/', '', $value );
	if ( str_starts_with( $value, '0098' ) ) {
		$value = '+' . substr( $value, 2 );
	} elseif ( str_starts_with( $value, '98' ) && 12 === strlen( $value ) ) {
		$value = '+' . $value;
	} elseif ( str_starts_with( $value, '09' ) ) {
		$value = '+98' . substr( $value, 1 );
	} elseif ( str_starts_with( $value, '9' ) && 10 === strlen( $value ) ) {
		$value = '+98' . $value;
	}
	return preg_match( '/^\+989\d{9}$/', $value ) ? $value : '';
}
/** +98912… → 0912… */
function cnl_local( string $phone ): string {
	return '0' . substr( $phone, 3 );
}

// ---- درخواست‌های فرم ورود (admin-ajax، برای مهمان)

add_action( 'wp_ajax_nopriv_cnl_send', 'cnl_ajax_send' );
add_action( 'wp_ajax_nopriv_cnl_verify', 'cnl_ajax_verify' );
add_action( 'wp_ajax_cnl_send', 'cnl_ajax_send' );
add_action( 'wp_ajax_cnl_verify', 'cnl_ajax_verify' );

/** شماره یا ایمیل درخواست را می‌خواند؛ [نوع، مقدار] یا خطا. */
function cnl_target(): array {
	$method = sanitize_key( wp_unslash( $_POST['method'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$raw    = sanitize_text_field( wp_unslash( $_POST['id'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( 'phone' === $method ) {
		if ( ! cnl_phone_ready() ) {
			wp_send_json_error( array( 'message' => 'ورود با شماره هنوز فعال نشده. با ایمیل وارد شوید.' ), 400 );
		}
		$phone = cnl_phone( $raw );
		if ( ! $phone ) {
			wp_send_json_error( array( 'message' => 'شماره‌ی موبایل را درست وارد کنید؛ مثل ۰۹۱۲۳۴۵۶۷۸۹.' ), 400 );
		}
		return array( 'phone', $phone );
	}
	if ( 'email' === $method ) {
		if ( ! cnl_email_ready() ) {
			wp_send_json_error( array( 'message' => 'ورود با ایمیل فعال نیست.' ), 400 );
		}
		$email = strtolower( sanitize_email( $raw ) );
		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => 'ایمیل را درست وارد کنید؛ مثل name@example.com.' ), 400 );
		}
		return array( 'email', $email );
	}
	wp_send_json_error( array( 'message' => 'درخواست نامعتبر است.' ), 400 );
}
function cnl_key( string $type, string $value ): string {
	return 'cnl_code_' . md5( $type . '|' . $value );
}
function cnl_hash( string $code, string $key ): string {
	return hash_hmac( 'sha256', $code . '|' . $key, wp_salt( 'auth' ) );
}

function cnl_ajax_send(): void {
	check_ajax_referer( 'cnl', 'nonce' );
	[ $type, $value ] = cnl_target();
	$key  = cnl_key( $type, $value );
	$prev = get_transient( $key );
	if ( $prev && time() - $prev['sent'] < CNL_RESEND ) {
		wp_send_json_error( array( 'message' => 'کد قبلی تازه فرستاده شده. یک دقیقه صبر کنید.', 'wait' => CNL_RESEND - ( time() - $prev['sent'] ) ), 429 );
	}
	$ip_key = 'cnl_ip_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$count  = (int) get_transient( $ip_key );
	if ( $count >= CNL_IP_HOURLY ) {
		wp_send_json_error( array( 'message' => 'درخواست‌ها زیاد شد. کمی بعد دوباره امتحان کنید.' ), 429 );
	}
	set_transient( $ip_key, $count + 1, HOUR_IN_SECONDS );

	$code = (string) random_int( 100000, 999999 );
	$sent = 'phone' === $type ? cnl_send_sms( $value, $code ) : cnl_send_email( $value, $code );
	if ( is_wp_error( $sent ) ) {
		wc_get_logger()->error( 'Code not sent: ' . $sent->get_error_message(), array( 'source' => 'classicnav-login' ) );
		wp_send_json_error( array( 'message' => 'phone' === $type ? 'پیامک فرستاده نشد. کمی بعد دوباره امتحان کنید یا با ایمیل وارد شوید.' : 'ایمیل فرستاده نشد. کمی بعد دوباره امتحان کنید.' ), 502 );
	}
	set_transient( $key, array( 'hash' => cnl_hash( $code, $key ), 'sent' => time(), 'tries' => 0 ), CNL_CODE_TTL );
	wp_send_json_success( array( 'to' => 'phone' === $type ? cnl_local( $value ) : $value, 'wait' => CNL_RESEND ) );
}

function cnl_ajax_verify(): void {
	check_ajax_referer( 'cnl', 'nonce' );
	[ $type, $value ] = cnl_target();
	$code = preg_replace( '/\D/', '', strtr( (string) wp_unslash( $_POST['code'] ?? '' ), array_combine( preg_split( '//u', '۰۱۲۳۴۵۶۷۸۹', -1, PREG_SPLIT_NO_EMPTY ), str_split( '0123456789' ) ) ) ); // phpcs:ignore
	$key  = cnl_key( $type, $value );
	$row  = get_transient( $key );
	if ( ! $row ) {
		wp_send_json_error( array( 'message' => 'وقت کد تمام شده. دوباره بفرستید.' ), 400 );
	}
	if ( ! hash_equals( $row['hash'], cnl_hash( $code, $key ) ) ) {
		$row['tries']++;
		if ( $row['tries'] >= CNL_TRIES ) {
			delete_transient( $key );
			wp_send_json_error( array( 'message' => 'کد چند بار اشتباه وارد شد. کد تازه بفرستید.' ), 400 );
		}
		set_transient( $key, $row, CNL_CODE_TTL );
		wp_send_json_error( array( 'message' => 'کد درست نیست.' ), 400 );
	}
	delete_transient( $key );

	$user = cnl_find_user( $type, $value );
	$new  = false;
	if ( ! $user ) {
		$user = cnl_create_user( $type, $value );
		$new  = true;
		if ( is_wp_error( $user ) ) {
			wp_send_json_error( array( 'message' => 'ساختن حساب انجام نشد. دوباره امتحان کنید.' ), 500 );
		}
	}
	if ( cnl_is_staff( $user ) ) {
		// مدیر سایت، مدیر فروشگاه و همه‌ی کارکنان فقط با رمز وارد می‌شوند.
		wp_send_json_error( array( 'message' => 'برای این حساب از صفحه‌ی ورود مدیر استفاده کنید.' ), 403 );
	}
	wp_set_current_user( $user->ID );
	wp_set_auth_cookie( $user->ID, true, is_ssl() );
	do_action( 'wp_login', $user->user_login, $user );

	$redirect = ( $new || ! $user->first_name ) ? add_query_arg( 'welcome', '1', wc_get_account_endpoint_url( 'edit-account' ) ) : wc_get_page_permalink( 'myaccount' );
	$to       = isset( $_POST['redirect'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['redirect'] ) ), '' ) : ''; // phpcs:ignore
	wp_send_json_success( array( 'redirect' => $to && ! $new ? $to : $redirect ) );
}

/** هر کسی که به پیشخوان یا مدیریت فروشگاه دسترسی دارد. */
function cnl_is_staff( WP_User $user ): bool {
	foreach ( array( 'manage_options', 'manage_woocommerce', 'edit_shop_orders', 'edit_posts', 'edit_products', 'list_users' ) as $cap ) {
		if ( user_can( $user, $cap ) ) {
			return true;
		}
	}
	return false;
}

function cnl_find_user( string $type, string $value ): ?WP_User {
	if ( 'email' === $type ) {
		return get_user_by( 'email', $value ) ?: null;
	}
	$found = get_users( array( 'meta_key' => CNL_PHONE_META, 'meta_value' => $value, 'number' => 1 ) ); // phpcs:ignore
	// شماره‌ی صورتحساب تأیید نشده است (شاید شماره‌ی گیرنده‌ی هدیه باشد)؛ پس با آن وارد حساب کسی نمی‌شویم.
	return $found[0] ?? null;
}

function cnl_create_user( string $type, string $value ) {
	$base  = 'phone' === $type ? 'c' . substr( $value, 3 ) : sanitize_user( current( explode( '@', $value ) ), true );
	$login = $base ?: 'customer';
	for ( $i = 2; username_exists( $login ); $i++ ) {
		$login = $base . $i;
	}
	$id = wp_insert_user( array(
		'user_login' => $login,
		'user_pass'  => wp_generate_password( 32, true, true ),
		'user_email' => 'email' === $type ? $value : '',
		'role'       => 'customer',
	) );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	if ( 'phone' === $type ) {
		update_user_meta( $id, CNL_PHONE_META, $value );
		update_user_meta( $id, 'billing_phone', cnl_local( $value ) );
	} else {
		update_user_meta( $id, 'billing_email', $value );
	}
	do_action( 'woocommerce_created_customer', $id, array(), false );
	return get_user_by( 'id', $id );
}

function cnl_send_email( string $email, string $code ) {
	$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$body = '<div dir="rtl" style="font-family:Tahoma,sans-serif;font-size:15px;line-height:2">'
		. '<p>کد ورود شما به ' . esc_html( $site ) . ':</p>'
		. '<p style="font-size:28px;font-weight:bold;letter-spacing:6px;direction:ltr;text-align:right">' . esc_html( $code ) . '</p>'
		. '<p style="color:#666">این کد ۱۰ دقیقه معتبر است. اگر شما درخواست نکرده‌اید، این ایمیل را نادیده بگیرید.</p></div>';
	$ok = wp_mail( $email, 'کد ورود ' . $site . ': ' . $code, $body, array( 'Content-Type: text/html; charset=UTF-8' ) );
	return $ok ? true : new WP_Error( 'mail', 'wp_mail failed' );
}
