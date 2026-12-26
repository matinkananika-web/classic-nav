<?php
/**
 * عنوان، توضیح و نشانی اصلی صفحه‌ها برای گوگل و شبکه‌های اجتماعی. در ظاهر سایت اثری ندارد.
 * نوشته‌ی مدیر (کادر «نمایش در گوگل») همیشه جلوتر از نوشته‌ی خودکار است.
 */

defined( 'ABSPATH' ) || exit;

const CLASSICNAV_NAME = 'کلاسیک ناو';

/** قصه‌ای که در نشانی صفحه‌ی قصه‌ها خواسته شده: رشته‌ی خالی یعنی فهرست، null یعنی پیدا نشد. */
function classicnav_current_story() {
	$id = isset( $_GET['story'] ) && is_string( $_GET['story'] ) ? sanitize_text_field( wp_unslash( $_GET['story'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( '' === $id ) {
		return '';
	}
	static $found = array();
	if ( ! array_key_exists( $id, $found ) ) {
		$item         = classicnav_item( 'id', $id );
		$found[ $id ] = $item ? classicnav_item_details( $item ) : null;
	}
	return $found[ $id ];
}

/** «، صفحه‌ی ۲» تا گوگل عنوان تکراری نبیند. */
function classicnav_page_suffix(): string {
	$page = (int) get_query_var( 'paged' );
	return $page > 1 ? '، صفحه‌ی ' . classicnav_fa_digits( $page ) : '';
}

/** متن ساده و کوتاه، بریده در مرز کلمه. */
function classicnav_brief( string $text, int $max = 155 ): string {
	$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $text ) ) );
	if ( mb_strlen( $text ) <= $max ) {
		return $text;
	}
	$cut = mb_substr( $text, 0, $max );
	// rtrim() بایت‌ها را می‌برد و حرف آخر فارسی را خراب می‌کند؛ پس با الگوی یونیکد.
	return preg_replace( '/[\s،؛:\-]+$/u', '', mb_substr( $cut, 0, mb_strrpos( $cut, ' ' ) ? mb_strrpos( $cut, ' ' ) : $max ) ) . '…';
}

/** اطلاعات واقعی یک کالا برای قالب عنوان و توضیح (classicnav-shop/inc/seo-text.php). */
function classicnav_seo_words( array $item ): array {
	$product = wc_get_product( $item['pid'] );
	$spec    = fn( $key ) => $product ? cns_spec_value( $product, $key ) : '';
	return array(
		'نام'         => $item['name'],
		'سال'         => $spec( 'year' ),
		'سریال'       => $item['serial'],
		'دوره'        => $spec( 'era' ),
		'پادشاه'      => $spec( 'ruler' ),
		'کشور'        => $spec( 'country' ),
		'جنس'         => $spec( 'material' ),
		'دسته'        => classicnav_item_term( $item )?->name,
		'کد'          => strtoupper( $item['id'] ),
		'توضیح کوتاه' => $item['description'],
		'مشخصات'      => implode( '، ', array_filter( array( $item['era'], $item['year'], $item['serial'] ? 'سریال ' . $item['serial'] : '' ) ) ),
	);
}

/** عنوان کالا: نام، و اگر سال یا سریال در نام نیست همان هم، تا دو قطعه‌ی هم‌نام عنوان یکسان نداشته باشند. */
function classicnav_product_title( array $item ): string {
	return function_exists( 'cns_seo_fill' ) ? cns_seo_fill( cns_seo_template( 'product_title' ), classicnav_seo_words( $item ), 64, true ) : $item['name'];
}

/** توضیح کالا: توضیح کوتاه خودش و مشخصات واقعی‌اش. قیمت نوشته نمی‌شود، چون در گوگل کهنه می‌ماند. */
function classicnav_product_text( array $item ): string {
	return classicnav_brief( function_exists( 'cns_seo_fill' ) ? cns_seo_fill( cns_seo_template( '' === trim( $item['description'] ) ? 'product_bare' : 'product_text' ), classicnav_seo_words( $item ), 153 ) : ( $item['description'] ? $item['description'] : $item['name'] ) );
}

