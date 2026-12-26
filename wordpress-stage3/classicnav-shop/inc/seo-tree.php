<?php
/**
 * معماری دسته‌ها: «محصولات › سئو › دسته‌ها».
 *
 * فهرست زیر پیشنهاد است. کنار هر پیشنهاد، تعداد کالاهای واقعی‌ای نوشته می‌شود که با مشخصات ثبت‌شده‌شان به آن می‌خورند؛ دکمه‌ی ساخت
 * فقط وقتی می‌آید که کالای کافی باشد و همان مجموعه از قبل دسته‌ی دیگری نداشته باشد. فقط چهار زیردسته‌ای که صاحب فروشگاه تأیید
 * کرده (CNS_TREE_APPROVED) یک بار خودکار ساخته می‌شوند؛ بقیه با دکمه.
 */

defined( 'ABSPATH' ) || exit;

const CNS_TREE_MIN      = 3; // دسته‌ای با یکی دو کالا برای گوگل و خریدار صفحه‌ی کم‌مایه است.
const CNS_TREE_APPROVED = array( 'coin-qajar', 'coin-pahlavi', 'banknote-pahlavi', 'banknote-republic' );
const CNS_TREE_DUE      = 'cns_tree_due'; // زیردسته‌های تأییدشده‌ای که هنوز ساخته نشده‌اند.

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

/**
 * متن آغازین زیردسته‌ها: [توضیح زیر عنوان، عنوان گوگل، توضیح گوگل]. درباره‌ی خرید از همین فهرست است، نه تاریخ آن دوره؛ تاریخ جایش
 * صفحه‌ی خود دوره است. بعد از ساخت، هر سه فقط از «محصولات › دسته‌ها» عوض می‌شوند.
 */
function cns_tree_texts( string $key ): array {
	return array(
		'coin-qajar'        => array( 'سکه‌هایی که در شناسنامه‌شان دوره‌ی قاجار ثبت شده؛ هر قطعه با عکس، مشخصات و قیمت خودش.', 'خرید سکه‌های قاجار', 'سکه‌های دوره‌ی قاجار در ویترین کلاسیک ناو. پادشاه، سال ضرب و عکس هر قطعه را ببینید و همان نمونه را سفارش دهید یا درباره‌اش بپرسید.' ),
		'coin-pahlavi'      => array( 'سکه‌های پهلوی اول و پهلوی دوم؛ هر قطعه با عکس، مشخصات و قیمت خودش.', 'خرید سکه‌های پهلوی', 'سکه‌های پهلوی اول و دوم در ویترین کلاسیک ناو. سال ضرب، ارزش اسمی و عکس هر قطعه را ببینید و همان نمونه را سفارش دهید یا درباره‌اش بپرسید.' ),
		'banknote-pahlavi'  => array( 'اسکناس‌های پهلوی اول و پهلوی دوم؛ هر برگ با عکس، مشخصات و قیمت خودش.', 'خرید اسکناس‌های پهلوی', 'اسکناس‌های دوره‌ی پهلوی در ویترین کلاسیک ناو. ارزش اسمی، شماره‌ی سریال و عکس هر برگ را ببینید و همان نمونه را سفارش دهید یا درباره‌اش بپرسید.' ),
		'banknote-republic' => array( 'اسکناس‌هایی که در شناسنامه‌شان دوره‌ی جمهوری اسلامی ثبت شده؛ هر برگ با عکس، مشخصات و قیمت خودش.', 'خرید اسکناس‌های جمهوری اسلامی', 'اسکناس‌های دوره‌ی جمهوری اسلامی در ویترین کلاسیک ناو. ارزش اسمی، شماره‌ی سریال و عکس هر برگ یا دسته را ببینید و همان نمونه را سفارش دهید یا درباره‌اش بپرسید.' ),
	)[ $key ] ?? array( '', '', '' );
}

