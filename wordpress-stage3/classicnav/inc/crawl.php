<?php
/**
 * گوگل چه چیزی را ببیند: صفحه‌هایی که نباید ایندکس شوند، نقشه‌ی سایت، robots.txt و ریدایرکت نشانی‌های سایت قبلی.
 */

defined( 'ABSPATH' ) || exit;

/** آیا این ویترین فیلتر، جست‌وجو یا ترتیب دیگری دارد؟ */
function classicnav_shop_is_filtered(): bool {
	$state = classicnav_shop_state();
	return '' !== $state['q'] || $state['specs'] || null !== $state['min'] || null !== $state['max'] || 'featured' !== $state['sort'];
}

/**
 * صفحه‌ای که نباید در گوگل بیاید: خصوصی، تکراری یا خالی. پیوندهایش دنبال می‌شوند.
 * این صفحه‌ها در robots.txt بسته نیستند؛ گوگل باید بتواند همین دستور را در خود صفحه بخواند.
 */
function classicnav_is_hidden_page(): bool {
	static $hidden = null;
	if ( null !== $hidden || ! did_action( 'wp' ) ) {
		return (bool) $hidden;
	}
	$key    = classicnav_page_key();
	$object = get_queried_object();
	$hidden = in_array( $key, array( 'cart', 'account' ), true )
		|| is_search() || is_date() || is_author() || is_tag() || is_attachment() || is_tax( 'post_format' )
		|| ( is_home() && ! is_front_page() && ! have_posts() )
		|| ( is_category() && ( (int) get_option( 'default_category' ) === get_queried_object_id() || ! $object->count ) )
		|| ( 'shop' === $key && ( classicnav_shop_is_filtered() || ( is_product_taxonomy() && ! is_product_category() ) || ! classicnav_shop_results()['total'] ) )
		|| ( is_singular() && ( post_password_required() || ( function_exists( 'cns_seo' ) && cns_seo( get_queried_object_id() )['hide'] ) ) );
	return $hidden;
}

/** نشانی دوم همان صفحه به نشانی اصلی می‌رود، تا گوگل یک صفحه را با چند نشانی نبیند. خالی یعنی همین درست است. */
function classicnav_better_address(): string {
	$path  = rawurldecode( (string) wp_parse_url( sanitize_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH ) ); // phpcs:ignore WordPress.Security
	$paged = (int) get_query_var( 'paged' );
	$key   = classicnav_page_key();
	$list  = in_array( $key, array( 'shop', 'story' ), true ) || classicnav_list_page() || is_archive() || is_search();
	if ( is_product_category() ) {
		// زیردسته بدون نام مادرش هم باز می‌شود.
		$right = rawurldecode( (string) wp_parse_url( (string) get_term_link( get_queried_object() ), PHP_URL_PATH ) );
		if ( ! str_starts_with( trailingslashit( $path ), trailingslashit( $right ) ) ) {
			return classicnav_paged_link( (string) get_term_link( get_queried_object() ), max( 1, $paged ) );
		}
	}
	if ( preg_match( '#/page/0*1/?$#', $path ) ) {
		return home_url( user_trailingslashit( preg_replace( '#/page/0*1/?$#', '', substr( $path, strlen( untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) ) ) ) ) ) );
	}
	if ( ! $list && ( $paged > 1 || (int) get_query_var( 'page' ) > 1 ) && ( is_singular() || is_front_page() ) && ! str_contains( get_queried_object()->post_content ?? '', '<!--nextpage-->' ) ) {
		return is_front_page() ? home_url( '/' ) : (string) get_permalink( get_queried_object_id() );
	}
	return '';
}

add_action( 'template_redirect', function () {
	if ( is_404() || is_feed() || is_preview() || classicnav_is_part() || ! in_array( $_SERVER['REQUEST_METHOD'] ?? '', array( 'GET', 'HEAD' ), true ) || classicnav_is_flow() ) {
		return;
	}
	$to = classicnav_better_address();
	if ( '' !== $to ) {
		$more = (string) wp_parse_url( sanitize_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_QUERY ); // phpcs:ignore WordPress.Security
		wp_safe_redirect( $to . ( $more ? '?' . $more : '' ), 301, 'Classic Nav' );
		exit;
	}
	$list = classicnav_list_page();
	if ( $list && (int) get_query_var( 'paged' ) > max( 1, $list[0] ) || ( classicnav_is_sold_page() && ! cns_sold_found()['ids'] ) ) {
		$GLOBALS['wp_query']->set_404();
		status_header( 404 );
		remove_action( 'template_redirect', 'redirect_canonical' );
	}
}, 8 );

add_filter( 'wp_robots', function ( $robots ) {
	if ( ! classicnav_is_hidden_page() ) {
		return $robots;
	}
	return array( 'noindex' => true ) + ( empty( $robots['nofollow'] ) ? array( 'follow' => true ) : array( 'nofollow' => true ) );
}, 20 );

// خوراک‌ها (RSS) همان محتوای صفحه‌ها هستند.
add_action( 'template_redirect', function () {
	if ( is_feed() && ! headers_sent() ) {
		header( 'X-Robots-Tag: noindex, follow' );
	}
} );

add_filter( 'robots_txt', function ( $text, $public ) {
	// بخش‌های میانی ویترین که theme.js می‌گیرد، تکرار همان صفحه‌اند.
	return $public ? preg_replace( '/^(User-agent: \*\R)/m', "$1Disallow: /*?cn_part=\nDisallow: /*?*&cn_part=\n", $text, 1 ) : $text;
}, 20, 2 );

