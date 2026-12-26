<?php
/**
 * نمایه‌ی ویترین: برای هر کالا یک ردیف کوچک (قیمت، آرشیوی بودن، متن جست‌وجو) و مشخصه‌هایش، تا جست‌وجو، فیلتر و
 * مرتب‌سازی در پایگاه داده انجام شود و هیچ صفحه‌ای همه‌ی کالاها را نخواند.
 *
 * - با ذخیره‌ی یک کالا یا ثبت سفارش، فقط ردیف همان کالا تازه می‌شود.
 * - نمایه فقط می‌گوید «کدام کالاها و به چه ترتیبی». قیمت، موجودی و دکمه‌ی خرید همیشه از خود کالا خوانده می‌شود.
 */

defined( 'ABSPATH' ) || exit;

const CNS_INDEX_VERSION = 2; // با عوض شدن ساختار ردیف‌ها بالا می‌رود و همه‌ی ردیف‌ها کم‌کم تازه می‌شوند.

function cns_index_table( string $name ): string {
	return $GLOBALS['wpdb']->prefix . 'cns_' . $name;
}

function cns_index_install(): void {
	global $wpdb;
	$collate = $wpdb->get_charset_collate();
	$items   = cns_index_table( 'items' );
	$facets  = cns_index_table( 'facets' );
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( "CREATE TABLE $items (
		product_id bigint(20) unsigned NOT NULL,
		price decimal(19,4) DEFAULT NULL,
		archive tinyint(1) NOT NULL DEFAULT 0,
		photo tinyint(1) NOT NULL DEFAULT 0,
		story tinyint(1) NOT NULL DEFAULT 0,
		version int(10) unsigned NOT NULL DEFAULT 0,
		search text CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
		PRIMARY KEY  (product_id),
		KEY shelf (archive,product_id),
		KEY price (archive,price),
		KEY story (story,product_id),
		KEY version (version)
	) $collate;
	CREATE TABLE $facets (
		product_id bigint(20) unsigned NOT NULL,
		spec varchar(40) NOT NULL,
		value varchar(150) NOT NULL,
		PRIMARY KEY  (product_id,spec,value),
		KEY spec (spec,value,product_id)
	) $collate;" );
	cns_index_restart();
}

/** همه‌ی ردیف‌ها کم‌کم از نو نوشته شوند؛ تا آن وقت ردیف‌های قبلی کار می‌کنند. */
function cns_index_restart(): void {
	$GLOBALS['wpdb']->query( 'UPDATE ' . cns_index_table( 'items' ) . ' SET version = 0' ); // phpcs:ignore WordPress.DB
	update_option( 'cns_index_behind', 1 );
	cns_index_moved();
	cns_index_background();
}
// شاید وقتی افزونه خاموش بوده کالایی عوض شده باشد.
register_activation_hook( CNS_FILE, function () {
	if ( get_option( 'cns_setup' ) ) {
		cns_index_restart();
	}
} );

// بعد از به‌روزرسانی افزونه، اگر متن جست‌وجو طور دیگری ساخته می‌شود، ردیف‌ها کم‌کم از نو نوشته شوند.
add_action( 'init', function () {
	if ( get_option( 'cns_setup' ) && CNS_INDEX_VERSION !== (int) get_option( 'cns_index_version', 1 ) ) {
		update_option( 'cns_index_version', CNS_INDEX_VERSION );
		cns_index_restart();
	}
}, 31 );
// نسخه‌ی قبلی این گزینه را نمی‌شناسد. اگر کسی به آن برگشته و دوباره این نسخه را نصب کرده باشد، ردیف‌های آن دوره این‌جا پیدا می‌شوند.
add_action( 'admin_init', function () {
	global $wpdb;
	if ( ! wp_doing_ajax() && get_option( 'cns_setup' ) && ! get_option( 'cns_index_behind' ) && $wpdb->get_var( $wpdb->prepare( 'SELECT 1 FROM ' . cns_index_table( 'items' ) . ' WHERE version NOT IN (0, %d) LIMIT 1', CNS_INDEX_VERSION ) ) ) { // phpcs:ignore WordPress.DB
		cns_index_restart();
	}
} );

/* ---- متن جست‌وجو ---- */

/** یک‌دست کردن نوشته: رقم لاتین، حرف کوچک، ی و ک فارسی، بدون فاصله و جداکننده. */
function cns_search_text( $text ): string {
	$text = cns_en_digits( mb_strtolower( (string) $text ) );
	return strtr( preg_replace( '/[٬,\x{200C}\x{200F}\x{200E}\s]/u', '', $text ) ?? '', array( 'ي' => 'ی', 'ى' => 'ی', 'ك' => 'ک' ) );
}

/**
 * متن جست‌وجوی ویترین: علاوه بر بالا، شکل‌های دیگر یک حرف (آ/أ/إ، ة/ۀ/هٔ/ه‌ی، ؤ، ئ)، اِعراب، کشیده و خط میان سری و
 * شماره هم یکی می‌شوند. پس «۱۱/۰۰۰۰۰۴»، «11/000004» و «11000004» یک سریال‌اند. صفرهای اول همیشه می‌مانند.
 */