/** ویترین و دسته‌ها. */
function classicnav_shop_meta(): array {
	$state = classicnav_shop_state();
	$term  = $state['term'];
	$title = 'ویترین سکه، اسکناس و مدال قدیمی';
	$text  = 'ویترین سکه، اسکناس و اشیای کلکسیونی کلاسیک ناو، همراه با قیمت هر نمونه.';
	if ( $term ) {
		$own    = trim( wp_strip_all_tags( (string) get_term_meta( $term->term_id, 'cns_seo_text', true ) ) );
		$own    = $own ? $own : trim( wp_strip_all_tags( $term->description ) );
		$parent = $term->parent ? get_term( $term->parent, $term->taxonomy ) : null;
		$title  = (string) get_term_meta( $term->term_id, 'cns_seo_title', true );
		$words  = array( 'نام' => $term->name, 'دسته‌ی مادر' => $parent instanceof WP_Term ? $parent->name : '' );
		$title  = $title ? $title : ( function_exists( 'cns_seo_fill' ) ? cns_seo_fill( cns_seo_template( 'term_title' ), $words ) : $term->name );
		$text   = $own ? wp_html_excerpt( $own, 200, '…' ) : classicnav_term_text( $term );
	} elseif ( function_exists( 'cns_seo' ) ) {
		$seo   = cns_seo( wc_get_page_id( 'shop' ) );
		$title = $seo['title'] ? $seo['title'] : $title;
		$text  = $seo['text'] ? $seo['text'] : $text;
	}
	$first = classicnav_items( array_slice( classicnav_shop_results()['ids'], 0, 1 ) );
	$image = $first && $first[0]['image'] ? (string) wp_get_attachment_image_url( $first[0]['image'], 'full' ) : '';
	return array( $title . classicnav_page_suffix(), $text . ( classicnav_page_suffix() ? mb_substr( classicnav_page_suffix(), 1 ) . '.' : '' ), $image, classicnav_shop_link() );
}

/** توضیح دسته‌ای که مدیر برایش چیزی ننوشته: دوره‌هایی که واقعاً در همین دسته کالا دارند. */
function classicnav_term_text( WP_Term $term ): string {
	$eras = 'product_cat' === $term->taxonomy && function_exists( 'cns_find_options' ) ? array_slice( cns_find_options( array( 'era' ), array( 'term' => $term->term_id ) )['era'], 0, 4 ) : array();
	$last = array_pop( $eras );
	$list = $eras ? implode( '، ', $eras ) . ' و ' . $last : (string) $last;
	return function_exists( 'cns_seo_fill' ) ? cns_seo_fill( cns_seo_template( 'term_text' ), array( 'نام' => $term->name, 'دسته‌ی مادر' => $term->parent ? get_term( $term->parent, $term->taxonomy )->name : '', 'دوره‌ها' => $list ) ) : $term->name;
}

/** پیوند صفحه‌ی قبل و بعد. */
function classicnav_page_links(): array {
	$page = max( 1, (int) get_query_var( 'paged' ) );
	if ( 'shop' === classicnav_page_key() ) {
		$pages = classicnav_shop_results()['pages'];
		$link  = fn( $n ) => classicnav_shop_link( array( 'page' => $n ) );
	} elseif ( 'story' === classicnav_page_key() && '' === classicnav_current_story() ) {
		$pages = classicnav_stories()['pages'];
		$link  = fn( $n ) => classicnav_paged_link( classicnav_stories_url(), $n );
	} elseif ( classicnav_list_page() ) {
		[ $pages, $url ] = classicnav_list_page();
		$link            = fn( $n ) => classicnav_paged_link( $url, $n );
	} else {
		return array();
	}
	return array_filter( array( 'prev' => $page > 1 ? $link( $page - 1 ) : '', 'next' => $page < $pages ? $link( $page + 1 ) : '' ) );
}

/** فهرست‌های چندصفحه‌ای دیگر: صفحه‌ی دوره، مجله، موضوع‌های مجله و آرشیو فروخته‌شده‌ها. [تعداد صفحه، نشانی صفحه‌ی اول] یا null */
function classicnav_list_page(): ?array {
	global $wp_query;
	if ( classicnav_page_era() ) {
		return array( classicnav_era_found( classicnav_page_era() )['pages'], (string) get_permalink( get_queried_object_id() ) );
	}
	if ( classicnav_is_sold_page() ) {
		return array( cns_sold_found()['pages'], cns_sold_url() );
	}
	if ( classicnav_is_journal() ) {
		return array( (int) $wp_query->max_num_pages, is_category() ? (string) get_term_link( get_queried_object() ) : (string) get_permalink( (int) get_option( 'page_for_posts' ) ) );
	}
	return null;
}

