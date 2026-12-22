<?php
/**
 * Plugin Name: ورود با کد (کلاسیک ناو)
 * Description: ثبت‌نام و ورود مشتری با شماره‌ی موبایل یا ایمیل و کد یک‌بارمصرف، به‌جای نام کاربری و رمز. پیامک با کاوه‌نگار، آی‌پی‌پنل یا ملی‌پیامک فرستاده می‌شود. تنظیمات: ووکامرس › ورود با کد، و ووکامرس › پیامک ملی‌پیامک.
 * Version: 1.5.0
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * Author: Classic Nav
 * License: GPLv2 or later
 * Text Domain: classicnav-login
 */

defined( 'ABSPATH' ) || exit;

const CNL_FILE       = __FILE__;
const CNL_VERSION    = '1.5.0';
const CNL_OPTION     = 'cnl_settings';
const CNL_PHONE_META = 'cnl_phone';
const CNL_CODE_TTL   = 600;  // اعتبار کد: ۱۰ دقیقه.
const CNL_RESEND     = 60;   // فاصله‌ی دو بار فرستادن به یک شماره یا ایمیل.
const CNL_TRIES      = 5;    // دفعات مجاز وارد کردن کد اشتباه.
const CNL_TO_HOURLY  = 5;    // سقف کد برای یک شماره یا ایمیل در ساعت.
const CNL_TO_DAILY   = 10;   // و در روز.
const CNL_ACC_HOURLY = 8;    // سقف کد برای یک حساب، با جمع شماره و ایمیلش؛ کمی بیشتر تا با پر شدن یکی، راه دیگر باز بماند.
const CNL_ACC_DAILY  = 16;
const CNL_IP_BAD     = 60;   // سقف کد اشتباه از یک IP در ساعت.

require __DIR__ . '/inc/store.php';
require __DIR__ . '/inc/melipayamak.php';
require __DIR__ . '/inc/melipayamak-page.php';
require __DIR__ . '/inc/sms.php';
require __DIR__ . '/inc/settings.php';
require __DIR__ . '/inc/account.php';
require __DIR__ . '/inc/change.php';
require __DIR__ . '/inc/recovery.php';

// فعال‌سازی دوباره، شماره‌هایی را که در نسخه‌ی قبلی افزونه تأیید شده‌اند هم می‌آورد (بعد از بازگردانی و برگشت).
register_activation_hook( __FILE__, function () {
	delete_option( 'cnl_db' );
	cnl_install();
} );
add_action( 'plugins_loaded', 'cnl_install' );

add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

