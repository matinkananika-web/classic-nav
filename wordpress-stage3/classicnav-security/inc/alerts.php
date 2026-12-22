<?php
/**
 * خبر دادن ورودهای مشکوک کارکنان با ایمیل به مدیر کل و صاحب همان حساب؛ در «فعالیت‌های حساس» هم ثبت می‌شود.
 *
 * مشکوک یعنی: دستگاهی که پیش از این با آن وارد نشده‌اند، کد پشتیبان، حالت بازیابی، و بسته شدن ورود بعد از رمزهای اشتباه.
 */

defined( 'ABSPATH' ) || exit;

const CNSEC_DEVICES = '_cnsec_devices';
const CNSEC_COOKIE  = 'cnsec_device';

/** آیا این مرورگر برای این کارمند تازه است؟ نشانه‌ی مرورگر یک عدد تصادفی در کوکی است و فقط درهم‌شده‌اش نگه داشته می‌شود. */
function cnsec_new_device( WP_User $user ): bool {
	$known = array_filter( (array) get_user_meta( $user->ID, CNSEC_DEVICES, true ) );
	$token = $_COOKIE[ CNSEC_COOKIE ] ?? ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$token = is_string( $token ) && preg_match( '/^[0-9a-f]{40}$/', $token ) ? $token : '';
	if ( $token && in_array( hash( 'sha256', $token ), $known, true ) ) {
		return false;
	}
	$token   = $token ? $token : bin2hex( random_bytes( 20 ) );
	$known[] = hash( 'sha256', $token );
	update_user_meta( $user->ID, CNSEC_DEVICES, array_slice( array_values( $known ), -10 ) );
	if ( ! headers_sent() ) {
		setcookie( CNSEC_COOKIE, $token, array( 'expires' => time() + YEAR_IN_SECONDS, 'path' => COOKIEPATH ? COOKIEPATH : '/', 'domain' => (string) COOKIE_DOMAIN, 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
	}
	return true;
}

/** ثبت و ایمیل. از هر نوع خبر، برای هر حساب ساعتی یک ایمیل؛ ثبت همیشه انجام می‌شود. */
function cnsec_alert( string $event, WP_User $user, string $what ): void {
	cnsec_log( $event, $user->ID );
	$key = 'cnsec_told_' . md5( $event . $user->ID );
	if ( 'login_new_device' !== $event && get_transient( $key ) ) {
		return;
	}
	set_transient( $key, 1, HOUR_IN_SECONDS );
	$agent = mb_substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ), 0, 150 );
	wp_mail(
		array_unique( array_filter( array( get_option( 'admin_email' ), $user->user_email ) ) ),
		'هشدار ورود کارمند: ' . $what,
		"$what\n\nحساب: {$user->user_login}\nزمان: " . wp_date( 'Y-m-d H:i' ) . "\nIP: " . cnsec_ip() . "\nمرورگر: $agent\n\nاگر کار خودتان یا همکارتان نبود، فوری رمز این حساب را عوض کنید و در «کاربران» همین حساب «خروج از همه‌ی دستگاه‌ها» را بزنید.\nفهرست کامل: " . admin_url( 'admin.php?page=cnsec' )
	);
}

add_action( 'two_factor_user_authenticated', function ( $user, $provider = null ) {
	if ( ! $user instanceof WP_User || ! cnsec_is_staff( $user ) ) {
		return;
	}
	if ( $provider instanceof Two_Factor_Backup_Codes ) {
		cnsec_alert( 'login_backup_code', $user, 'ورود با کد پشتیبان' );
	}
	if ( cnsec_new_device( $user ) ) {
		cnsec_alert( 'login_new_device', $user, 'ورود از دستگاه تازه' );
	}
}, 20, 2 );
add_action( 'wp_login', function ( $login, $user ) {
	if ( ! cnsec_is_staff( $user ) ) {
		return;
	}
	if ( cnsec_recovering( $user->ID ) ) {
		cnsec_alert( 'recover_mode', $user, 'ورود در حالت بازیابی، بدون مرحله‌ی دوم' );
	} elseif ( ! cnsec_enrolled( $user->ID ) && cnsec_new_device( $user ) ) {
		cnsec_alert( 'login_new_device', $user, 'ورود از دستگاه تازه، پیش از راه‌اندازی مرحله‌ی دوم' );
	}
}, 20, 2 );
add_action( 'cnsec_login_blocked', function ( $user ) {
	if ( $user instanceof WP_User && cnsec_is_staff( $user ) ) {
		cnsec_alert( 'login_blocked', $user, 'ورود بعد از چند رمز یا کد اشتباه موقتاً بسته شد' );
	} else {
		cnsec_log( 'login_blocked', $user instanceof WP_User ? $user->ID : 0 );
	}
} );

/** بازیابی حساب مشتری کار حساسی است؛ مدیر کل سایت همیشه خبردار می‌شود، حتی اگر با حساب یک مدیر دیگر انجام شود. */
add_action( 'classicnav_audit', function ( $event, $args = array() ) {
	if ( 'phone_recovered' === $event ) {
		wp_mail( get_option( 'admin_email' ), 'شماره‌ی ورود یک مشتری عوض شد', 'مدیر: ' . wp_get_current_user()->user_login . "\nحساب مشتری: #" . (int) ( $args['user'] ?? 0 ) . "\nزمان: " . wp_date( 'Y-m-d H:i' ) . "\nدلیل: " . ( $args['note'] ?? '' ) . "\n\nاگر کسی از شما این کار را نکرده، فوری رمز آن مدیر را عوض کنید." );
	}
}, 20, 2 );

/** برای بازیابی حساب مشتری، مدیر دوباره کد برنامه‌ی کدساز خودش را می‌نویسد؛ پیشخوانِ بازمانده روی یک کامپیوتر کافی نیست. */
add_filter( 'cnl_reauth_uses_code', fn( $uses ) => $uses || ( class_exists( 'Two_Factor_Totp' ) && cnsec_enrolled( get_current_user_id() ) ) );
add_filter( 'cnl_reauth_ok', function ( $ok, $code ) {
	return apply_filters( 'cnl_reauth_uses_code', false ) ? Two_Factor_Totp::get_instance()->validate_code_for_user( wp_get_current_user(), preg_replace( '/\D/', '', $code ) ) : $ok;
}, 10, 2 );