/** عنوان و توضیح خودکار یک برگه یا نوشته‌ی ساده. */
function classicnav_post_meta( WP_Post $post ): array {
	$known = array(
		'home'    => array( '', 'ویترین کلاسیک ناو؛ سکه، اسکناس و اشیای کلکسیونی ایران با قیمت شفاف و قصه‌ی هر قطعه.' ),
		'stories' => array( 'قصه‌ی پول‌های ایران', 'قصه‌های سکه‌ها، اسکناس‌ها و مدال‌های کلاسیک ناو، همراه با عکس نمونه.' ),
		'guide'   => array( 'راهنمای بررسی سکه‌ی قدیمی', 'راهنمای اولیه برای بررسی وزن، اندازه و لبه‌ی سکه‌ی قدیمی؛ اصالت یک سکه را از یک نشانه نمی‌توان تعیین کرد.' ),
		'about'   => array( 'درباره‌ی ما', 'درباره‌ی کلاسیک ناو؛ ویترین سکه، اسکناس و اشیای کلکسیونی ایران.' ),
		'museum'  => array( 'موزه کلاسیک ناو', 'داستان سه‌بعدی سکه‌های ایران در پنج فصل، از جیب مردم تا ویترین امروز.' ),
		'contact' => array( 'تماس با کلاسیک ناو', 'راه‌های تماس با کلاسیک ناو برای پرسیدن قیمت، موجودی یا وضعیت سفارش سکه، اسکناس و اشیای کلکسیونی.' ),
	);
	$key   = (int) get_option( 'page_on_front' ) === $post->ID && 'page' === get_option( 'show_on_front' ) ? 'home' : preg_replace( '#^templates/page-(\w+)\.php$#', '$1', (string) get_page_template_slug( $post ) );
	return $known[ $key ] ?? array( $post->post_title, classicnav_brief( $post->post_excerpt ? $post->post_excerpt : strip_shortcodes( $post->post_content ) ) );
}

// نوشته‌ی کم‌رنگ خانه‌های «نمایش در گوگل» در پیشخوان، همان است که سایت خودش می‌سازد.
add_filter( 'cns_seo_auto', function ( $auto, $post ) {
	if ( function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) === $post->ID ) {
		return array( 'ویترین سکه، اسکناس و مدال قدیمی', 'ویترین سکه، اسکناس و اشیای کلکسیونی کلاسیک ناو، همراه با قیمت هر نمونه.' );
	}
	if ( 'product' !== $post->post_type ) {
		$auto = classicnav_post_meta( $post );
		return array( $auto[0] ? $auto[0] : 'سکه، اسکناس و مدال قدیمی ایران', $auto[1] );
	}
	$product = wc_get_product( $post->ID );
	$item    = $product && $product->get_name() ? classicnav_build_item( $product ) : null;
	return $item ? array( classicnav_product_title( $item ), classicnav_product_text( $item ) ) : $auto;
}, 10, 2 );

/** عنوان، توضیح و عکس خودکار فهرست‌های classicnav_list_page: [عنوان، توضیح، عکس، ''] */
function classicnav_list_meta( ?WP_Post $post ): array {
	if ( classicnav_is_sold_page() ) {
		return array( 'آرشیو فروخته‌شده‌ها', 'سکه‌ها، اسکناس‌ها و اشیایی که در کلاسیک ناو فروخته شده‌اند؛ عکس، شناسنامه و قصه‌ی هر قطعه می‌ماند.', '', '' );
	}
	if ( is_category() ) {
		$term = get_queried_object();
		return array( $term->name . '، مجله', $term->description ? classicnav_brief( $term->description ) : 'نوشته‌های مجله‌ی کلاسیک ناو درباره‌ی ' . $term->name . '.', '', '' );
	}
	if ( $post && classicnav_is_journal() ) {
		return array( $post->post_title, 'نوشته‌های کلاسیک ناو درباره‌ی سکه، اسکناس، مدال و اشیای کلکسیونی، همراه با منبع هر نوشته.', (string) get_the_post_thumbnail_url( $post, 'full' ), '' );
	}
	$image = (string) get_the_post_thumbnail_url( $post, 'full' );
	$first = $image ? array() : classicnav_items( array_slice( classicnav_era_found( classicnav_page_era() )['ids'], 0, 1 ) );
	return array( ...classicnav_post_meta( $post ), $first && $first[0]['image'] ? (string) wp_get_attachment_image_url( $first[0]['image'], 'full' ) : $image, '' );
}

