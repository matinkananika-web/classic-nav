<?php
/**
 * Plugin Name: فاکتور کلاسیک ناو
 * Description: فاکتور و پیش‌فاکتور فارسی با طرح فروشگاه: چاپ A4، دریافت PDF، تاریخ شمسی، شماره‌ی پیاپی پس از تأیید پرداخت. فقط خریدار همان سفارش و کارکنان مجاز آن را می‌بینند.
 * Version: 1.0.1
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce, classicnav-shop
 * WC requires at least: 8.0
 * Author: Classic Nav
 * License: GPLv2
 * Text Domain: classicnav-invoice
 *
 * ساخت PDF با کتابخانه‌ی آزاد mPDF (پروانه‌ی GPL-2.0) در پوشه‌ی lib و قلم Vazirmatn (پروانه‌ی OFL) است.
 */

defined( 'ABSPATH' ) || exit;

const CNF_VERSION = '1.0.1';
const CNF_OPTION  = 'cnf_options';
const CNF_DATA    = '_cnf'; // [no, t, seller, codes] لحظه‌ی صدور

add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );
add_action( 'plugins_loaded', function () {
	if ( function_exists( 'cns_jalali' ) && function_exists( 'cns_paid_info' ) && function_exists( 'cns_order_shipping' ) ) {
		require __DIR__ . '/number.php';
		require __DIR__ . '/paper.php';
		require __DIR__ . '/view.php';
		return;
	}
	add_action( 'admin_notices', function () {
		if ( current_user_can( 'activate_plugins' ) ) {
			echo '<div class="notice notice-error"><p>«فاکتور کلاسیک ناو» به ووکامرس و «هسته‌ی فروشگاه (کلاسیک ناو)» نسخه‌ی ۲ یا بالاتر نیاز دارد و الان خاموش است.</p></div>';
		}
	} );
} );
