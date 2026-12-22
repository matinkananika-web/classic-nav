<?php
/**
 * عنوان، توضیح و نشانی اصلی صفحه‌ها برای گوگل و شبکه‌های اجتماعی. در ظاهر سایت اثری ندارد.
 */

defined( 'ABSPATH' ) || exit;

/** قصه‌ای که در نشانی صفحه‌ی قصه‌ها خواسته شده: رشته‌ی خالی یعنی فهرست، null یعنی پیدا نشد. */
function classicnav_current_story() {
	$id = isset( $_GET['story'] ) && is_string( $_GET['story'] ) ? sanitize_text_field( wp_unslash( $_GET['story'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	return '' === $id ? '' : classicnav_item( 'id', $id );
}

/** [عنوان، توضیح، عکس، نشانی اصلی] */
function classicnav_page_meta() {
	$key = classicnav_page_key();
	switch ( $key ) {
		case 'home':
			return array( '', 'ویترین کلاسیک ناو؛ سکه، اسکناس و اشیای کلکسیونی ایران با قیمت شفاف و قصه‌ی هر قطعه.', classicnav_asset( 'coin-scene/still.webp' ), home_url( '/' ) );
		case 'shop':
			return array( 'ویترین کالاها', 'ویترین سکه، اسکناس و اشیای کلکسیونی کلاسیک ناو، همراه با قیمت هر نمونه.', '', is_product_taxonomy() ? get_term_link( get_queried_object() ) : classicnav_shop_url() );
		case 'product':
			$item = classicnav_item( 'pid', get_queried_object_id() );
			return $item ? array( $item['name'], $item['description'], $item['photos'][0]['src'] ?? '', $item['url'] ) : null;
		case 'story':
			$story = classicnav_current_story();
			return $story
				? array( $story['storyTitle'], $story['description'], $story['photos'][0]['src'] ?? '', classicnav_stories_url( $story['id'] ) )
				: array( 'قصه‌ی پول‌های ایران', 'قصه‌های سکه‌ها، اسکناس‌ها و مدال‌های کلاسیک ناو، همراه با عکس نمونه.', '', classicnav_stories_url() );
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
	if ( $url && ! is_wp_error( $url ) ) {
		printf( "<meta property=\"og:url\" content=\"%1\$s\">\n<link rel=\"canonical\" href=\"%1\$s\">\n", esc_url( $url ) );
	}
}, 2 );

// سبد و پرداخت در گوگل نیایند.
add_filter( 'wp_robots', fn( $robots ) => 'cart' === classicnav_page_key() ? wp_robots_no_robots( $robots ) : $robots );