function cns_fold( $text ): string {
	$text = preg_replace( '/ه[\x{200C}\s]+[یي](?!\p{L})/u', 'ه', (string) $text ) ?? ''; // نقره‌ی نوروز ← نقره نوروز
	$text = preg_replace( '/[\x{064B}-\x{065F}\x{0670}\x{0640}\x{2010}-\x{2013}\/\\\\_\-.٫]/u', '', cns_search_text( $text ) ) ?? '';
	return strtr( $text, array( 'آ' => 'ا', 'أ' => 'ا', 'إ' => 'ا', 'ٱ' => 'ا', 'ة' => 'ه', 'ۀ' => 'ه', 'ە' => 'ه', 'ؤ' => 'و', 'ئ' => 'ی', 'ێ' => 'ی', 'ې' => 'ی', 'ء' => '' ) );
}

/** آیا کالا از ویترین بیرون است؟ (فروخته‌شده یا پنهان؛ صفحه و قصه‌اش می‌ماند.) */
function cns_is_archived( WC_Product $product ): bool {
	return CNS_SOLD === cns_status( $product ) || 'hidden' === $product->get_catalog_visibility();
}

/* ---- تازه نگه داشتن نمایه ---- */

/** کالا را در نوبت تازه شدن می‌گذارد؛ با صفر، فقط نوبت را برمی‌گرداند. */
function cns_index_queue( $id = 0 ): array {
	static $queue = array();
	if ( -1 === $id ) {
		$out   = array_keys( $queue );
		$queue = array();
		return $out;
	}
	if ( (int) $id > 0 ) {
		$queue[ (int) $id ] = true;
	}
	return array_keys( $queue );
}

/** ردیف‌های در نوبت را می‌نویسد: پیش از هر جست‌وجو و در پایان درخواست. */
function cns_index_flush(): void {
	cns_tree_sync( cns_index_queue() ); // پیش از خالی شدن نوبت، تا دسته‌ی تازه هم در همین بار نوشته شود.
	foreach ( array_chunk( cns_index_queue( -1 ), 100 ) as $ids ) {
		cns_index_write( $ids );
	}
}
add_action( 'shutdown', 'cns_index_flush', 5 );

function cns_index_write( array $ids ): void {
	global $wpdb;
	$items  = cns_index_table( 'items' );
	$facets = cns_index_table( 'facets' );
	_prime_post_caches( $ids, true, true );
	$list   = implode( ',', array_map( 'intval', $ids ) );
	$before = $wpdb->get_results( "SELECT product_id, archive FROM $items WHERE product_id IN ($list)", OBJECT_K ); // phpcs:ignore WordPress.DB
	$moved  = false; // آیا چیزی به ویترین آمد یا از آن رفت؟ (شمارش منو عوض می‌شود.)
	foreach ( $ids as $id ) {
		// دو درخواست هم‌زمان ردیف یک کالا را با اطلاعات کهنه ننویسند.
		$lock = $wpdb->prefix . 'cns_index_' . $id;
		$wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 3)', $lock ) );
		// شاید از لحظه‌ی خوانده شدن این دسته تا حالا همین کالا فروخته یا ویرایش شده باشد؛ پشت قفل دوباره خوانده می‌شود.
		wp_cache_delete( $id, 'posts' );
		wp_cache_delete( $id, 'post_meta' );
		wp_cache_delete( $id, 'product_visibility_relationships' );
		$product = 'publish' === get_post_field( 'post_status', $id ) && 'product' === get_post_type( $id ) ? wc_get_product( $id ) : null;
		if ( $product ) {
			$price   = (float) $product->get_price();
			$archive = cns_is_archived( $product );
			$specs   = cns_product_specs( $product );
			$search  = array( $product->get_name(), $product->get_sku() ? $product->get_sku() : 'cn-' . $id, $product->get_meta( '_cn_type' ), wp_strip_all_tags( $product->get_short_description() ) );
			foreach ( wc_get_product_terms( $id, 'product_cat', array( 'fields' => 'names' ) ) as $name ) {
				$search[] = $name;
			}
			$wpdb->replace( $items, array(
				'product_id' => $id,
				'price'      => $price > 0 ? $price : null,
				'archive'    => (int) $archive,
				'photo'      => (int) (bool) $product->get_image_id(),
				'story'      => (int) ( '' !== trim( (string) $product->get_meta( '_cn_story_title' ) ) ),
				'version'    => CNS_INDEX_VERSION,
				'search'     => mb_substr( implode( '|', array_map( 'cns_fold', array_merge( $search, array_values( $specs ) ) ) ), 0, 15000 ),
			) );
			$wpdb->delete( $facets, array( 'product_id' => $id ) );
			foreach ( $specs as $key => $value ) {
				// «برنج، چوب» با هر دو گزینه‌ی فیلتر پیدا می‌شود.
				foreach ( preg_split( '/\s*[،|]\s*/u', $value, -1, PREG_SPLIT_NO_EMPTY ) as $part ) {
					$part = trim( preg_replace( '/\s+/u', ' ', strtr( $part, array( 'ي' => 'ی', 'ك' => 'ک' ) ) ) );
					if ( '' !== $part && mb_strlen( $part ) <= 150 ) {
						$wpdb->replace( $facets, array( 'product_id' => $id, 'spec' => $key, 'value' => $part ) );
					}
				}
			}
			$moved = $moved || ! isset( $before[ $id ] ) || (int) $before[ $id ]->archive !== (int) $archive;
		} elseif ( isset( $before[ $id ] ) ) {
			$wpdb->delete( $items, array( 'product_id' => $id ) );
			$wpdb->delete( $facets, array( 'product_id' => $id ) );
			$moved = true;
		}
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
	}
	$moved && cns_index_moved();
}

