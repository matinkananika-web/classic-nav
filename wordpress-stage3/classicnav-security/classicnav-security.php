<?php
/**
 * Plugin Name: امنیت فروشگاه (کلاسیک ناو)
 * Description: ورود دومرحله‌ای اجباری برای کارکنان، نقش‌های جدا برای هر وظیفه، سقف رمز اشتباه، خبر ورود مشکوک و ثبت فعالیت‌های حساس. خود ورود دومرحله‌ای با افزونه‌ی رسمی Two Factor انجام می‌شود. در ظاهر سایت اثری ندارد.
 * Version: 1.1.0
 * Requires at least: 7.0
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce, two-factor
 * Author: Classic Nav
 * License: GPLv2 or later
 * Text Domain: classicnav-security
 */

defined( 'ABSPATH' ) || exit;

const CNSEC_VERSION = '1.1.0';

// ویرایش کد از داخل پیشخوان بسته است.
defined( 'DISALLOW_FILE_EDIT' ) || define( 'DISALLOW_FILE_EDIT', true );

require __DIR__ . '/inc/log.php';
require __DIR__ . '/inc/roles.php';
require __DIR__ . '/inc/twofactor.php';
require __DIR__ . '/inc/login.php';
require __DIR__ . '/inc/alerts.php';
require __DIR__ . '/inc/page.php';

add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

/** هر کسی جز مشتری ساده. از خود نقش‌ها خوانده می‌شود تا محدودیت‌های همین افزونه نتیجه را عوض نکند. */
function cnsec_is_staff( WP_User $user ): bool {
	if ( ! $user->exists() ) {
		return false;
	}
	return (bool) array_diff( $user->roles, array( 'customer', 'subscriber' ) )
		|| array_filter( array_intersect_key( $user->allcaps, array_flip( array( 'manage_options', 'manage_woocommerce', 'edit_shop_orders', 'edit_posts', 'edit_products', 'list_users' ) ) ) );
}

function cnsec_install(): void {
	cnsec_log_install();
	cnsec_roles_install();
	if ( ! wp_next_scheduled( 'cnsec_clean' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'cnsec_clean' );
	}
	update_option( 'cnsec_version', CNSEC_VERSION );
}
register_activation_hook( __FILE__, 'cnsec_install' );
add_action( 'init', function () {
	if ( CNSEC_VERSION !== get_option( 'cnsec_version' ) ) {
		cnsec_install();
	}
}, 20 );
register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'cnsec_clean' );
} );
