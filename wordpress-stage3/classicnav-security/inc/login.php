<?php
/**
 * سقف رمز اشتباه و بستن راه‌هایی که از مرحله‌ی دوم رد نمی‌شوند.
 */

defined( 'ABSPATH' ) || exit;

function cnsec_failures( string $where, array $values, int $seconds ): int {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . cnsec_table() . " WHERE event = 'login_failed' AND at > %d AND $where", time() - $seconds, ...$values ) ); // phpcs:ignore WordPress.DB
}

/** بعد از بررسی رمز اجرا می‌شود و نتیجه را در هر حال رد می‌کند؛ پس در زمان بسته بودن، درست بودن رمز هم معلوم نمی‌شود. */
add_filter( 'authenticate', function ( $user, $name ) {
	if ( '' === (string) $name ) {
		return $user;
	}
	$known = get_user_by( 'login', $name ) ?: get_user_by( 'email', $name );
	$ip    = cnsec_ip();
	$over  = cnsec_failures( 'ip = %s', array( $ip ), 15 * MINUTE_IN_SECONDS ) >= 20
		|| ( $known && cnsec_failures( 'user_id = %d AND ip = %s', array( $known->ID, $ip ), 15 * MINUTE_IN_SECONDS ) >= 5 )
		|| ( $known && cnsec_failures( 'user_id = %d', array( $known->ID ), HOUR_IN_SECONDS ) >= 50 );
	if ( $over ) {
		do_action( 'cnsec_login_blocked', $known ? $known : null );
		return new WP_Error( 'cnsec_blocked', 'ورود ناموفق زیاد بود. ۱۵ دقیقه بعد دوباره امتحان کنید.' );
	}
	if ( is_wp_error( $user ) && in_array( $user->get_error_code(), array( 'invalid_username', 'invalid_email', 'incorrect_password', 'invalidcombo' ), true ) ) {
		return new WP_Error( 'incorrect_password', 'نام کاربری یا رمز درست نیست.' ); // معلوم نشود کدام اشتباه بود.
	}
	return $user;
}, 99, 2 );

// XML-RPC و «رمز برنامه» مرحله‌ی دوم ندارند و فروشگاه به آن‌ها نیازی ندارد.
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', '__return_empty_array' );
add_filter( 'wp_is_application_passwords_available', '__return_false' );
add_filter( 'wp_headers', function ( $headers ) {
	unset( $headers['X-Pingback'] );
	return $headers + array(
		'X-Content-Type-Options' => 'nosniff',
		'X-Frame-Options'        => 'SAMEORIGIN',
		'Referrer-Policy'        => 'strict-origin-when-cross-origin',
	);
} );
remove_action( 'wp_head', 'rsd_link' );

/* ---- نام کاربری مدیر و مشتری‌ها به بازدیدکننده نشان داده نشود ---- */

add_filter( 'rest_endpoints', function ( $routes ) {
	if ( ! current_user_can( 'list_users' ) && ! current_user_can( 'edit_posts' ) ) {
		foreach ( array_keys( $routes ) as $route ) {
			if ( preg_match( '#^/wp/v2/users(/(?!me)|$)#', $route ) ) {
				unset( $routes[ $route ] );
			}
		}
	}
	return $routes;
} );
add_filter( 'wp_sitemaps_add_provider', fn( $provider, $name ) => 'users' === $name ? false : $provider, 10, 2 );
add_action( 'template_redirect', function () {
	if ( is_author() || isset( $_GET['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		remove_action( 'template_redirect', 'redirect_canonical' );
	}
}, 1 );
add_filter( 'oembed_response_data', function ( $data ) {
	unset( $data['author_name'], $data['author_url'] );
	return $data;
} );
add_filter( 'the_author', fn( $name ) => is_feed() ? get_bloginfo( 'name' ) : $name );