/** شمارش دسته‌ها از نو حساب شود. */
function cns_index_moved(): void {
	update_option( 'cns_index_rev', uniqid( '', true ) );
}

// هر راهی که کالا عوض شود: فرم، ویرایش گروهی، درون‌ریزی، سفارش، لغو سفارش، REST و نوشتن مستقیم در مشخصات.
foreach ( array( 'woocommerce_new_product', 'woocommerce_update_product', 'save_post_product', 'trashed_post', 'untrashed_post', 'deleted_post' ) as $cns_hook ) {
	add_action( $cns_hook, fn( $id ) => cns_index_of_post( $id ) );
}
foreach ( array( 'woocommerce_product_set_stock', 'woocommerce_variation_set_stock' ) as $cns_hook ) {
	add_action( $cns_hook, fn( $product ) => cns_index_queue( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id() ) );
}
add_action( 'woocommerce_product_set_stock_status', fn( $id ) => cns_index_queue( $id ) );
foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $cns_hook ) {
	add_action( $cns_hook, function ( $meta, $id, $key ) {
		if ( in_array( $key, array( '_price', '_sku', '_stock_status', '_thumbnail_id', '_product_attributes' ), true ) || 0 === strpos( (string) $key, '_cn_' ) ) {
			cns_index_of_post( $id );
		}
	}, 10, 3 );
}
add_action( 'set_object_terms', function ( $id, $terms, $new, $taxonomy, $append, $old ) {
	if ( in_array( $taxonomy, array( 'product_cat', 'product_visibility' ), true ) ) {
		cns_index_of_post( $id );
		if ( 'product_cat' === $taxonomy && array_diff( $old, $new ) + array_diff( $new, $old ) ) {
			cns_index_moved();
		}
	}
}, 10, 6 );

function cns_index_of_post( $id ): void {
	if ( 'product' === get_post_type( $id ) || in_array( current_action(), array( 'deleted_post', 'woocommerce_update_product', 'woocommerce_new_product' ), true ) ) {
		cns_index_queue( $id );
	}
}

/** نام یا مشخصات یک دسته عوض شد: فقط کالاهای همان دسته و زیردسته‌هایش از نو نوشته می‌شوند. */
function cns_index_category_changed( $term_id ): void {
	global $wpdb;
	$in = cns_term_taxonomy_ids( (int) $term_id );
	if ( $in ) {
		$wpdb->query( 'UPDATE ' . cns_index_table( 'items' ) . " SET version = 0 WHERE product_id IN (SELECT object_id FROM $wpdb->term_relationships WHERE term_taxonomy_id IN (" . implode( ',', $in ) . '))' ); // phpcs:ignore WordPress.DB
		update_option( 'cns_index_behind', 1 );
		cns_index_background();
	}
	cns_index_moved();
}
add_action( 'edited_product_cat', 'cns_index_category_changed', 50 );
add_action( 'delete_product_cat', 'cns_index_moved', 50, 0 );
add_action( 'created_product_cat', 'cns_index_moved', 50, 0 );

/* ---- ساختن نمایه بیرون از بازدید مشتری ---- */

/**
 * نمایه را در پس‌زمینه می‌سازد: سایت یک درخواست به خودش می‌فرستد و منتظر پاسخ نمی‌ماند. هر درخواست چند ثانیه کار می‌کند و
 * بعدی را راه می‌اندازد. اگر هاست این درخواست را ببندد، زمان‌بند وردپرس و صفحه‌های پیشخوان (cns_index_notice) همان کار را می‌کنند.
 */
function cns_index_background(): void {
	static $queued = false;
	if ( ! $queued ) {
		$queued = true;
		add_action( 'shutdown', fn() => cns_index_kick(), 20 ); // بعد از نوشته شدن همه‌ی تغییرهای همین درخواست.
	}
}

