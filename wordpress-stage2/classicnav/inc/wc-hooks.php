<?php
/**
 * نقطه‌های اتصال استاندارد ووکامرس (Hooks) در صفحه‌های اختصاصی قالب.
 *
 * قالب همه‌ی قلاب‌ها را در جای استاندارد خودشان صدا می‌زند تا افزونه‌ها کار کنند. خروجی پیش‌فرض خود ووکامرس
 * (نام، قیمت، گالری، جدول‌ها…) را طرح سایت از قبل دارد؛ پس فقط همان‌ها، و فقط در همین صفحه‌ها، برداشته می‌شوند.
 */

defined( 'ABSPATH' ) || exit;

/** خروجی‌های پیش‌فرضی که طرح سایت جایشان را گرفته است: [قلاب، تابع، اولویت]. */
function classicnav_replaced_output( $page ) {
	$notices = 'woocommerce_output_all_notices';
	$lists   = array(
		'main'     => array(
			array( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 ),
			array( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 ),
			array( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 ),
			array( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 ),
		),
		'loop'     => array(
			array( 'woocommerce_shop_loop_header', 'woocommerce_product_taxonomy_archive_header', 10 ),
			array( 'woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10 ),
			array( 'woocommerce_archive_description', 'woocommerce_product_archive_description', 10 ),
			array( 'woocommerce_before_shop_loop', $notices, 10 ),
			array( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 ),
			array( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 ),
			array( 'woocommerce_after_shop_loop', 'woocommerce_pagination', 10 ),
			array( 'woocommerce_no_products_found', 'wc_no_products_found', 10 ),
		),
		'card'     => array(
			array( 'woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10 ),
			array( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 ),
			array( 'woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10 ),
			array( 'woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10 ),
			array( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5 ),
			array( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10 ),
			array( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5 ),
			array( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 ),
		),
		'product'  => array(
			array( 'woocommerce_before_single_product', $notices, 10 ),
			array( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 ),
			array( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20 ),
			array( 'woocommerce_product_thumbnails', 'woocommerce_show_product_thumbnails', 20 ),
			array( 'woocommerce_single_product_summary', 'woocommerce_template_single_title', 5 ),
			array( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 ),
			array( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 ),
			array( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 ),
			array( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 ),
			array( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 ),
			array( 'woocommerce_single_product_summary', 'woocommerce_template_single_sharing', 50 ),
			array( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 ),
			array( 'woocommerce_after_single_product_summary', 'woocommerce_upsell_display', 15 ),
			array( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 ),
		),
		'cart'     => array(
			array( 'woocommerce_before_cart', $notices, 10 ),
			array( 'woocommerce_cart_is_empty', $notices, 5 ),
			array( 'woocommerce_cart_is_empty', 'wc_empty_cart_message', 10 ),
			array( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display', 10 ),
			array( 'woocommerce_cart_collaterals', 'woocommerce_cart_totals', 10 ),
			array( 'woocommerce_proceed_to_checkout', 'wc_get_pay_buttons', 10 ),
			array( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', 20 ),
		),
		'checkout' => array(
			array( 'woocommerce_before_checkout_form_cart_notices', $notices, 10 ),
			array( 'woocommerce_before_checkout_form', $notices, 10 ),
			array( 'woocommerce_before_checkout_form', 'woocommerce_checkout_login_form', 10 ),
			array( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 ),
			array( 'woocommerce_checkout_before_customer_details', 'wc_get_pay_buttons', 30 ),
			array( 'woocommerce_checkout_order_review', 'woocommerce_order_review', 10 ),
		),
	);
	return $lists[ $page ];
}

function classicnav_quiet( ...$pages ) {
	static $done = array();
	foreach ( array_diff( $pages, $done ) as $page ) {
		foreach ( classicnav_replaced_output( $page ) as [ $hook, $callback, $priority ] ) {
			remove_action( $hook, $callback, $priority );
		}
		$done[] = $page;
	}
	if ( in_array( 'checkout', $pages, true ) ) {
		// پنج خانه‌ی فرم را خود قالب می‌نویسد.
		remove_action( 'woocommerce_checkout_billing', array( WC()->checkout(), 'checkout_form_billing' ) );
		remove_action( 'woocommerce_checkout_shipping', array( WC()->checkout(), 'checkout_form_shipping' ) );
	}
}

/** پیام‌های ووکامرس فقط وقتی پیامی هست؛ قاب خالی آن به صفحه اضافه نمی‌شود. */
function classicnav_notices() {
	if ( wc_notice_count() ) {
		wc_print_notices();
	}
}

/** قلاب داخل کارت کالا. اگر افزونه‌ای به آن وصل نباشد، کاری نمی‌کند تا ویترین سبک بماند. */
function classicnav_card_hook( $hook, array $item ) {
	if ( ! has_action( $hook ) ) {
		return;
	}
	global $product, $post;
	$before = array( $product, $post );
	$post   = get_post( $item['pid'] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	wc_setup_product_data( $post );
	do_action( $hook );
	[ $product, $post ] = $before; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
}

/** خروجی یک قلاب به شکل متن، برای جاهایی که قالب HTML را سرهم می‌کند. */
function classicnav_hook_html( $hook, ...$args ) {
	ob_start();
	do_action( $hook, ...$args );
	return trim( ob_get_clean() );
}
