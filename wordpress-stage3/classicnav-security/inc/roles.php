<?php
/**
 * نقش جدا برای هر وظیفه. حساب‌های فعلی دست نمی‌خورند؛ مدیر هر کارمند را خودش در «کاربران» به نقش مناسب می‌برد.
 */

defined( 'ABSPATH' ) || exit;

const CNSEC_RECEIPTS = 'cn_view_receipts';
const CNSEC_MONEY    = 'cn_confirm_payments'; // تأیید پرداخت و بازپرداخت

function cnsec_roles(): array {
	$base   = array( 'read', 'view_admin_dashboard' );
	$orders = array( 'read_shop_order', 'edit_shop_order', 'edit_shop_orders', 'edit_others_shop_orders', 'edit_private_shop_orders', 'edit_published_shop_orders', 'read_private_shop_orders' );
	return array(
		'cn_orders'   => array( 'مسئول سفارش‌ها', array_merge( $base, $orders ), 'دیدن و پیگیری سفارش‌ها و کد رهگیری؛ بدون رسید بانکی، تأیید پرداخت، کالا و تنظیمات' ),
		'cn_finance'  => array( 'مسئول مالی', array_merge( $base, $orders, array( CNSEC_RECEIPTS, CNSEC_MONEY ) ), 'سفارش‌ها به‌علاوه‌ی رسید بانکی، تأیید پرداخت و بازپرداخت؛ بدون کالا و تنظیمات' ),
		'cn_products' => array( 'مسئول کالاها', array_merge( $base, array( 'upload_files', 'read_product', 'edit_product', 'edit_products', 'edit_others_products', 'edit_private_products', 'edit_published_products', 'publish_products', 'read_private_products', 'assign_product_terms', 'edit_product_terms', 'manage_product_terms' ) ), 'کالا، قیمت، موجودی، قصه و عکس؛ بدون سفارش و اطلاعات مشتری و بدون پاک کردن کالا' ),
	);
}

function cnsec_roles_install(): void {
	foreach ( cnsec_roles() as $key => [ $name, $caps ] ) {
		remove_role( $key ); // نقش دوباره ساخته می‌شود تا فهرست دسترسی‌ها همیشه همین باشد؛ کاربران نقش را نگه می‌دارند.
		add_role( $key, $name, array_fill_keys( $caps, true ) );
	}
	foreach ( array( 'administrator', 'shop_manager' ) as $key ) {
		$role = get_role( $key );
		if ( $role && ! $role->has_cap( CNSEC_RECEIPTS ) ) {
			$role->add_cap( CNSEC_RECEIPTS );
		}
	}
	// پول فقط با مدیر کل و مسئول مالی است؛ مدیر فروشگاه رسید را می‌بیند ولی تأیید نمی‌کند.
	get_role( 'administrator' )?->add_cap( CNSEC_MONEY );
	get_role( 'shop_manager' )?->remove_cap( CNSEC_MONEY );
}

/** «مدیر فروشگاه» فروش را اداره می‌کند، نه کاربران و ظاهر سایت را. با خاموش کردن افزونه به حالت قبل برمی‌گردد. */
add_filter( 'user_has_cap', function ( $all, $caps, $args, $user ) {
	if ( in_array( 'shop_manager', $user->roles, true ) && ! in_array( 'administrator', $user->roles, true ) ) {
		foreach ( array( 'edit_users', 'list_users', 'create_users', 'promote_users', 'delete_users', 'create_customers', 'edit_theme_options', 'import', 'export' ) as $cap ) {
			unset( $all[ $cap ] );
		}
	}
	return $all;
}, 20, 4 );

/** پرداخت، کلیدهای API و وب‌هوک‌ها فقط برای مدیر کل. */
add_action( 'admin_init', function () {
	// phpcs:disable WordPress.Security.NonceVerification
	$page = sanitize_key( $_GET['page'] ?? '' );
	$tab  = sanitize_key( $_GET['tab'] ?? '' );
	// phpcs:enable
	if ( 'wc-settings' === $page && in_array( $tab, array( 'checkout', 'advanced', 'email', 'integration' ), true ) && ! current_user_can( 'manage_options' ) ) {
		wp_die( 'این بخش فقط برای مدیر کل سایت باز است.', '', array( 'response' => 403, 'back_link' => true ) );
	}
} );
add_action( 'wp_ajax_woocommerce_update_api_key', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'این بخش فقط برای مدیر کل سایت باز است.' ), 403 );
	}
	cnsec_log( 'settings_changed', 0, 'کلید API ووکامرس' );
}, 1 );
add_filter( 'rest_pre_dispatch', function ( $result, $server, $request ) {
	$sensitive = preg_match( '#^/wc(-admin)?/[^/]*/?(payment_gateways|webhooks|settings|options|offline-payment-methods)|^/wc-admin/(settings|options)#i', $request->get_route() );
	if ( null === $result && 'GET' !== $request->get_method() && $sensitive && is_user_logged_in() && ! current_user_can( 'manage_options' ) ) {
		// پاسخ کامل، نه WP_Error؛ درخواست‌های گروهی (batch) با WP_Error از کار می‌افتند.
		return rest_convert_error_to_response( new WP_Error( 'cnsec_admin_only', 'این بخش فقط برای مدیر کل سایت باز است.', array( 'status' => 403 ) ) );
	}
	return $result;
}, 10, 3 );