function cns_index_kick( bool $always = false ): void {
	if ( ! $always && ! get_option( 'cns_index_behind' ) ) {
		return;
	}
	// پاسخ اول به بیننده می‌رسد، بعد درخواست پس‌زمینه فرستاده می‌شود.
	foreach ( array( 'fastcgi_finish_request', 'litespeed_finish_request' ) as $finish ) {
		function_exists( $finish ) && $finish();
	}
	wp_next_scheduled( 'cns_index_continue' ) || wp_schedule_single_event( time() + 30, 'cns_index_continue' );
	$key = get_option( 'cns_index_key' );
	if ( ! $key ) {
		$key = wp_generate_password( 32, false );
		update_option( 'cns_index_key', $key, false );
	}
	wp_remote_post( admin_url( 'admin-ajax.php' ), array(
		'timeout'   => 1,
		'blocking'  => false,
		'sslverify' => false, // درخواست سایت به خودش است و داده‌ای جز همین کلید ندارد.
		'body'      => array( 'action' => 'cns_index_run', 'key' => $key ),
	) );
}

function cns_index_run(): void {
	$admin = check_ajax_referer( 'cns_index_run', 'nonce', false ) && current_user_can( 'edit_products' );
	if ( ! $admin && ! hash_equals( (string) get_option( 'cns_index_key', '' ), (string) wp_unslash( $_POST['key'] ?? '' ) ) || ! $admin && empty( $_POST['key'] ) ) { // phpcs:ignore WordPress.Security
		wp_die( '', 403 );
	}
	ignore_user_abort( true );
	nocache_headers();
	$done = cns_index_catch_up( $admin ? 3 : 8, $admin ? 0 : 4 );
	$left = $done ? 0 : cns_index_left();
	$admin || false !== $done || cns_index_background(); // اگر درخواست دیگری مشغول همین کار است، این یکی کنار می‌رود.
	wp_send_json_success( array( 'left' => $left ) );
}
add_action( 'wp_ajax_cns_index_run', 'cns_index_run' );
add_action( 'wp_ajax_nopriv_cns_index_run', 'cns_index_run' );

// با به‌روزرسانی همین افزونه، کد تازه همان لحظه یک بار اجرا می‌شود؛ پیش از آنکه مشتری یا مدیر صفحه‌ای باز کند.
add_action( 'upgrader_process_complete', function ( $upgrader, $what ) {
	if ( 'plugin' === ( $what['type'] ?? '' ) ) {
		add_action( 'shutdown', fn() => cns_index_kick( true ), 20 );
	}
}, 10, 2 );

