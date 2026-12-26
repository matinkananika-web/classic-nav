<?php
/**
 * پل برگشت از فروشگاه ۲ به ۱٫۹: وضعیت «در حال آماده‌سازی» فقط در نسخه‌ی ۲ هست.
 * اگر این‌جا ثبت نشود، سفارش‌هایی که در آن وضعیت مانده‌اند از فهرست پیشخوان ناپدید می‌شوند.
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'woocommerce_register_shop_order_post_statuses', function ( $list ) {
	$text               = 'در حال آماده‌سازی <span class="count">(%s)</span>';
	$list['wc-cn-prep'] = array(
		'label'                     => 'در حال آماده‌سازی',
		'public'                    => false,
		'exclude_from_search'       => false,
		'show_in_admin_all_list'    => true,
		'show_in_admin_status_list' => true,
		'label_count'               => array( $text, $text, 'singular' => $text, 'plural' => $text, 'context' => null, 'domain' => null ),
	);
	return $list;
} );
add_filter( 'wc_order_statuses', fn( $all ) => $all + array( 'wc-cn-prep' => 'در حال آماده‌سازی' ), 20 );
add_filter( 'woocommerce_order_is_paid_statuses', fn( $list ) => array_merge( $list, array( 'cn-prep' ) ) );
