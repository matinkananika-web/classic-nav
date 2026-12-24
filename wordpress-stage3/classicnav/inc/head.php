<?php
/**
 * عنوان، توضیح و نشانی اصلی صفحه‌ها برای گوگل و شبکه‌های اجتماعی. در ظاهر سایت اثری ندارد.
 */

defined( 'ABSPATH' ) || exit;

/** قصه‌ای که در نشانی صفحه‌ی قصه‌ها خواسته شده: رشته‌ی خالی یعنی فهرست، null یعنی پیدا نشد. */
function classicnav_current_story() {
	$id = isset( $_GET['story'] ) && is_string( $_GET['story'] ) ? sanitize_text_field( wp_unslash( $_GET['story'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( '' === $id ) {
		return '';
	}
	$item = classicnav_item( 'id', $id );
	return $item ? classicnav_item_details( $item ) : null;
}

/** «، صفحه‌ی ۲» تا گوگل عنوان تکراری نبیند. */
function classicnav_page_suffix(): string {
	$page = (int) get_query_var( 'paged' );
	return $page > 1 ? '، صفحه‌ی ' . classicnav_fa_digits( $page ) : '';
}

/** ویترین و دسته‌ها. نشانی اصلی صفحه‌ی فیلترشده، همان دسته‌ی بدون فیلتر است تا گوگل هزاران ترکیب فیلتر را نبیند. */
function classicnav_shop_meta(): array {
	$state = classicnav_shop_state();
	$term  = $state['term'];
	$plain = array( 'q' => '', 'specs' => array(), 'min' => null, 'max' => null, 'sort' => 'featured' );
	$url   = classicnav_shop_link( array_intersect_key( $state, $plain ) === $plain ? array() : $plain + array( 'page' => 1 ) );
	$title = 'ویترین کالاها';
	$text  = 'ویترین سکه، اسکناس و اشیای کلکسیونی کلاسیک ناو، همراه با قیمت هر نمونه.';
	if ( $term ) {
		$own   = trim( wp_strip_all_tags( (string) get_term_meta( $term->term_id, 'cns_seo_text', true ) ) );
		$own   = $own ? $own : trim( wp_strip_all_tags( $term->description ) );
		$title = (string) get_term_meta( $term->term_id, 'cns_seo_title', true );
		$title = $title ? $title : $term->name;
		$text  = $own ? wp_html_excerpt( $own, 200, '…' ) : "{$term->name} در ویترین کلاسیک ناو، همراه با عکس، مشخصات و قیمت هر نمونه.";
	}
	return array( $title . classicnav_page_suffix(), $text, '', $url );
}

/** پیوند صفحه‌ی قبل و بعد برای گوگل. */
function classicnav_page_links(): array {
	$page = max( 1, (int) get_query_var( 'paged' ) );
	if ( 'shop' === classicnav_page_key() ) {
		$pages = classicnav_shop_results()['pages'];
		$link  = fn( $n ) => classicnav_shop_link( array( 'page' => $n ) );
	} elseif ( 'story' === classicnav_page_key() && '' === classicnav_current_story() ) {
		$pages = classicnav_stories()['pages'];
		$link  = fn( $n ) => classicnav_paged_link( classicnav_stories_url(), $n );
	} else {
		return array();
	}
	return array_filter( array( 'prev' => $page > 1 ? $link( $page - 1 ) : '', 'next' => $page < $pages ? $link( $page + 1 ) : '' ) );
}

/** [عنوان، توضیح، عکس، نشانی اصلی] */
function classicnav_page_meta() {
	$key = classicnav_page_key();
	switch ( $key ) {
		case 'home':
			return array( '', 'ویترین کلاسیک ناو؛ سکه، اسکناس و اشیای کلکسیونی ایران با قیمت شفاف و قصه‌ی هر قطعه.', classicnav_asset( 'coin-scene/still.webp' ), home_url( '/' ) );
		case 'shop':
			return classicnav_shop_meta();
		case 'product':
			$item = classicnav_item( 'pid', get_queried_object_id() );
			return $item ? array( $item['name'], $item['description'], (string) wp_get_attachment_image_url( $item['image'], 'full' ), $item['url'] ) : null;
		case 'story':
			$story = classicnav_current_story();
			return $story
				? array( $story['storyTitle'], $story['description'], $story['photos'][0]['src'] ?? '', classicnav_stories_url( $story['id'] ) )
				: array( 'قصه‌ی پول‌های ایران' . classicnav_page_suffix(), 'قصه‌های سکه‌ها، اسکناس‌ها و مدال‌های کلاسیک ناو، همراه با عکس نمونه.', '', classicnav_paged_link( classicnav_stories_url(), max( 1, (int) get_query_var( 'paged' ) ) ) );
		case 'guide':
			return array( 'راهنمای بررسی سکه‌ی قدیمی', 'راهنمای اولیه برای بررسی وزن، اندازه و لبه‌ی سکه‌ی قدیمی؛ اصالت یک سکه را از یک نشانه نمی‌توان تعیین کرد.', '', get_permalink() );
		case 'about':
			return array( 'درباره‌ی ما', 'درباره‌ی کلاسیک ناو؛ ویترین سکه، اسکناس و اشیای کلکسیونی ایران.', '', get_permalink() );
		case 'account':
			return array( is_user_logged_in() ? 'حساب من' : 'ورود یا ثبت‌نام', '', '', '' );
		case 'cart':
			return array( 'سبد خرید', '', '', '' );
	}
	return null;
}

/** اگر افزونه‌ی سئو نصب باشد، عنوان و توضیح با خود آن است. */
function classicnav_has_seo_plugin() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}

add_filter( 'document_title_separator', fn() => '|' );
add_filter( 'document_title_parts', function ( $parts ) {
	$name = 'کلاسیک ناو';
	if ( is_404() ) {
		return array( 'title' => 'صفحه پیدا نشد', 'site' => $name );
	}
	$meta = classicnav_page_meta();
	if ( ! $meta ) {
		return $parts;
	}
	return '' === $meta[0] ? array( 'title' => $name, 'tagline' => 'هر سکه، یک قصه' ) : array( 'title' => $meta[0], 'site' => $name );
} );

add_action( 'wp', function () {
	if ( ! classicnav_has_seo_plugin() && classicnav_page_meta() ) {
		remove_action( 'wp_head', 'rel_canonical' );
	}
} );

add_action( 'wp_head', function () {
	// فیلم صفحه‌ی اول پیش از اولین نقاشی صفحه روشن می‌شود تا چیزی نپرد.
	if ( is_front_page() ) {
		echo "<script>if(window.WebGLRenderingContext&&!matchMedia('(prefers-reduced-motion: reduce)').matches)document.documentElement.classList.add('film')</script>\n";
	}
	$meta = classicnav_has_seo_plugin() ? null : classicnav_page_meta();
	if ( ! $meta ) {
		return;
	}
	[ $title, $text, $image, $url ] = $meta;
	if ( $text ) {
		printf( "<meta name=\"description\" content=\"%s\">\n", esc_attr( $text ) );
		printf( "<meta property=\"og:title\" content=\"%s\">\n", esc_attr( $title ? $title . ' | کلاسیک ناو' : 'کلاسیک ناو | قصه‌ی پول‌های ایران' ) );
		printf( "<meta property=\"og:description\" content=\"%s\">\n", esc_attr( $text ) );
	}
	if ( $image ) {
		printf( "<meta property=\"og:image\" content=\"%s\">\n", esc_url( $image ) );
	}
	foreach ( classicnav_page_links() as $rel => $link ) {
		printf( "<link rel=\"%s\" href=\"%s\">\n", esc_attr( $rel ), esc_url( $link ) );
	}
	if ( $url && ! is_wp_error( $url ) ) {
		printf( "<meta property=\"og:url\" content=\"%1\$s\">\n<link rel=\"canonical\" href=\"%1\$s\">\n", esc_url( $url ) );
	}
}, 2 );

// سبد و پرداخت در گوگل نیایند.
add_filter( 'wp_robots', fn( $robots ) => 'cart' === classicnav_page_key() ? wp_robots_no_robots( $robots ) : $robots );

/** دسته‌ای که هنوز کالا ندارد به گوگل معرفی نمی‌شود؛ با اولین کالا خودکار معرفی می‌شود. */
add_filter( 'wp_robots', function ( $robots ) {
	$empty = function_exists( 'cns_category_counts' ) && function_exists( 'is_product_category' ) && is_product_category() && empty( cns_category_counts()[ get_queried_object_id() ] );
	return $empty ? array( 'noindex' => true, 'follow' => true ) : $robots;
} );
add_filter( 'wp_sitemaps_taxonomies_query_args', function ( $args, $taxonomy ) {
	if ( 'product_cat' === $taxonomy && function_exists( 'cns_category_counts' ) ) {
		$used            = array_diff( array_keys( cns_category_counts() ), array( 0, (int) get_option( 'default_product_cat' ) ) );
		$args['include'] = $used ? $used : array( 0 );
	}
	return $args;
}, 10, 2 );
