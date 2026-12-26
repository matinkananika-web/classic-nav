<?php
/**
 * معماری دسته‌ها: «محصولات › سئو › دسته‌ها».
 *
 * فهرست زیر پیشنهاد است و هیچ دسته‌ای خودکار ساخته نمی‌شود. کنار هر پیشنهاد، تعداد کالاهای واقعی‌ای نوشته می‌شود که با مشخصات
 * ثبت‌شده‌شان به آن می‌خورند؛ دکمه‌ی ساخت فقط وقتی می‌آید که کالای کافی باشد و همان مجموعه از قبل دسته‌ی دیگری نداشته باشد.
 */

defined( 'ABSPATH' ) || exit;

const CNS_TREE_MIN = 3; // دسته‌ای با یکی دو کالا برای گوگل و خریدار صفحه‌ی کم‌مایه است.

/** [کلید => نام، نامک، کلید دسته‌ی مادر، شرط: مشخصه => مقدارها، یا null برای دسته‌ای که خودش از قبل هست] */
function cns_tree(): array {
	$pahlavi = array( 'پهلوی اول', 'پهلوی دوم', 'پهلوی' );
	return array(
		'coin'              => array( 'سکه‌ها', '', '', null ),
		'coin-qajar'        => array( 'سکه‌های قاجار', 'qajar-coins', 'coin', array( 'era' => array( 'قاجار' ) ) ),
		'coin-pahlavi'      => array( 'سکه‌های پهلوی', 'pahlavi-coins', 'coin', array( 'era' => $pahlavi ) ),
		'coin-republic'     => array( 'سکه‌های جمهوری اسلامی', 'islamic-republic-coins', 'coin', array( 'era' => array( 'جمهوری اسلامی' ) ) ),
		'coin-foreign'      => array( 'سکه‌های خارجی', 'foreign-coins', 'coin', array( 'country' => '!ایران' ) ),
		'error'             => array( 'خطای ضرب', '', 'coin', null ),
		'set'               => array( 'مجموعه', '', 'coin', null ),
		'banknote'          => array( 'اسکناس‌ها', '', '', null ),
		'banknote-qajar'    => array( 'اسکناس‌های قاجار', 'qajar-banknotes', 'banknote', array( 'era' => array( 'قاجار' ) ) ),
		'banknote-pahlavi'  => array( 'اسکناس‌های پهلوی', 'pahlavi-banknotes', 'banknote', array( 'era' => $pahlavi ) ),
		'banknote-republic' => array( 'اسکناس‌های جمهوری اسلامی', 'islamic-republic-banknotes', 'banknote', array( 'era' => array( 'جمهوری اسلامی' ) ) ),
		'banknote-serial'   => array( 'اسکناس‌های سریال خاص', 'special-serial-banknotes', 'banknote', array( 'serialtype' => '*' ) ),
		'banknote-foreign'  => array( 'اسکناس‌های خارجی', 'foreign-banknotes', 'banknote', array( 'country' => '!ایران' ) ),
		'banknote-error'    => array( 'خطای چاپ', 'printing-errors', 'banknote', array( 'striking' => '*' ) ),
		'medal'             => array( 'مدال‌ها', '', '', null ),
		'antique'           => array( 'عتیقه‌جات و اشیای قدیمی', '', '', null ),
		'handicraft'        => array( 'صنایع دستی', '', '', null ),
		'art'               => array( 'آثار هنری', '', '', null ),
		'other'             => array( 'سایر کالاهای کلکسیونی', '', '', null ),
	);
}

/** کالاهای منتشرشده‌ای که با مشخصات ثبت‌شده به این پیشنهاد می‌خورند، فروخته‌شده‌ها هم. @return int[] */
function cns_tree_items( string $key ): array {
	global $wpdb;
	[ , , $parent, $rule ] = cns_tree()[ $key ];
	$top = $rule ? cns_category_by_key( $parent ) : null;
	if ( ! $top ) {
		return array();
	}
	$values = reset( $rule );
	$is     = is_array( $values ) ? 'IN (' . implode( ',', array_map( fn( $v ) => $wpdb->prepare( '%s', $v ), $values ) ) . ')' : ( '*' === $values ? "<> ''" : $wpdb->prepare( '<> %s', substr( $values, 1 ) ) );
	$in     = implode( ',', cns_term_taxonomy_ids( $top->term_id ) );
	cns_index_flush();
	// phpcs:ignore WordPress.DB -- مقدارها بالا امن شده‌اند.
	return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT f.product_id FROM ' . cns_index_table( 'facets' ) . " f JOIN $wpdb->posts p ON p.ID = f.product_id AND p.post_status = 'publish' JOIN $wpdb->term_relationships r ON r.object_id = p.ID AND r.term_taxonomy_id IN ($in) WHERE f.spec = %s AND f.value $is ORDER BY 1", key( $rule ) ) ) );
}