/** چند کالا هنوز در نمایه نیست یا ردیفش مال نسخه‌ی قبل است؟ */
function cns_index_left( bool $missing = false ): int {
	global $wpdb;
	$items = cns_index_table( 'items' );
	// phpcs:ignore WordPress.DB
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->posts p LEFT JOIN $items i ON i.product_id = p.ID WHERE p.post_type = 'product' AND p.post_status = 'publish' AND (i.product_id IS NULL" . ( $missing ? ')' : $wpdb->prepare( ' OR i.version <> %d)', CNS_INDEX_VERSION ) ) );
}

/**
 * مشتری وسط ساخته شدن نمایه رسیده است. ردیف نسخه‌ی قبل هنوز درست کار می‌کند، پس منتظر نمی‌ماند.
 * فقط اگر نمایه هنوز خالی است (نصب اول)، چند کالای اول همان لحظه نوشته می‌شوند تا ویترین خالی دیده نشود.
 */
function cns_index_visit(): void {
	static $done = false;
	if ( $done || ! get_option( 'cns_index_behind' ) || wp_doing_cron() || doing_action( 'wp_ajax_nopriv_cns_index_run' ) ) {
		return;
	}
	$done = true;
	$idle = (int) get_option( 'cns_index_beat' ) < time() - MINUTE_IN_SECONDS;
	if ( ! $GLOBALS['wpdb']->get_var( 'SELECT 1 FROM ' . cns_index_table( 'items' ) . ' LIMIT 1' ) ) { // phpcs:ignore WordPress.DB
		cns_index_catch_up( 0 );
	}
	// اگر کار پس‌زمینه یک دقیقه است که تکان نخورده، دوباره راه انداخته می‌شود؛ حداکثر یک بار در دقیقه.
	if ( $idle ) {
		update_option( 'cns_index_beat', time() );
		cns_index_background();
	}
}

/** تا نمایه کامل نشده، هر صفحه‌ی باز پیشخوان هم آن را جلو می‌برد؛ حتی اگر هاست کار پس‌زمینه را بسته باشد. */
add_action( 'admin_notices', 'cns_index_notice' );
function cns_index_notice(): void {
	if ( ! get_option( 'cns_index_behind' ) || ! current_user_can( 'edit_products' ) ) {
		return;
	}
	$left = cns_index_left();
	if ( ! $left ) {
		cns_index_catch_up( 1 );
		return;
	}
	printf(
		'<div class="notice notice-info" id="cns-index"><p>فهرست جست‌وجو و فیلتر کالاها در پس‌زمینه ساخته می‌شود. <strong>%s کالا مانده است.</strong> سایت در همین مدت کار می‌کند؛ تا پایان کار این صفحه را نبندید.</p></div><script>(async()=>{const box=document.querySelector("#cns-index strong"),body=new URLSearchParams({action:"cns_index_run",nonce:"%s"});for(let i=0;i<2000;i++){try{const r=await (await fetch(ajaxurl,{method:"POST",body})).json();if(!r.data.left){box.parentNode.textContent="فهرست جست‌وجو و فیلتر کالاها کامل شد.";return}box.textContent=r.data.left.toLocaleString("fa")+" کالا مانده است."}catch(e){}await new Promise(r=>setTimeout(r,1500))}})()</script>',
		esc_html( cns_fa_digits( $left ) ),
		esc_js( wp_create_nonce( 'cns_index_run' ) )
	);
}

/**
 * کالاهای جامانده را تا سقف زمان داده‌شده می‌نویسد؛ دست‌کم یک دسته‌ی ۵۰تایی. فقط از کار پس‌زمینه، زمان‌بند و پیشخوان صدا زده
 * می‌شود. true یعنی چیزی جا نمانده، false یعنی هنوز مانده و null یعنی درخواست دیگری مشغول همین کار است.
 */
function cns_index_catch_up( float $seconds, int $wait = 0 ): ?bool {
	global $wpdb;
	if ( ! get_option( 'cns_index_behind' ) ) {
		return true;
	}
	$lock = $wpdb->prefix . 'cns_index_all';
	if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, %d)', $lock, $wait ) ) ) {
		return null;
	}
	$items = cns_index_table( 'items' );
	$end   = microtime( true ) + $seconds;
	do {
		// phpcs:ignore WordPress.DB
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT p.ID FROM $wpdb->posts p LEFT JOIN $items i ON i.product_id = p.ID WHERE p.post_type = 'product' AND p.post_status = 'publish' AND (i.product_id IS NULL OR i.version <> %d) ORDER BY i.product_id IS NOT NULL, p.ID DESC LIMIT 50", CNS_INDEX_VERSION ) );
		if ( $ids ) {
			cns_index_write( array_map( 'intval', $ids ) );
			cns_forget_products( $ids );
			update_option( 'cns_index_beat', time() );
		}
	} while ( $ids && microtime( true ) < $end );
	if ( ! $ids ) {
		// ردیف کالاهایی که دیگر منتشر نیستند.
		$gone = $wpdb->get_col( "SELECT i.product_id FROM $items i LEFT JOIN $wpdb->posts p ON p.ID = i.product_id AND p.post_status = 'publish' WHERE p.ID IS NULL" ); // phpcs:ignore WordPress.DB
		$gone && cns_index_write( array_map( 'intval', $gone ) );
		update_option( 'cns_index_behind', 0 );
	} elseif ( ! wp_next_scheduled( 'cns_index_continue' ) ) {
		wp_schedule_single_event( time() + 30, 'cns_index_continue' );
	}
	$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
	return ! $ids;
}
add_action( 'cns_index_continue', fn() => cns_index_catch_up( 20 ) );

/** حافظه‌ی همین درخواست را از کالاهای خوانده‌شده خالی می‌کند تا کار روی هزاران کالا حافظه‌ی زیاد نخواهد. */
function cns_forget_products( array $ids ): void {
	foreach ( $ids as $id ) {
		wp_cache_delete( $id, 'posts' );
		wp_cache_delete( $id, 'post_meta' );
	}
	wp_cache_supports( 'flush_runtime' ) && wp_cache_flush_runtime();
}

/** بررسی روزانه: کالایی که قیمت یا موجودی‌اش از راه نامعمول (مثلاً مستقیم در پایگاه داده) عوض شده، پیدا و درست شود. */
function cns_index_check(): int {
	global $wpdb;
	$items  = cns_index_table( 'items' );
	$lookup = $wpdb->prefix . 'wc_product_meta_lookup';
	// phpcs:ignore WordPress.DB
	$ids = $wpdb->get_col( "SELECT p.ID FROM $wpdb->posts p LEFT JOIN $items i ON i.product_id = p.ID LEFT JOIN $wpdb->postmeta m ON m.post_id = p.ID AND m.meta_key = '_price' LEFT JOIN $wpdb->postmeta s ON s.post_id = p.ID AND s.meta_key = '" . CNS_STATUS . "' WHERE p.post_type = 'product' AND p.post_status = 'publish' AND (i.product_id IS NULL OR COALESCE(i.price, 0) <> COALESCE(CAST(NULLIF(m.meta_value, '') AS DECIMAL(19,4)), 0) OR (s.meta_value = '" . CNS_SOLD . "') > i.archive OR (i.archive = 1 AND s.meta_value <> '" . CNS_SOLD . "')) UNION SELECT i.product_id FROM $items i LEFT JOIN $wpdb->posts p ON p.ID = i.product_id AND p.post_status = 'publish' WHERE p.ID IS NULL" );
	foreach ( array_chunk( array_map( 'intval', $ids ), 100 ) as $some ) {
		cns_index_write( $some );
		cns_forget_products( $some );
	}
	cns_index_catch_up( 20 );
	return count( $ids );
}
add_action( 'cns_index_daily', 'cns_index_check' );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'cns_index_daily' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'cns_index_daily' );
	}
}, 20 );

