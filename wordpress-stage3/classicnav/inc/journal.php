<?php
/**
 * مجله: فهرست نوشته‌ها، موضوع‌ها و خود نوشته، با همان کارت‌ها و متن صفحه‌ی قصه‌ها.
 */

defined( 'ABSPATH' ) || exit;

/** فهرست مجله یا یکی از موضوع‌هایش. */
function classicnav_is_journal(): bool {
	return ( is_home() && ! is_front_page() ) || is_category();
}
function classicnav_is_sold_page(): bool {
	return function_exists( 'cns_is_sold_page' ) && cns_is_sold_page();
}

/** موضوع اصلی یک نوشته؛ دسته‌ی پیش‌فرض موضوع نیست. */
function classicnav_topic( int $post ): ?WP_Term {
	foreach ( get_the_category( $post ) as $term ) {
		if ( (int) get_option( 'default_category' ) !== $term->term_id ) {
			return $term;
		}
	}
	return null;
}

/** نام نویسنده، یا خالی اگر هنوز نام نمایشی نگذاشته است؛ نام کاربری ورود هیچ‌وقت نشان داده نمی‌شود. */
function classicnav_author( int $post ): string {
	$user = get_userdata( (int) get_post_field( 'post_author', $post ) );
	$name = $user ? trim( $user->display_name ) : '';
	return in_array( strtolower( $name ), $user ? array( strtolower( $user->user_login ), strtolower( $user->user_email ), strtolower( $user->user_nicename ) ) : array(), true ) ? '' : $name;
}

function classicnav_article_card( WP_Post $post, bool $first = false ): string {
	$image = get_post_thumbnail_id( $post );
	return sprintf(
		'<article class="product-card story-card"><a class="card-image-link" href="%s">%s<h2>%s</h2></a><p>%s</p></article>',
		esc_url( (string) get_permalink( $post ) ),
		$image ? sprintf( '<img class="collectible-image product-photo" src="%s" alt=""%s decoding="async">', esc_url( (string) wp_get_attachment_image_url( $image, 'classicnav-small' ) ), $first ? '' : ' loading="lazy"' ) : '<span class="collectible-image missing-photo">کلاسیک ناو</span>',
		esc_html( get_the_title( $post ) ),
		esc_html( implode( '، ', array_filter( array( classicnav_topic( $post->ID )?->name, cns_jalali( (int) get_post_time( 'U', true, $post ), false ) ) ) ) )
	);
}

/** متن نوشته با نشان روی تیترها، و فهرست مطالب اگر نوشته بلند باشد: [متن، فهرست] */
function classicnav_article_body( WP_Post $post ): array {
	$html = (string) apply_filters( 'the_content', $post->post_content );
	$list = array();
	$html = preg_replace_callback( '#<h([23])([^>]*)>(.*?)</h\1>#isu', function ( $m ) use ( &$list ) {
		$id     = preg_match( '/\sid=["\']([^"\']+)/', $m[2], $has ) ? $has[1] : 'part-' . ( count( $list ) + 1 );
		$list[] = array( (int) $m[1], $id, trim( wp_strip_all_tags( $m[3] ) ) );
		return sprintf( '<h%s%s>%s</h%1$s>', $m[1], $has ? $m[2] : $m[2] . ' id="' . $id . '"', $m[3] );
	}, $html );
	return array( $html, count( $list ) >= 3 && mb_strlen( wp_strip_all_tags( $html ) ) > 2500 ? $list : array() );
}

/** نوشته‌های مرتبط: هم‌موضوع، تازه‌ترین اول. @return WP_Post[] */
function classicnav_related_posts( int $post ): array {
	$topic = classicnav_topic( $post );
	return $topic ? get_posts( array( 'numberposts' => 4, 'category' => $topic->term_id, 'exclude' => array( $post ) ) ) : array();
}

/** پیوند نوشته‌های مجله در صفحه‌ی کالا و قصه؛ تا نوشته‌ای به این کالا پیوند ندهد، چیزی دیده نمی‌شود. */
function classicnav_item_articles( int $product ): string {
	$out = '';
	foreach ( function_exists( 'cns_item_posts' ) ? cns_item_posts( $product ) : array() as $post ) {
		$out .= sprintf( '<a class="text-link" href="%s">در مجله: %s <span>←</span></a>', esc_url( (string) get_permalink( $post ) ), esc_html( get_the_title( $post ) ) );
	}
	return $out;
}