/** زیردسته را اگر نیست می‌سازد و کالاهای جامانده را به آن اضافه می‌کند. دسته‌ی قبلی کالا می‌ماند و نشانی کالا عوض نمی‌شود. */
function cns_tree_make( string $key ): bool {
	$now                      = cns_tree_state( $key );
	[ $name, $slug, $parent ] = cns_tree()[ $key ];
	if ( 'ready' !== $now['state'] && ! $now['missing'] ) {
		return false;
	}
	$term = $now['term'] ? $now['term']->term_id : 0;
	if ( ! $term ) {
		[ $about, $title, $text ] = cns_tree_texts( $key );
		$new                      = wp_insert_term( $name, 'product_cat', array( 'slug' => $slug, 'parent' => cns_category_by_key( $parent )->term_id, 'description' => $about ) );
		if ( is_wp_error( $new ) ) {
			return false;
		}
		$term = (int) $new['term_id'];
		foreach ( array_filter( array( 'cns_key' => $key, 'cns_seo_title' => $title, 'cns_seo_text' => $text ) ) as $meta => $value ) {
			update_term_meta( $term, $meta, $value );
		}
	}
	foreach ( array_slice( $now['missing'] ? $now['missing'] : $now['ids'], 0, 300 ) as $id ) { // بقیه در نوبت بعد.
		wp_set_object_terms( $id, $term, 'product_cat', true );
		cns_index_queue( $id );
	}
	cns_index_flush();
	return true;
}

/**
 * ساخت خودکار زیردسته‌های تأییدشده، هرکدام فقط یک بار: اگر مدیر بعداً یکی را حذف کند، برنمی‌گردد. تا نمایه‌ی کالاها کامل نشده یا
 * کالای کافی وارد نشده، صبر می‌کند. در بازدید مشتری اجرا نمی‌شود.
 */
function cns_tree_due(): void {
	global $wpdb;
	$due = get_option( CNS_TREE_DUE, CNS_TREE_APPROVED );
	if ( ! $due || wp_installing() || (int) get_option( 'cns_setup' ) < 2 || get_transient( 'cns_tree_wait' ) || '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $wpdb->prefix . 'cns_tree' ) ) ) {
		return;
	}
	set_transient( 'cns_tree_wait', 1, 5 * MINUTE_IN_SECONDS );
	if ( ! cns_index_left() ) {
		foreach ( $due as $i => $key ) {
			$made = cns_tree_make( $key );
			if ( ( $made || cns_tree_term( $key ) ) && ! cns_tree_state( $key )['missing'] ) {
				unset( $due[ $i ] );
			}
		}
		update_option( CNS_TREE_DUE, array_values( $due ) );
	}
	$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $wpdb->prefix . 'cns_tree' ) );
}
add_action( 'admin_init', fn() => wp_doing_ajax() || cns_tree_due(), 30 );
add_action( 'cns_index_daily', 'cns_tree_due', 20 );

/**
 * کالایی که تازه ثبت یا اصلاح می‌شود، خودش به زیردسته‌ی دوره‌ی ثبت‌شده‌اش می‌رود و از زیردسته‌ی دوره‌ی قبلی بیرون می‌آید. فقط
 * زیردسته‌هایی که از همین فهرست ساخته شده‌اند؛ کالای بی‌دوره دست نمی‌خورد. @param int[] $ids
 */
function cns_tree_sync( array $ids ): void {
	static $busy = false;
	if ( $busy || ! $ids || ! taxonomy_exists( 'product_cat' ) ) {
		return; // هنگام نصب، شاید ووکامرس هنوز دسته‌ها را نساخته باشد.
	}
	$rules = array();
	foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'meta_key' => 'cns_key', 'meta_value' => array_keys( array_filter( cns_tree(), fn( $x ) => isset( $x[3]['era'] ) ) ), 'meta_compare' => 'IN' ) ) as $term ) {
		$rules[ $term->term_id ] = array( $term->parent, cns_tree()[ get_term_meta( $term->term_id, 'cns_key', true ) ][3]['era'] );
	}
	$busy = true;
	foreach ( $rules ? $ids : array() as $id ) {
		$product = 'product' === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ? wc_get_product( $id ) : null;
		$eras    = $product ? array_map( 'trim', preg_split( '/[،|]/u', strtr( cns_product_specs( $product )['era'] ?? '', array( 'ي' => 'ی', 'ك' => 'ک' ) ), -1, PREG_SPLIT_NO_EMPTY ) ) : array();
		if ( ! $eras ) {
			continue;
		}
		$have = array_map( 'intval', wp_get_object_terms( $id, 'product_cat', array( 'fields' => 'ids' ) ) );
		$all  = array_merge( $have, ...array_map( fn( $t ) => get_ancestors( $t, 'product_cat', 'taxonomy' ), $have ) );
		$fit  = array_keys( array_filter( $rules, fn( $rule ) => array_intersect( $eras, $rule[1] ) && in_array( $rule[0], $all, true ) ) );
		$want = $fit ? array_unique( array_merge( array_diff( $have, array_keys( $rules ) ), $fit ) ) : $have;
		if ( array_diff( $want, $have ) || array_diff( $have, $want ) ) {
			wp_set_object_terms( $id, array_values( $want ), 'product_cat' );
		}
	}
	$busy = false;
}