/** [عنوان، توضیح، عکس، نشانی اصلی] */
function classicnav_page_meta() {
	static $meta = null;
	return $meta ??= array( classicnav_find_page_meta() );
}

function classicnav_find_page_meta() {
	$key  = classicnav_page_key();
	$list = 'page' === $key ? classicnav_list_page() : null;
	$post = is_singular() || ( is_home() && ! is_front_page() ) ? get_queried_object() : null;
	$seo  = $post && function_exists( 'cns_seo' ) ? cns_seo( $post->ID ) : array( 'title' => '', 'text' => '' );
	$own  = fn( array $meta ) => array( $seo['title'] ? $seo['title'] : $meta[0], $seo['text'] ? $seo['text'] : $meta[1], $meta[2], $meta[3] );
	switch ( $key ) {
		case 'home':
			return $own( array( '', classicnav_post_meta( get_post( (int) get_option( 'page_on_front' ) ) ?? new WP_Post( (object) array() ) )[1], classicnav_asset( 'coin-scene/still.webp' ), home_url( '/' ) ) );
		case 'shop':
			return classicnav_shop_meta();
		case 'product':
			$item = classicnav_item( 'pid', get_queried_object_id() );
			return $item ? $own( array( classicnav_product_title( $item ), classicnav_product_text( $item ), (string) wp_get_attachment_image_url( $item['image'], 'full' ), $item['url'] ) ) : null;
		case 'story':
			$story = classicnav_current_story();
			if ( null === $story ) {
				return array( 'قصه پیدا نشد', '', '', '' );
			}
			if ( $story ) {
				return array( $story['storyTitle'], classicnav_brief( $story['storyText'] ) ?: classicnav_product_text( $story ), $story['photos'][0]['src'] ?? '', classicnav_stories_url( $story['id'] ) );
			}
			$meta = $own( array( ...classicnav_post_meta( $post ), '', classicnav_paged_link( classicnav_stories_url(), max( 1, (int) get_query_var( 'paged' ) ) ) ) );
			return array( $meta[0] . classicnav_page_suffix(), $meta[1] . ( classicnav_page_suffix() ? mb_substr( classicnav_page_suffix(), 1 ) . '.' : '' ), $meta[2], $meta[3] );
		case 'account':
			return array( is_user_logged_in() ? 'حساب من' : 'ورود یا ثبت‌نام', '', '', '' );
		case 'cart':
			return array( 'سبد خرید', '', '', '' );
	}
	if ( $list ) {
		$meta = $own( classicnav_list_meta( $post ) );
		return array( $meta[0] . classicnav_page_suffix(), $meta[1] . ( classicnav_page_suffix() ? mb_substr( classicnav_page_suffix(), 1 ) . '.' : '' ), $meta[2], classicnav_paged_link( $list[1], max( 1, (int) get_query_var( 'paged' ) ) ) );
	}
	if ( ! $post instanceof WP_Post ) {
		return null;
	}
	$image = (string) get_the_post_thumbnail_url( $post, 'full' );
	return $own( array( ...classicnav_post_meta( $post ), $image || 'museum' !== $key ? $image : classicnav_asset( 'coin-scene/still.webp' ), (string) wp_get_canonical_url( $post ) ) );
}

/** اگر افزونه‌ی سئو نصب باشد، عنوان و توضیح با خود آن است. */
function classicnav_has_seo_plugin() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}

