<?php
/**
 * ورود دومرحله‌ای اجباری برای کارکنان، با افزونه‌ی رسمی Two Factor.
 *
 * کارمندی که هنوز مرحله‌ی دوم را راه نینداخته، بعد از رمز فقط به صفحه‌ی شناسنامه‌ی خودش می‌رسد و هیچ دسترسی دیگری ندارد.
 *
 * بازیابی: ۱) کدهای پشتیبان ۲) مدیر کل دیگری در صفحه‌ی کاربر، کلید را بازنشانی می‌کند
 * ۳) کسی که به فایل‌های هاست دسترسی دارد این خط را موقتاً در wp-config.php می‌گذارد:
 *    define( 'CNSEC_RECOVER', 'نام کاربری' );
 *    با رمز وارد می‌شود، کلید تازه می‌سازد و خط را پاک می‌کند. تا خط پاک نشود دسترسی مدیریت برنمی‌گردد.
 */

defined( 'ABSPATH' ) || exit;

// فقط برنامه‌ی کدساز و کد پشتیبان. کد ایمیلی حذف شده، چون با همان ایمیل رمز هم بازیابی می‌شود و مرحله‌ی دوم بی‌معنی می‌شود.
add_filter( 'two_factor_providers', fn( $providers ) => array_intersect_key( $providers, array_flip( array( 'Two_Factor_Totp', 'Two_Factor_Backup_Codes' ) ) ), 99 );

function cnsec_recovering( int $user_id ): bool {
	return defined( 'CNSEC_RECOVER' ) && CNSEC_RECOVER && get_userdata( $user_id )->user_login === CNSEC_RECOVER;
}
add_filter( 'two_factor_enabled_providers_for_user', fn( $enabled, $user_id ) => cnsec_recovering( (int) $user_id ) ? array() : $enabled, 99, 2 );

/** آیا کارمند برنامه‌ی کدساز را راه انداخته است؟ */
function cnsec_enrolled( int $user_id ): bool {
	if ( ! class_exists( 'Two_Factor_Core' ) ) {
		return true; // بدون آن افزونه کسی نمی‌تواند مرحله‌ی دوم بسازد؛ هشدارش در پیشخوان دیده می‌شود.
	}
	$ready = Two_Factor_Core::get_available_providers_for_user( $user_id );
	return ! is_wp_error( $ready ) && isset( $ready['Two_Factor_Totp'] );
}

/** آیا کاربر فعلی کارمندی است که باید اول مرحله‌ی دوم را بسازد؟ */
function cnsec_must_enroll(): bool {
	static $busy = false, $memo = array();
	if ( $busy || ( defined( 'WP_CLI' ) && WP_CLI ) || ! did_action( 'init' ) ) {
		return false;
	}
	$busy = true;
	$user = wp_get_current_user();
	$memo[ $user->ID ] ??= cnsec_is_staff( $user ) && ! cnsec_enrolled( $user->ID );
	$busy = false;
	return $memo[ $user->ID ];
}

add_filter( 'user_has_cap', function ( $all, $caps, $args, $user ) {
	if ( get_current_user_id() !== $user->ID || ! cnsec_must_enroll() ) {
		return $all;
	}
	return array( 'read' => true, 'exist' => true, 'view_admin_dashboard' => true );
}, 999, 4 );

// پیش از ساخته شدن منوها، چون بعضی صفحه‌ها همان‌جا با صفحه‌ی خالی متوقف می‌شوند.
add_action( 'wp_loaded', function () {
	global $pagenow;
	if ( is_admin() && ! wp_doing_ajax() && 'profile.php' !== $pagenow && cnsec_must_enroll() ) {
		wp_safe_redirect( admin_url( 'profile.php#two-factor-options' ) );
		exit;
	}
}, 1 );

add_action( 'admin_notices', function () {
	$user = wp_get_current_user();
	if ( ! class_exists( 'Two_Factor_Core' ) ) {
		if ( current_user_can( 'manage_options' ) ) {
			echo '<div class="notice notice-error"><p><strong>ورود دومرحله‌ای خاموش است.</strong> افزونه‌ی Two Factor را نصب و فعال کنید.</p></div>';
		}
		return;
	}
	if ( cnsec_recovering( $user->ID ) ) {
		echo '<div class="notice notice-error"><p><strong>حالت بازیابی روشن است.</strong> پایین همین صفحه کلید برنامه‌ی کدساز را بازنشانی کنید و کد تازه را ثبت کنید. بعد خط <code dir="ltr">CNSEC_RECOVER</code> را از wp-config.php پاک کنید تا دسترسی مدیریت برگردد.</p></div>';
	} elseif ( cnsec_must_enroll() ) {
		echo '<div class="notice notice-warning"><p><strong>برای کار با پیشخوان، اول ورود دومرحله‌ای را راه بیندازید.</strong></p><ol><li>در گوشی یک برنامه‌ی کدساز نصب کنید (Google Authenticator یا Aegis).</li><li>پایین همین صفحه در بخش Two-Factor، تصویر QR را با آن اسکن کنید و کد ۶ رقمی را بنویسید.</li><li>در همان بخش کدهای پشتیبان (Backup Codes) را بسازید و روی کاغذ نگه دارید.</li><li>صفحه را ذخیره کنید.</li></ol></div>';
	} elseif ( cnsec_is_staff( $user ) && ! get_user_meta( $user->ID, '_two_factor_backup_codes', true ) ) {
		printf( '<div class="notice notice-warning"><p>هنوز کد پشتیبان نساخته‌اید. اگر گوشی گم شود، ورود سخت می‌شود. <a href="%s">ساختن کدهای پشتیبان</a></p></div>', esc_url( admin_url( 'profile.php#two-factor-options' ) ) );
	}
} );