/* ---- پیدا کردن کالا ---- */

/** شناسه‌ی رابطه‌ی یک دسته و همه‌ی زیردسته‌هایش، برای جست‌وجو در پایگاه داده. */
function cns_term_taxonomy_ids( int $term_id ): array {
	$out = array();
	foreach ( array_merge( array( $term_id ), (array) get_term_children( $term_id, 'product_cat' ) ) as $id ) {
		$term = get_term( $id, 'product_cat' );
		if ( $term instanceof WP_Term ) {
			$out[] = (int) $term->term_taxonomy_id;
		}
	}
	return $out;
}

/** شرط‌های مشترک جست‌وجو و گزینه‌های فیلتر. */
function cns_find_where( array $a ): string {
	global $wpdb;
	$where = array( "p.post_status = 'publish'" );
	if ( null !== $a['archive'] ) {
		$where[] = 'i.archive = ' . (int) $a['archive'];
	}
	foreach ( array( 'photo', 'story' ) as $flag ) {
		if ( $a[ $flag ] ) {
			$where[] = "i.$flag = 1";
		}
	}
	if ( $a['priced'] ) {
		$where[] = 'i.price IS NOT NULL';
	}
	if ( ! empty( $a['sold'] ) ) { // بایگانی شامل کالای پنهان هم هست؛ این یکی فقط واقعاً فروخته‌شده‌هاست.
		$where[] = $wpdb->prepare( "EXISTS (SELECT 1 FROM $wpdb->postmeta m WHERE m.post_id = i.product_id AND m.meta_key = %s AND m.meta_value = %s)", CNS_STATUS, CNS_SOLD );
	}
	if ( $a['term'] || $a['tt'] ) {
		$in      = $a['tt'] ? array_map( 'intval', $a['tt'] ) : cns_term_taxonomy_ids( (int) $a['term'] );
		$where[] = $in ? "i.product_id IN (SELECT object_id FROM $wpdb->term_relationships WHERE term_taxonomy_id IN (" . implode( ',', $in ) . '))' : '1=0';
	}
	foreach ( cns_search_words( $a['search'] ) as $word ) {
		$where[] = $wpdb->prepare( 'i.search LIKE %s', '%' . $wpdb->esc_like( $word ) . '%' );
	}
	if ( null !== $a['min'] ) {
		$where[] = $wpdb->prepare( 'i.price >= %f', $a['min'] );
	}
	if ( null !== $a['max'] ) {
		$where[] = $wpdb->prepare( 'i.price <= %f', $a['max'] );
	}
	foreach ( $a['specs'] as $key => $value ) {
		$where[] = $wpdb->prepare( 'EXISTS (SELECT 1 FROM ' . cns_index_table( 'facets' ) . ' f WHERE f.product_id = i.product_id AND f.spec = %s AND f.value = %s)', $key, $value ); // phpcs:ignore WordPress.DB
	}
	return implode( ' AND ', $where );
}

function cns_search_words( string $query ): array {
	$query = preg_replace( '/ه\s+ی(?!\p{L})/u', 'ه', mb_substr( $query, 0, 100 ) );
	$words = preg_split( '/\s+/u', trim( (string) $query ), 8, PREG_SPLIT_NO_EMPTY );
	$words = array_values( array_unique( array_filter( array_map( 'cns_fold', $words ? $words : array() ), 'strlen' ) ) );
	// «سریال ۹۵۵۵۵۵»، «سال ۱۳۰۸» یا «سکه دوره قاجار»: این کلمه‌ها نوع مشخصه را می‌گویند، نه خود آن را.
	$rest = array_values( array_diff( $words, array( 'سریال', 'شماره', 'سال', 'دوره', 'عصر', 'زمان', 'خرید', 'قیمت' ) ) );
	return $rest ? $rest : $words;
}

/**
 * کالاهای یک صفحه از نتیجه.
 *
 * @param array $args term (دسته با زیردسته‌ها), tt (رابطه‌های برچسب یا برند), search, specs [کلید => مقدار], min, max, archive (0، 1 یا null برای هر دو), photo, story, priced,
 *                    sort (featured، new، low، high)، per_page، page،
 *                    span (چند صفحه پشت سر هم یک‌جا).
 * @return array{ids:int[],total:int,pages:int}
 */