/** تنظیمات با مقدار پیش‌فرض. */
function cnl_settings(): array {
	$s = wp_parse_args( get_option( CNL_OPTION, array() ), array(
		'provider' => '',
		'api_key'  => '',
		'username' => '',
		'password' => '',
		'sender'   => '',
		'template' => '',
		'param'    => 'code',
		'email'    => 'yes',
		'notify_template' => '',
		'ip_hourly'       => 30,
		'mp'              => array(),
	) );
	$s['api_key']  = cnl_open( (string) $s['api_key'] );
	$s['password'] = cnl_open( (string) $s['password'] );
	return $s;
}
/** سقف درخواست کد از یک IP در ساعت. در اینترنت همراه، چند مشتری یک IP مشترک دارند؛ پس خیلی کم نباشد. */
function cnl_ip_hourly(): int {
	return max( 5, (int) cnl_settings()['ip_hourly'] );
}
function cnl_phone_ready(): bool {
	$s = cnl_settings();
	return match ( $s['provider'] ) {
		'kavenegar'   => $s['api_key'] && $s['template'],
		'ippanel'     => $s['api_key'] && $s['sender'] && $s['template'],
		'melipayamak' => 'off' !== cnl_mp_mode() && $s['template'] && 'yes' === cnl_mp_options()['login'],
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

/** رقم‌های کد را از هر صفحه‌کلیدی می‌خواند. */
function cnl_posted_code(): string {
	$raw = is_string( $_POST['code'] ?? null ) ? wp_unslash( $_POST['code'] ) : ''; // phpcs:ignore
	return preg_replace( '/\D/', '', strtr( $raw, array_combine( preg_split( '//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY ), str_split( '01234567890123456789' ) ) ) );
}

/** خطا را به شکل فرم‌های ورود برمی‌گرداند و تمام می‌کند. */
function cnl_fail( WP_Error $e ): void {
	$data = (array) $e->get_error_data();
	wp_send_json_error( array_filter( array( 'message' => $e->get_error_message(), 'wait' => $data['wait'] ?? 0 ) ), $data['status'] ?? 400 );
}

function cnl_ajax_send(): void {
	check_ajax_referer( 'cnl', 'nonce' );
	[ $type, $value ] = cnl_target();
	$sent = cnl_issue_code( 'login', $type, $value );
	if ( is_wp_error( $sent ) ) {
		cnl_fail( $sent );
	}
	wp_send_json_success( array( 'to' => 'phone' === $type ? cnl_local( $value ) : $value, 'wait' => CNL_RESEND ) );
}

function cnl_ajax_verify(): void {
	check_ajax_referer( 'cnl', 'nonce' );
	[ $type, $value ] = cnl_target();
	$used = cnl_use_code( 'login', $type, $value, cnl_posted_code() );
	if ( is_wp_error( $used ) ) {
		cnl_fail( $used );
	}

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
		// مدیر سایت، مدیر فروشگاه و همه‌ی کارکنان فقط با رمز و مرحله‌ی دوم وارد می‌شوند.
		do_action( 'classicnav_audit', 'staff_otp_blocked', array( 'user' => $user->ID ) );
		wp_send_json_error( array( 'message' => 'برای این حساب از صفحه‌ی ورود مدیر استفاده کنید.' ), 403 );
	}
	wp_set_current_user( $user->ID );
	wp_set_auth_cookie( $user->ID, true, is_ssl() );
	do_action( 'wp_login', $user->user_login, $user );

	$redirect = ( $new || ! $user->first_name ) ? add_query_arg( 'welcome', '1', wc_get_account_endpoint_url( 'edit-account' ) ) : wc_get_page_permalink( 'myaccount' );
	$to       = isset( $_POST['redirect'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['redirect'] ) ), '' ) : ''; // phpcs:ignore
	wp_send_json_success( array( 'redirect' => $to && ! $new ? $to : $redirect ) );
}

/**
 * هر کسی جز مشتری ساده: هر نقش دیگری، یا هر دسترسی به پیشخوان و فروشگاه.
 * از خود نقش‌ها خوانده می‌شود، نه user_can، تا فیلتر افزونه‌های دیگر کارمندی را مشتری نشان ندهد.
 */
function cnl_is_staff( WP_User $user ): bool {
	if ( ( is_multisite() && is_super_admin( $user->ID ) ) || array_diff( $user->roles, array( 'customer', 'subscriber' ) ) ) {
		return true;
	}
	foreach ( array( 'manage_options', 'manage_woocommerce', 'edit_shop_orders', 'edit_posts', 'edit_products', 'list_users', 'view_admin_dashboard' ) as $cap ) {
		if ( ! empty( $user->allcaps[ $cap ] ) ) {
			return true;
		}
	}
	return false;
}

/** فقط با شماره‌ی تأییدشده یا ایمیل خود حساب. شماره‌ی صورتحساب و گیرنده هیچ‌وقت برای پیدا کردن حساب به کار نمی‌رود. */
function cnl_find_user( string $type, string $value ): ?WP_User {
	return 'email' === $type ? ( get_user_by( 'email', $value ) ?: null ) : cnl_user_by_phone( $value );
}

function cnl_create_user( string $type, string $value ) {
	// نام کاربری تصادفی است تا شماره یا ایمیل مشتری در نشانی‌ها و نام نمایشی دیده نشود.
	do {
		$login = 'cn-' . strtolower( wp_generate_password( 12, false ) );
	} while ( username_exists( $login ) );
	$id = wp_insert_user( array(
		'user_login'   => $login,
		'user_pass'    => wp_generate_password( 32, true, true ),
		'user_email'   => 'email' === $type ? $value : '',
		'display_name' => 'مشتری',
		'nickname'     => 'مشتری',
		'role'         => 'customer',
	) );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	if ( 'phone' === $type && ! cnl_claim_phone( $id, $value ) ) {
		// هم‌زمان حساب دیگری با همین شماره ساخته شد؛ همان یکی درست است.
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $id );
		return cnl_user_by_phone( $value ) ?? new WP_Error( 'phone', 'phone not linked' );
	}
	if ( 'email' === $type ) {
		update_user_meta( $id, 'billing_email', $value );
	}
	do_action( 'woocommerce_created_customer', $id, array(), false );
	return get_user_by( 'id', $id );
}

function cnl_send_email( string $email, string $code ) {
	$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$body = '<div dir="rtl" style="font-family:Tahoma,sans-serif;font-size:15px;line-height:2">'
		. '<p>کد تأیید شما در ' . esc_html( $site ) . ':</p>'
		. '<p style="font-size:28px;font-weight:bold;letter-spacing:6px;direction:ltr;text-align:right">' . esc_html( $code ) . '</p>'
		. '<p style="color:#666">این کد ۱۰ دقیقه معتبر است. اگر شما درخواست نکرده‌اید، این ایمیل را نادیده بگیرید.</p></div>';
	$ok = wp_mail( $email, 'کد تأیید ' . $site, $body, array( 'Content-Type: text/html; charset=UTF-8' ) );
	return $ok ? true : new WP_Error( 'mail', 'wp_mail failed' );
}
