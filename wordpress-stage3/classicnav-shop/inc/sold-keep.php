<?php
/**
 * صفحه‌ی کالای فروخته‌شده می‌ماند: عکس‌ها، شناسنامه و قصه‌اش ارزش تاریخی دارد و گوگل و لینک‌های دیگران به آن می‌رسند.
 *
 * کالای فروخته‌شده تا مدیر کل در صفحه‌ی همان کالا صریحاً اجازه ندهد، به زباله‌دان نمی‌رود و از حالت منتشرشده بیرون نمی‌آید.
 */

defined( 'ABSPATH' ) || exit;

const CNS_MAY_DROP = '_cns_may_drop';

/** آیا این صفحه باید بماند؟ */
function cns_must_keep( int $id ): bool {
	return 'product' === get_post_type( $id ) && 'publish' === get_post_status( $id ) && CNS_SOLD === get_post_meta( $id, CNS_STATUS, true ) && 'yes' !== get_post_meta( $id, CNS_MAY_DROP, true );
}

// با برداشتن خود دسترسی، دکمه‌ها هم دیده نمی‌شوند و REST و کار گروهی همان جواب را می‌گیرند.
add_filter( 'map_meta_cap', function ( $caps, $cap, $user, $args ) {
	return 'delete_post' === $cap && isset( $args[0] ) && cns_must_keep( $args[0] instanceof WP_Post ? $args[0]->ID : (int) $args[0] ) ? array( 'do_not_allow' ) : $caps;
}, 10, 4 );

add_filter( 'wp_insert_post_data', function ( $data, $row ) {
	$id = (int) ( $row['ID'] ?? 0 );
	if ( 'product' === $data['post_type'] && in_array( $data['post_status'], array( 'draft', 'pending', 'private' ), true ) && $id && cns_must_keep( $id ) && ! cns_drop_ticked( $id ) ) {
		$data['post_status'] = 'publish';
		set_transient( 'cns_note_' . get_current_user_id(), 'این کالا فروخته شده است و صفحه‌اش منتشر ماند. اگر واقعاً می‌خواهید برداشته شود، اول در کادر «انتشار» اجازه‌اش را بدهید.', 60 );
	}
	return $data;
}, 10, 2 );

/** تیک اجازه در همین فرم زده شده است. */
function cns_drop_ticked( int $id ): bool {
	return isset( $_POST['cns_may_drop_shown'], $_POST['cns_may_drop'] ) && (int) ( $_POST['post_ID'] ?? 0 ) === $id && current_user_can( 'manage_options' ); // phpcs:ignore WordPress.Security.NonceVerification -- وردپرس nonce فرم را پیش از ذخیره بررسی کرده است.
}

add_action( 'post_submitbox_misc_actions', function ( $post ) {
	if ( 'product' !== $post->post_type || 'publish' !== $post->post_status || CNS_SOLD !== get_post_meta( $post->ID, CNS_STATUS, true ) ) {
		return;
	}
	echo '<div class="misc-pub-section"><p style="margin:0 0 6px">این کالا فروخته شده و صفحه‌اش با عکس‌ها و شناسنامه نگه داشته می‌شود.</p>';
	if ( current_user_can( 'manage_options' ) ) {
		printf( '<input type="hidden" name="cns_may_drop_shown" value="1"><label><input type="checkbox" name="cns_may_drop" value="yes"%s> اجازه‌ی حذف یا پنهان کردن این صفحه</label>', checked( 'yes', get_post_meta( $post->ID, CNS_MAY_DROP, true ), false ) );
	}
	echo '</div>';
} );
add_action( 'save_post_product', function ( $id ) {
	if ( isset( $_POST['cns_may_drop_shown'] ) && (int) ( $_POST['post_ID'] ?? 0 ) === (int) $id && current_user_can( 'manage_options' ) && current_user_can( 'edit_post', $id ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		cns_drop_ticked( (int) $id ) ? update_post_meta( $id, CNS_MAY_DROP, 'yes' ) : delete_post_meta( $id, CNS_MAY_DROP );
	}
} );

/* ---- آرشیو فروخته‌شده‌ها: ‎/sold/ تا هیچ صفحه‌ی فروخته‌شده‌ای بدون لینک نماند ---- */

const CNS_SOLD_PAGE = 'sold';

add_action( 'init', function () {
	add_rewrite_rule( '^' . CNS_SOLD_PAGE . '/?$', 'index.php?cns_sold=1', 'top' );
	add_rewrite_rule( '^' . CNS_SOLD_PAGE . '/page/(\d+)/?$', 'index.php?cns_sold=1&paged=$matches[1]', 'top' );
} );
add_filter( 'query_vars', fn( $vars ) => array_merge( $vars, array( 'cns_sold' ) ) );
// فهرست را خود همین صفحه می‌سازد: وردپرس نه نوشته‌ها را بگردد و نه چون نوشته‌ای در «صفحه‌ی ۲» نیست، آن را ناموجود بداند.
add_filter( 'posts_pre_query', fn( $posts, $query ) => $query->is_main_query() && $query->get( 'cns_sold' ) ? array() : $posts, 10, 2 );
add_filter( 'pre_handle_404', fn( $done, $query ) => $done || $query->get( 'cns_sold' ), 10, 2 );

/** نشانی آرشیو، یا خالی اگر هنوز چیزی فروخته نشده است. */
function cns_sold_url(): string {
	static $any = null;
	$any ??= (bool) cns_find( array( 'archive' => 1, 'sold' => true, 'per_page' => 1, 'count' => false ) )['ids'];
	return $any ? ( get_option( 'permalink_structure' ) ? home_url( user_trailingslashit( '/' . CNS_SOLD_PAGE ) ) : add_query_arg( 'cns_sold', 1, home_url( '/' ) ) ) : '';
}
function cns_is_sold_page(): bool {
	return did_action( 'wp' ) && (bool) get_query_var( 'cns_sold' );
}
/** کالاهای همین صفحه از آرشیو، تازه‌ترین اول. */
function cns_sold_found(): array {
	static $found = null;
	return $found ??= cns_find( array( 'archive' => 1, 'sold' => true, 'sort' => 'new', 'page' => max( 1, (int) get_query_var( 'paged' ) ) ) );
}
add_action( 'wp', function () {
	if ( cns_is_sold_page() && ! is_admin() ) {
		$GLOBALS['wp_query']->is_home = false;
	}
} );