function cns_find( array $args ): array {
	global $wpdb;
	$a = $args + array( 'term' => 0, 'tt' => array(), 'search' => '', 'specs' => array(), 'min' => null, 'max' => null, 'archive' => 0, 'photo' => false, 'story' => false, 'priced' => false, 'sort' => 'featured', 'per_page' => 24, 'page' => 1, 'span' => 1, 'count' => true );
	cns_index_flush();
	cns_index_visit();

	$orders = array(
		'featured' => 'p.menu_order, i.product_id',
		'new'      => 'i.product_id DESC',
		'low'      => 'i.price IS NULL, i.price, i.product_id',
		'high'     => 'i.price IS NULL, i.price DESC, i.product_id',
	);
	$order = $orders[ $a['sort'] ] ?? $orders['featured'];
	$whole = implode( '', cns_search_words( (string) $a['search'] ) );
	if ( '' !== $whole && 'featured' === $a['sort'] ) {
		// اول کالایی که نام یا یکی از مشخصاتش با همین عبارت شروع می‌شود («رضاشاه» پیش از «محمدرضاشاه»)، بعد آن که عبارت را دارد.
		$like  = $wpdb->esc_like( $whole );
		$order = $wpdb->prepare( "CONCAT('|', i.search) LIKE %s DESC, i.search LIKE %s DESC, ", '%|' . $like . '%', '%' . $like . '%' ) . $order;
	}
	$from  = cns_index_table( 'items' ) . " i JOIN $wpdb->posts p ON p.ID = i.product_id WHERE " . cns_find_where( $a );
	$per   = max( 1, (int) $a['per_page'] );
	$start = ( max( 1, (int) $a['page'] ) - 1 ) * $per;
	$take  = $per * max( 1, (int) $a['span'] );
	// phpcs:disable WordPress.DB -- همه‌ی مقدارها در cns_find_where امن شده‌اند.
	$ids   = array_map( 'intval', $wpdb->get_col( "SELECT i.product_id FROM $from ORDER BY $order LIMIT $start, $take" ) );
	$total = ! $a['count'] ? count( $ids ) : ( count( $ids ) < $take && ( $ids || ! $start ) ? $start + count( $ids ) : (int) $wpdb->get_var( "SELECT COUNT(*) FROM $from" ) );
	// phpcs:enable
	return array( 'ids' => $ids, 'total' => $total, 'pages' => (int) ceil( $total / $per ) );
}

/**
 * گزینه‌های فیلتر: برای هر مشخصه، مقدارهایی که واقعاً در کالاهای موجود همین دسته هستند، به ترتیب افزوده شدن کالا.
 *
 * @return array<string,string[]>
 */
function cns_find_options( array $keys, array $args ): array {
	global $wpdb;
	if ( ! $keys ) {
		return array();
	}
	$a     = $args + array( 'term' => 0, 'tt' => array(), 'search' => '', 'specs' => array(), 'min' => null, 'max' => null, 'archive' => 0, 'photo' => false, 'story' => false, 'priced' => false );
	$in    = implode( ',', array_map( fn( $key ) => $wpdb->prepare( '%s', $key ), $keys ) );
	$found = $wpdb->get_results( 'SELECT o.spec, o.value, MIN(o.product_id) first FROM ' . cns_index_table( 'facets' ) . ' o JOIN ' . cns_index_table( 'items' ) . " i ON i.product_id = o.product_id JOIN $wpdb->posts p ON p.ID = i.product_id WHERE o.spec IN ($in) AND " . cns_find_where( $a ) . ' GROUP BY o.spec, o.value ORDER BY first' ); // phpcs:ignore WordPress.DB
	$out   = array_fill_keys( $keys, array() );
	foreach ( $found as $row ) {
		if ( count( $out[ $row->spec ] ) < 200 ) {
			$out[ $row->spec ][] = $row->value;
		}
	}
	return $out;
}

/** تعداد کالای موجود در هر دسته، با زیردسته‌ها: [شناسه‌ی دسته => تعداد]؛ کلید صفر یعنی همه‌ی ویترین. */
function cns_category_counts(): array {
	global $wpdb;
	static $now = null;
	cns_index_flush();
	cns_index_visit();
	$rev = (string) get_option( 'cns_index_rev', '' );
	if ( $now && $now['rev'] === $rev ) {
		return $now['counts'];
	}
	$now = get_option( 'cns_index_counts' );
	if ( is_array( $now ) && $now['rev'] === $rev ) {
		return $now['counts'];
	}
	$sets = array();
	$rows = $wpdb->get_results( 'SELECT i.product_id id, tt.term_id term FROM ' . cns_index_table( 'items' ) . " i JOIN $wpdb->posts p ON p.ID = i.product_id AND p.post_status = 'publish' LEFT JOIN ($wpdb->term_relationships r JOIN $wpdb->term_taxonomy tt ON tt.term_taxonomy_id = r.term_taxonomy_id AND tt.taxonomy = 'product_cat') ON r.object_id = i.product_id WHERE i.archive = 0", ARRAY_N ); // phpcs:ignore WordPress.DB
	foreach ( $rows as [ $id, $term ] ) {
		$sets[0][ $id ] = 1;
		foreach ( $term ? array_merge( array( (int) $term ), get_ancestors( (int) $term, 'product_cat', 'taxonomy' ) ) : array() as $t ) {
			$sets[ $t ][ $id ] = 1;
		}
	}
	$now = array( 'rev' => $rev, 'counts' => array_map( 'count', $sets ) );
	update_option( 'cns_index_counts', $now );
	return $now['counts'];
}