/** دسته‌ی ساخته‌شده‌ی یک پیشنهاد: از کلید، یا از نام یکسان زیر همان مادر. */
function cns_tree_term( string $key ): ?WP_Term {
	$term = cns_category_by_key( $key );
	if ( $term ) {
		return $term;
	}
	[ $name, , $parent ] = cns_tree()[ $key ];
	$top   = $parent ? cns_category_by_key( $parent ) : null;
	$found = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'name' => $name ) + ( $top ? array( 'parent' => $top->term_id ) : array() ) );
	return is_array( $found ) && $found ? $found[0] : null;
}

/** @return array{state:string,ids:int[],missing:int[],term:?WP_Term,say:string} state یکی از have، ready، few، same */
function cns_tree_state( string $key ): array {
	[ , , $parent, $rule ] = cns_tree()[ $key ];
	$term = cns_tree_term( $key );
	$ids  = cns_tree_items( $key );
	$out  = array( 'state' => 'few', 'ids' => $ids, 'missing' => array(), 'term' => $term, 'say' => '' );
	if ( $term ) {
		$in             = array_map( 'intval', (array) get_objects_in_term( $term->term_id, 'product_cat' ) );
		$out['missing'] = array_values( array_diff( $ids, $in ) );
		$out['state']   = 'have';
		$out['say']     = $rule || $in || get_term_children( $term->term_id, 'product_cat' ) ? 'هست' : 'هست؛ تا اولین کالا در منو و گوگل دیده نمی‌شود';
		return $out;
	}
	if ( ! $rule ) {
		$out['say'] = 'هنوز ساخته نشده';
		return $out;
	}
	if ( count( $ids ) < CNS_TREE_MIN ) {
		$out['say'] = $ids ? 'زود است: فقط ' . cns_fa_digits( count( $ids ) ) . ' کالا دارد' : 'هنوز کالایی ندارد';
		return $out;
	}
	$top  = cns_category_by_key( $parent );
	$all  = $top ? array_map( 'intval', (array) get_objects_in_term( cns_tree_ids( $top->term_id ), 'product_cat' ) ) : array();
	$rest = array_diff( array_filter( array_unique( $all ), fn( $id ) => 'publish' === get_post_status( $id ) ), $ids );
	if ( ! $rest ) {
		return array( 'state' => 'same', 'say' => 'تکراری می‌شود: همه‌ی کالاهای دسته‌ی مادر همین‌ها هستند' ) + $out;
	}
	return array( 'state' => 'ready', 'say' => 'آماده‌ی ساخت' ) + $out;
}
function cns_tree_ids( int $term ): array {
	return array_merge( array( $term ), array_map( 'intval', (array) get_term_children( $term, 'product_cat' ) ) );
}

add_action( 'admin_post_cns_tree', function () {
	check_admin_referer( 'cns_tree' );
	$key = sanitize_key( $_POST['key'] ?? '' );
	if ( ! current_user_can( 'manage_product_terms' ) || ! current_user_can( 'edit_others_products' ) || ! isset( cns_tree()[ $key ] ) ) {
		wp_die( 'دسترسی ندارید.', '', array( 'response' => 403 ) );
	}
	$now                        = cns_tree_state( $key );
	[ $name, $slug, $parent ]   = cns_tree()[ $key ];
	$say                        = array( 'error', 'کاری انجام نشد؛ وضعیت این دسته عوض شده است.' );
	if ( 'ready' === $now['state'] || $now['missing'] ) {
		$term = $now['term'] ? $now['term']->term_id : 0;
		if ( ! $term ) {
			$new = wp_insert_term( $name, 'product_cat', array( 'slug' => $slug, 'parent' => cns_category_by_key( $parent )->term_id ) );
			if ( ! is_wp_error( $new ) ) {
				$term = (int) $new['term_id'];
				update_term_meta( $term, 'cns_key', $key );
			}
		}
		foreach ( array_slice( $term ? ( $now['missing'] ? $now['missing'] : $now['ids'] ) : array(), 0, 300 ) as $id ) { // بقیه با زدن دوباره‌ی دکمه.
			// دسته‌ی قبلی کالا می‌ماند؛ نشانی کالا به دسته ربطی ندارد و عوض نمی‌شود.
			wp_set_object_terms( $id, $term, 'product_cat', true );
			cns_index_queue( $id );
		}
		cns_index_flush();
		$say = $term ? array( 'success', '«' . $name . '» آماده است.' ) : $say;
	}
	set_transient( 'cns_seo_say_' . get_current_user_id(), $say, 60 );
	wp_safe_redirect( cns_seo_url( 'tree' ) );
	exit;
} );

