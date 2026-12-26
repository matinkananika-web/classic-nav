<?php
/**
 * Plugin Name: هسته‌ی فروشگاه (کلاسیک ناو)
 * Description: قانون‌های فروشگاه که نباید به قالب وابسته باشند: چهار وضعیت کالا، جلوگیری از خرید کالای استعلامی در سرور، موجودی، دسته‌ها و مشخصات اختصاصی هر دسته، جست‌وجو و فیلتر سمت سرور، فرم گیرنده، رزرو زمان‌دار کالا، وضعیت و مسیر سفارش‌ها، میز سفارش‌ها، پیامک‌های سفارش، ارسال و رهگیری و دسترسی به سفارش، قفل پرداخت و بازپرداخت، و سئو (عنوان‌ها، گزارش، ریدایرکت، مجله و ابزارهای گوگل). با عوض شدن قالب هم کار می‌کند.
 * Version: 2.1.1
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * Author: Classic Nav
 * License: GPLv2 or later
 * Text Domain: classicnav-shop
 */

defined( 'ABSPATH' ) || exit;

const CNS_FILE    = __FILE__;
const CNS_VERSION = '2.1.1';

require __DIR__ . '/inc/status.php';
require __DIR__ . '/inc/stock.php';
require __DIR__ . '/inc/product-fields.php';
require __DIR__ . '/inc/product-list.php';
require __DIR__ . '/inc/gaps.php';
require __DIR__ . '/inc/product-page.php';
require __DIR__ . '/inc/wanted.php';
require __DIR__ . '/inc/specs.php';
require __DIR__ . '/inc/categories.php';
require __DIR__ . '/inc/catalog-index.php';
require __DIR__ . '/inc/csv.php';
require __DIR__ . '/inc/site-mode.php';
require __DIR__ . '/inc/seo-text.php';
require __DIR__ . '/inc/photo-color.php';
require __DIR__ . '/inc/seo.php';
require __DIR__ . '/inc/sold-keep.php';
require __DIR__ . '/inc/redirects.php';
require __DIR__ . '/inc/journal.php';
require __DIR__ . '/inc/google.php';
require __DIR__ . '/inc/seo-tree.php';
require __DIR__ . '/inc/seo-report.php';
require __DIR__ . '/inc/home.php';
require __DIR__ . '/inc/home-page.php';
require __DIR__ . '/inc/era-pages.php';
require __DIR__ . '/inc/checkout.php';
require __DIR__ . '/inc/addresses.php';
require __DIR__ . '/inc/once.php';
require __DIR__ . '/inc/order-access.php';
require __DIR__ . '/inc/settings.php';
require __DIR__ . '/inc/orders.php';
require __DIR__ . '/inc/payment.php';
require __DIR__ . '/inc/reserve.php';
require __DIR__ . '/inc/timeline.php';
require __DIR__ . '/inc/refund.php';
require __DIR__ . '/inc/shipping.php';
require __DIR__ . '/inc/track.php';
require __DIR__ . '/inc/extend.php';
require __DIR__ . '/inc/limits.php';
require __DIR__ . '/inc/sms.php';
require __DIR__ . '/inc/desk.php';
require __DIR__ . '/inc/melipayamak.php';

add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}
} );

/** رقم‌های فارسی و عربی را لاتین می‌کند. */
function cns_en_digits( $text ): string {
	return strtr( (string) $text, array_combine(
		array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' ),
		array_merge( range( 0, 9 ), range( 0, 9 ) )
	) );
}

/** رقم لاتین را فارسی می‌کند؛ برای آنچه مدیر و مشتری می‌بینند. */
function cns_fa_digits( $text ): string {
	return strtr( (string) $text, array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ) );
}