/* ---- نقشه‌ی سایت: /wp-sitemap.xml خود وردپرس، به‌اضافه‌ی قصه‌ها و بدون صفحه‌های بالا ---- */

add_action( 'init', function () {
	if ( class_exists( 'WP_Sitemaps_Provider' ) && function_exists( 'cns_seo_hidden_ids' ) ) {
		require_once __DIR__ . '/class-classicnav-story-sitemap.php';
		wp_register_sitemap_provider( 'stories', new Classicnav_Story_Sitemap() );
	}
} );

add_filter( 'wp_sitemaps_taxonomies', function ( $taxonomies ) {
	return array_intersect_key( $taxonomies, array( 'product_cat' => 1, 'category' => 1 ) );
} );
add_filter( 'wp_sitemaps_taxonomies_query_args', function ( $args, $taxonomy ) {
	if ( 'category' === $taxonomy ) {
		$args['exclude'] = array( (int) get_option( 'default_category' ) );
	}
	if ( 'product_cat' === $taxonomy && function_exists( 'cns_category_counts' ) ) {
		// دسته‌ای که هنوز کالا ندارد معرفی نمی‌شود؛ با اولین کالا خودکار می‌آید.
		$used            = array_diff( array_keys( cns_category_counts() ), array( 0, (int) get_option( 'default_product_cat' ) ) );
		$args['include'] = $used ? $used : array( 0 );
	}
	return $args;
}, 10, 2 );
add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $type ) {
	$out = function_exists( 'cns_seo_hidden_ids' ) ? cns_seo_hidden_ids() : array();
	if ( 'page' === $type && function_exists( 'cns_seo_private_pages' ) ) {
		$out = array_merge( $out, cns_seo_private_pages(), '' === classicnav_shop_call( 'cns_journal_url', '' ) ? array_filter( array( (int) get_option( 'page_for_posts' ) ) ) : array() );
	}
	if ( $out ) {
		$args['post__not_in'] = array_merge( $args['post__not_in'] ?? array(), $out ); // phpcs:ignore WordPressVIPMinimum
	}
	$args['has_password'] = false;
	return $args;
}, 10, 2 );

/* ---- نشانی‌های سایت قبلی (GitHub Pages) ---- */

/** /product.html?id=coin-reza → صفحه‌ی همان کالا. خالی یعنی صفحه‌ی متناظری نیست و ۴۰۴ درست است. */
function classicnav_old_address( string $path, array $query ): string {
	if ( ! preg_match( '#(?:^|/)([a-z0-9-]+)\.html$#i', $path, $m ) ) {
		return '';
	}
	$get  = fn( $key ) => isset( $query[ $key ] ) && is_string( $query[ $key ] ) ? sanitize_text_field( $query[ $key ] ) : '';
	$page = fn( $name ) => classicnav_page_url_by_template( "templates/page-{$name}.php" );
	switch ( strtolower( $m[1] ) ) {
		case 'index':
		case 'home-old':
			return home_url( '/' );
		case 'shop':
			$term = $get( 'category' ) && function_exists( 'cns_category_by_key' ) ? cns_category_by_key( $get( 'category' ) ) : null;
			$args = array_filter( array( 'era' => $get( 'era' ), 'ruler' => $get( 'ruler' ) ), fn( $v ) => '' !== $v && 'all' !== $v );
			$url  = $term ? get_term_link( $term ) : classicnav_shop_url();
			if ( array( 'era' ) === array_keys( $args ) ) {
				// همان مجموعه اگر صفحه‌ی مستقلی دارد (زیردسته یا صفحه‌ی دوره)، یک‌راست به همان می‌رود؛ وگرنه به ویترینِ فیلترشده.
				$sub = $term ? classicnav_shop_call( 'cns_era_categories', array(), $args['era'], array( $term->term_id ) ) : array();
				if ( $sub && array( $args['era'] ) === cns_category_eras( $sub[0] ) ) {
					return (string) get_term_link( $sub[0] );
				}
				$own = $term ? '' : classicnav_shop_call( 'cns_era_page_url', '', $args['era'] );
				if ( '' !== $own ) {
					return $own;
				}
			}
			return is_wp_error( $url ) ? classicnav_shop_url() : add_query_arg( array_map( 'rawurlencode', $args ), $url );
		case 'product':
			$item = '' === $get( 'id' ) ? null : classicnav_item( 'id', $get( 'id' ) );
			return $item ? $item['url'] : ( '' === $get( 'id' ) ? classicnav_shop_url() : '' );
		case 'story':
			$item = '' === $get( 'id' ) ? null : classicnav_item( 'id', $get( 'id' ) );
			return $item ? classicnav_stories_url( $item['id'] ) : ( '' === $get( 'id' ) ? classicnav_stories_url() : '' );
		case 'guide':
		case 'about':
			return $page( strtolower( $m[1] ) );
		case 'cart':
			return function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '';
		case 'login':
		case 'test-login':
			return classicnav_account_url();
	}
	return '';
}

add_action( 'template_redirect', function () {
	if ( ! is_404() ) {
		return;
	}
	$path = (string) wp_parse_url( sanitize_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security
	$url  = classicnav_old_address( $path, wp_unslash( $_GET ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( '' !== $url ) {
		wp_safe_redirect( $url, 301, 'Classic Nav' );
		exit;
	}
}, 1 );