function cns_tree_tab(): void {
	$form = fn( $key, $label ) => sprintf( '<form method="post" action="%s"><input type="hidden" name="action" value="cns_tree"><input type="hidden" name="key" value="%s">%s<button class="button">%s</button></form>', esc_url( admin_url( 'admin-post.php' ) ), esc_attr( $key ), wp_nonce_field( 'cns_tree', '_wpnonce', false, false ), esc_html( $label ) );
	// phpcs:disable WordPress.Security.EscapeOutput -- تکه‌ها همان‌جا امن شده‌اند.
	echo '<h2>معماری دسته‌ها</h2><p>پیشنهاد برای رشد تا ۳۰۰۰ کالا. تعدادها از مشخصات ثبت‌شده‌ی خود کالاها آمده است. با «ساختن»، زیردسته ساخته و همان کالاها به آن اضافه می‌شوند؛ دسته‌ی قبلی و نشانی کالاها عوض نمی‌شود. زیردسته‌ی تازه در پنجره‌ی فیلتر ویترین می‌آید، نه در منوی بالا.</p><table class="widefat striped"><thead><tr><th>دسته</th><th>کالای متناظر</th><th>وضعیت</th><th></th></tr></thead><tbody>';
	foreach ( cns_tree() as $key => [ $name, , $parent, $rule ] ) {
		$now = cns_tree_state( $key );
		$n   = $rule ? count( $now['ids'] ) : ( $now['term'] ? count( array_unique( (array) get_objects_in_term( cns_tree_ids( $now['term']->term_id ), 'product_cat' ) ) ) : 0 );
		printf(
			'<tr><td>%s%s</td><td>%s</td><td>%s%s</td><td>%s</td></tr>',
			$parent ? '<span aria-hidden="true">— </span>' : '',
			$now['term'] ? '<a href="' . esc_url( (string) get_edit_term_link( $now['term'], 'product_cat' ) ) . '">' . esc_html( $now['term']->name ) . '</a>' : esc_html( $name ),
			esc_html( cns_fa_digits( $n ) ),
			esc_html( $now['say'] ),
			$now['term'] && $now['missing'] ? '؛ ' . esc_html( cns_fa_digits( count( $now['missing'] ) ) ) . ' کالا به آن می‌خورند ولی در آن نیستند' : '',
			'ready' === $now['state'] ? $form( $key, 'ساختن' ) : ( $now['term'] && $now['missing'] ? $form( $key, 'افزودن کالاها' ) : '' )
		);
	}
	echo '</tbody></table>';
	$page = get_post( (int) get_option( 'page_for_posts' ) );
	echo '<h2>مجله</h2>';
	if ( $page ) {
		echo '<p>صفحه‌ی مجله: <a href="' . esc_url( (string) get_permalink( $page ) ) . '">' . esc_html( $page->post_title ) . '</a>، ' . esc_html( cns_fa_digits( cns_journal_count() ) ) . ' نوشته‌ی منتشرشده. تا اولین نوشته منتشر نشود، در گوگل نمی‌آید. موضوع‌ها را در «نوشته‌ها › دسته‌ها» بسازید. برای دیده شدن در منو، صفحه را در «نمایش › فهرست‌ها» اضافه کنید.</p>';
	} else {
		echo '<p>مجله هنوز صفحه‌ای ندارد.</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="cns_journal_page">' . wp_nonce_field( 'cns_journal_page', '_wpnonce', false, false ) . '<button class="button">ساختن صفحه‌ی مجله</button></form>';
	}
	// phpcs:enable
}
