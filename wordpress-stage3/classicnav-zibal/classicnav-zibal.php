<?php
/**
 * Plugin Name: درگاه پرداخت زیبال (کلاسیک ناو)
 * Description: پرداخت آنلاین با زیبال برای ووکامرس: درخواست، رفتن به درگاه، تأیید از سمت سرور، تطبیق مبلغ و سفارش، بررسی خودکار تراکنش‌های بی‌نتیجه و جلوگیری از دریافت دوباره‌ی پول. کار با «هسته‌ی فروشگاه» کلاسیک ناو.
 * Version: 1.0.1
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce, classicnav-shop
 * WC requires at least: 8.0
 * Author: Classic Nav
 * License: GPLv2 or later
 * Text Domain: classicnav-zibal
 */

defined( 'ABSPATH' ) || exit;

const CNZB_VERSION = '1.0.1';
const CNZB_ID      = 'cnzb';

require __DIR__ . '/api.php';
require __DIR__ . '/store.php';

/** بدون ووکامرس یا با فروشگاه نسخه‌ی قدیمی (مثلاً میان به‌روزرسانی یا بازگشت) درگاه خاموش می‌ماند و سایت بسته نمی‌شود. */
function cnzb_ready(): bool {
	return class_exists( 'WC_Payment_Gateway' ) && function_exists( 'cns_lock_order' ) && function_exists( 'cns_hold_start' );
}

add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}
} );

add_action( 'plugins_loaded', function () {
	if ( ! cnzb_ready() ) {
		add_action( 'admin_notices', function () {
			if ( current_user_can( 'activate_plugins' ) ) {
				echo '<div class="notice notice-error"><p>درگاه زیبال به ووکامرس و «هسته‌ی فروشگاه (کلاسیک ناو)» نسخه‌ی ۲ یا بالاتر نیاز دارد و الان خاموش است.</p></div>';
			}
		} );
		return;
	}
	require __DIR__ . '/pay.php';
	require __DIR__ . '/admin.php';
	require __DIR__ . '/class-cnzb-gateway.php';
	add_filter( 'woocommerce_payment_gateways', fn( $list ) => array_merge( array( 'CNZB_Gateway' ), $list ) ); // اول فهرست، تا گزینه‌ی پیشنهادی باشد.
}, 1 );

add_action( 'woocommerce_blocks_loaded', function () {
	if ( ! cnzb_ready() || ! class_exists( \Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType::class ) ) {
		return;
	}
	require __DIR__ . '/class-cnzb-blocks.php';
	add_action( 'woocommerce_blocks_payment_method_type_registration', fn( $registry ) => $registry->register( new CNZB_Blocks() ) );
} );

register_activation_hook( __FILE__, 'cnzb_install' );
register_deactivation_hook( __FILE__, fn() => wp_clear_scheduled_hook( 'cnzb_tick' ) );