add_filter( 'document_title_separator', fn() => '|' );
add_filter( 'document_title_parts', function ( $parts ) {
	if ( is_404() && ! ( 'story' === classicnav_page_key() ) ) {
		return array( 'title' => 'صفحه پیدا نشد', 'site' => CLASSICNAV_NAME );
	}
	$meta = classicnav_page_meta()[0];
	if ( ! $meta ) {
		return array_merge( $parts, array( 'site' => CLASSICNAV_NAME ) );
	}
	if ( 'home' === classicnav_page_key() ) {
		return array( 'title' => CLASSICNAV_NAME, 'tagline' => $meta[0] ? $meta[0] : 'سکه، اسکناس و مدال قدیمی ایران' );
	}
	return CLASSICNAV_NAME === $meta[0] || str_contains( $meta[0], CLASSICNAV_NAME ) ? array( 'title' => $meta[0] ) : array( 'title' => $meta[0], 'site' => CLASSICNAV_NAME );
} );

add_action( 'wp', function () {
	if ( ! classicnav_has_seo_plugin() ) {
		remove_action( 'wp_head', 'rel_canonical' );
	}
} );
// برچسب‌های اجتماعی را همین فایل کامل می‌نویسد؛ نسخه‌ی خود ووکامرس تکراری می‌شد.
add_filter( 'woocommerce_enable_open_graph', fn( $on ) => classicnav_has_seo_plugin() ? $on : false );
// نشانی کوتاه (‎?p=12) نشانی دوم همان صفحه است؛ شماره‌ی نسخه‌ها هم به کار بازدیدکننده نمی‌آید.
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
add_filter( 'the_generator', '__return_empty_string' );

add_action( 'wp_head', function () {
	// فیلم پیش از اولین نقاشی صفحه روشن می‌شود تا چیزی نپرد.
	if ( classicnav_has_film() ) {
		echo "<script>if(window.WebGLRenderingContext&&!matchMedia('(prefers-reduced-motion: reduce)').matches)document.documentElement.classList.add('film')</script>\n";
	}
	$meta = classicnav_has_seo_plugin() || is_404() ? null : classicnav_page_meta()[0];
	if ( ! $meta ) {
		return;
	}
	[ , $text, $image, $url ] = $meta;
	$url    = is_wp_error( $url ) ? '' : (string) $url;
	$hidden = classicnav_is_hidden_page();
	$tag    = fn( $attribute, $name, $value ) => '' !== $value && printf( "<meta %s=\"%s\" content=\"%s\">\n", esc_attr( $attribute ), esc_attr( $name ), esc_attr( $value ) );
	$tag( 'name', 'description', $text );
	if ( $hidden || '' === $url ) {
		return; // صفحه‌ی «در گوگل نیاید» نشانی اصلی و قبل و بعد لازم ندارد.
	}
	printf( "<link rel=\"canonical\" href=\"%s\">\n", esc_url( $url ) );
	foreach ( classicnav_page_links() as $rel => $link ) {
		printf( "<link rel=\"%s\" href=\"%s\">\n", esc_attr( $rel ), esc_url( $link ) );
	}
	$key = classicnav_page_key();
	$tag( 'property', 'og:type', 'product' === $key ? 'product' : ( ( 'story' === $key && classicnav_current_story() ) || in_array( $key, array( 'guide' ), true ) || is_single() ? 'article' : 'website' ) );
	// متن و عکسی که مدیر برای شبکه‌های اجتماعی گذاشته؛ خالی باشد همان گوگل.
	$own   = function_exists( 'cns_seo' ) ? cns_seo( 'shop' === $key ? ( is_shop() ? wc_get_page_id( 'shop' ) : 0 ) : ( is_singular() || is_home() ? get_queried_object_id() : 0 ) ) : array();
	$own   = 'story' === $key && classicnav_current_story() ? array() : $own;
	$file  = empty( $own['social_image'] ) ? false : wp_get_attachment_image_src( $own['social_image'], 'full' );
	$image = $file ? $file[0] : $image;
	$tag( 'property', 'og:title', empty( $own['social_title'] ) ? wp_get_document_title() : $own['social_title'] );
	$tag( 'property', 'og:description', empty( $own['social_text'] ) ? $text : $own['social_text'] );
	$tag( 'property', 'og:url', esc_url_raw( $url ) );
	$tag( 'property', 'og:site_name', CLASSICNAV_NAME );
	$tag( 'property', 'og:locale', 'fa_IR' );
	$tag( 'property', 'og:image', esc_url_raw( $image ) );
	$tag( 'name', 'twitter:card', $image ? 'summary_large_image' : 'summary' );
}, 2 );