/** زیردسته‌های ساخته‌شده‌ی یک دوره، برای پیوند از صفحه‌ی دوره، قصه و نوشته؛ $parents: فقط زیر همین دسته‌ها. @return WP_Term[] */
function cns_era_categories( string $era, array $parents = array() ): array {
	$out = array();
	foreach ( cns_tree() as $key => $x ) {
		$term = in_array( $era, $x[3]['era'] ?? array(), true ) ? cns_category_by_key( $key ) : null;
		if ( $term && ! empty( cns_category_counts()[ $term->term_id ] ) && ( ! $parents || in_array( $term->parent, $parents, true ) ) ) {
			$out[] = $term;
		}
	}
	return $out;
}

/** دوره‌های یک زیردسته، برای پیوند به صفحه‌ی همان دوره‌ها. @return string[] */
function cns_category_eras( WP_Term $term ): array {
	return cns_tree()[ cns_category_key( $term ) ][3]['era'] ?? array();
}

add_action( 'admin_post_cns_tree', function () {
	check_admin_referer( 'cns_tree' );
	$key = sanitize_key( $_POST['key'] ?? '' );
	if ( ! current_user_can( 'manage_product_terms' ) || ! current_user_can( 'edit_others_products' ) || ! isset( cns_tree()[ $key ] ) ) {
		wp_die( 'دسترسی ندارید.', '', array( 'response' => 403 ) );
	}
	$say = cns_tree_make( $key ) ? array( 'success', '«' . cns_tree()[ $key ][0] . '» آماده است.' ) : array( 'error', 'کاری انجام نشد؛ وضعیت این دسته عوض شده است.' );
	set_transient( 'cns_seo_say_' . get_current_user_id(), $say, 60 );
	wp_safe_redirect( cns_seo_url( 'tree' ) );
	exit;
} );

function cns_tree_tab(): void {
	$form = fn( $key, $label ) => sprintf( '<form method="post" action="%s"><input type="hidden" name="action" value="cns_tree"><input type="hidden" name="key" value="%s">%s<button class="button">%s</button></form>', esc_url( admin_url( 'admin-post.php' ) ), esc_attr( $key ), wp_nonce_field( 'cns_tree', '_wpnonce', false, false ), esc_html( $label ) );
	// phpcs:disable WordPress.Security.EscapeOutput -- تکه‌ها همان‌جا امن شده‌اند.
	echo '<h2>معماری دسته‌ها</h2><p>پیشنهاد برای رشد تا ۳۰۰۰ کالا. تعدادها از مشخصات ثبت‌شده‌ی خود کالاها آمده است. با «ساختن»، زیردسته ساخته و همان کالاها به آن اضافه می‌شوند؛ دسته‌ی قبلی و نشانی کالاها عوض نمی‌شود. زیردسته‌ی تازه در پنجره‌ی فیلتر ویترین و بالای صفحه‌ی دسته‌ی مادر می‌آید، نه در منوی بالا. کالای تازه با ثبت دوره‌اش خودش به زیردسته‌ی همان دوره می‌رود.</p><table class="widefat striped"><thead><tr><th>دسته</th><th>کالای متناظر</th><th>وضعیت</th><th></th></tr></thead><tbody>';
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