/* ---- کالاهای مشابه ---- */

/**
 * کالاهای موجودی که به این یکی می‌خورند: هم‌گروه، با مشخصات واقعی مشترک (پادشاه، دوره، سال، جنس…)، همان دسته و قیمت نزدیک.
 * هر مشخصه‌ی یکسان امتیازی دارد. کالایی که هیچ نشانه‌ی کلکسیونی مشترکی ندارد، فقط وقتی می‌آید که قیمتش نزدیک باشد، یا
 * در همان دسته جنسش یکی باشد. از شبیه‌ترین‌ها، آنچه همین حالا خریدنی است جلوتر می‌نشیند. چیزی حدس زده نمی‌شود.
 *
 * انتخاب در پایگاه داده است و از هزاران کالا فقط چند ردیف خوانده می‌شود.
 *
 * @return int[] شناسه‌ی کالاها
 */
function cns_similar( WC_Product $product, int $count = 4 ): array {
	global $wpdb;
	$weights = array( 'ruler' => 4, 'era' => 3, 'denomination' => 3, 'year' => 3, 'artist' => 4, 'creator' => 4, 'city' => 2, 'technique' => 2, 'style' => 2, 'origin' => 2, 'signature' => 2, 'mint' => 2, 'striking' => 2, 'material' => 1 );
	$terms   = cns_product_categories( $product );
	if ( ! $terms ) {
		return array();
	}
	$top    = get_ancestors( $terms[0]->term_id, 'product_cat', 'taxonomy' );
	$family = implode( ',', array_merge( array( 0 ), cns_term_taxonomy_ids( $top ? end( $top ) : $terms[0]->term_id ) ) );
	$own    = (int) $terms[0]->term_taxonomy_id;
	$facets = cns_index_table( 'facets' );
	$case   = '';
	foreach ( $weights as $spec => $weight ) {
		$case .= $wpdb->prepare( ' WHEN %s THEN %d', $spec, $weight );
	}
	$specs = implode( ',', array_map( fn( $spec ) => $wpdb->prepare( '%s', $spec ), array_keys( $weights ) ) );
	$price = (float) $product->get_price();
	$near  = $price > 0 ? $wpdb->prepare( 'CASE WHEN i.price BETWEEN %f AND %f THEN 2 WHEN i.price BETWEEN %f AND %f THEN 1 ELSE 0 END', $price / 1.6, $price * 1.6, $price / 3, $price * 3 ) : '0';
	cns_index_flush();
	// phpcs:disable WordPress.DB -- نام جدول‌ها و عددها از خود کد می‌آیند.
	$ids = array_map( 'intval', $wpdb->get_col( $wpdb->prepare(
		"SELECT c.id FROM (
			SELECT i.product_id id, i.photo, $near near, COALESCE(s.score, 0) score, COALESCE(s.real_match, 0) real_match,
				EXISTS (SELECT 1 FROM $wpdb->term_relationships r WHERE r.object_id = i.product_id AND r.term_taxonomy_id = $own) own
			FROM " . cns_index_table( 'items' ) . " i
			JOIN $wpdb->posts p ON p.ID = i.product_id AND p.post_status = 'publish'
			LEFT JOIN (
				SELECT o.product_id id, SUM(CASE o.spec $case ELSE 0 END) score, MAX(o.spec <> 'material') real_match
				FROM $facets m JOIN $facets o ON o.spec = m.spec AND o.value = m.value
				WHERE m.product_id = %d AND m.spec IN ($specs) GROUP BY o.product_id
			) s ON s.id = i.product_id
			WHERE i.archive = 0 AND i.product_id <> %d
				AND EXISTS (SELECT 1 FROM $wpdb->term_relationships r WHERE r.object_id = i.product_id AND r.term_taxonomy_id IN ($family))
		) c WHERE c.real_match = 1 OR c.near > 0 OR (c.own = 1 AND c.score > 0)
		ORDER BY c.score + 2 * c.own + c.near DESC, c.photo DESC, c.id DESC LIMIT %d",
		$product->get_id(),
		$product->get_id(),
		$count * 4
	) ) );
	// phpcs:enable
	_prime_post_caches( $ids, true, true );
	$can = array();
	foreach ( $ids as $id ) {
		$can[ $id ] = (int) cns_can_buy( wc_get_product( $id ) );
	}
	usort( $ids, fn( $a, $b ) => $can[ $b ] <=> $can[ $a ] ); // مرتب‌سازی PHP پایدار است و ترتیب شباهت می‌ماند.
	return array_slice( $ids, 0, $count );
}
