<?php
/**
 * ویترین: آنچه بازدیدکننده خواسته (دسته، جست‌وجو، فیلتر، ترتیب، صفحه) و کالاهای همان صفحه.
 * قانون‌های فروش، دسته‌ها و جست‌وجو در افزونه‌ی «هسته‌ی فروشگاه» است، نه در قالب.
 */

defined( 'ABSPATH' ) || exit;

const CLASSICNAV_PER_PAGE = 24;

/** اگر افزونه خاموش باشد، نمی‌دانیم کدام کالا استعلامی است؛ پس تا روشن شدنش هیچ کالایی فروخته نمی‌شود. */
if ( ! function_exists( 'cns_status' ) ) {
	add_filter( 'woocommerce_is_purchasable', '__return_false', 999 );
	add_action( 'admin_notices', function () {
		echo '<div class="notice notice-error"><p>افزونه‌ی «هسته‌ی فروشگاه (کلاسیک ناو)» فعال نیست. تا فعال نشود، هیچ کالایی قابل خرید نیست.</p></div>';
	} );
}

/** وضعیت کالا برای نمایش: buyable، inquiry، noprice یا sold. */
function classicnav_status( WC_Product $product ): string {
	if ( function_exists( 'cns_status' ) ) {
		return cns_status( $product );
	}
	return $product->is_in_stock() ? 'inquiry' : 'sold';
}

/** رقم‌های فارسی و عربی را لاتین می‌کند. */
function classicnav_en_digits( $text ) {
	$en   = range( 0, 9 );
	$text = str_replace( array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ), $en, (string) $text );
	return str_replace( array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' ), $en, $text );
}

/** جست‌وجوی کالا در پایگاه داده: ids، total و pages. بدون افزونه، فقط فهرست ساده. */
function classicnav_find( array $args ): array {
	if ( function_exists( 'cns_find' ) ) {
		$found = cns_find( $args + array( 'per_page' => CLASSICNAV_PER_PAGE ) );
	} elseif ( function_exists( 'wc_get_products' ) ) {
		$result = wc_get_products( array( 'status' => 'publish', 'return' => 'ids', 'paginate' => true, 'orderby' => 'ID', 'order' => 'ASC', 'limit' => $args['per_page'] ?? CLASSICNAV_PER_PAGE, 'page' => $args['page'] ?? 1 ) );
		$found  = array( 'ids' => $result->products, 'total' => $result->total, 'pages' => $result->max_num_pages );
	} else {
		$found = array( 'ids' => array(), 'total' => 0, 'pages' => 0 );
	}
	classicnav_prime( $found['ids'] );
	return $found;
}

/** نوشته‌ها، مشخصات و عکس‌های چند کالا را یک‌جا از پایگاه داده می‌آورد، نه یکی‌یکی. */
function classicnav_prime( array $ids ): void {
	if ( ! $ids ) {
		return;
	}
	_prime_post_caches( $ids, true, true );
	$images = array_filter( array_map( fn( $id ) => (int) get_post_meta( $id, '_thumbnail_id', true ), $ids ) );
	$images && _prime_post_caches( array_unique( $images ), false, true );

	// ووکامرس مشخصات هر کالا را جدا می‌خواند؛ همه را با یک پرس‌وجو در حافظه‌ی همین درخواست می‌گذاریم.
	global $wpdb;
	$meta = array_fill_keys( $ids, array() );
	foreach ( $wpdb->get_results( "SELECT post_id, meta_id, meta_key, meta_value FROM $wpdb->postmeta WHERE post_id IN (" . implode( ',', array_map( 'intval', $ids ) ) . ') ORDER BY meta_id' ) as $row ) { // phpcs:ignore WordPress.DB.PreparedSQL
		$id = (int) $row->post_id;
		unset( $row->post_id );
		$meta[ $id ][] = $row;
	}
	WC_Data::prime_raw_meta_data_cache( $meta, 'products' );
}

/* ---- آنچه بازدیدکننده خواسته است ---- */

/** @return array{term:?WP_Term,q:string,specs:array,min:?float,max:?float,sort:string,page:int,span:int} */
function classicnav_shop_state(): array {
	static $state = null;
	if ( null !== $state ) {
		return $state;
	}
	// phpcs:disable WordPress.Security.NonceVerification -- فقط خواندن ویترین.
	$text   = fn( $key ) => isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? trim( sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) ) : '';
	$number = function ( $key ) use ( $text ) {
		$value = str_replace( array( ',', '٬' ), '', classicnav_en_digits( $text( $key ) ) );
		return is_numeric( $value ) && $value >= 0 ? (float) $value : null;
	};
	$term  = get_queried_object();
	$term  = $term instanceof WP_Term ? $term : null;
	$specs = array();
	foreach ( classicnav_shop_filters( $term ) as $key => $label ) {
		$value = $text( classicnav_filter_name( $key ) );
		if ( '' !== $value && 'all' !== $value ) {
			$specs[ $key ] = $value;
		}
	}
	$sort  = $text( 'sort' );
	$state = array(
		'term'  => $term,
		'q'     => mb_substr( $text( 'q' ) ? $text( 'q' ) : trim( (string) get_query_var( 's' ) ), 0, 100 ),
		'specs' => $specs,
		'min'   => $number( 'min' ),
		'max'   => $number( 'max' ),
		'sort'  => in_array( $sort, array( 'low', 'high', 'new' ), true ) ? $sort : 'featured',
		'page'  => max( 1, (int) get_query_var( 'paged' ) ),
		'span'  => classicnav_shop_span(),
	);
	// phpcs:enable
	return $state;
}

/** [عنوان، نوشته‌ی زیر عنوان] */
function classicnav_shop_heading( ?WP_Term $term ): array {
	$text = 'هر قطعه با مشخصات و قیمت خودش.';
	if ( ! $term ) {
		return array( 'ویترین', $text );
	}
	$own = trim( wp_strip_all_tags( $term->description ) );
	return array( $term->name, $own ? $own : $text );
}

/** زیردسته‌هایی که در ردیف بالا نیستند، برای انتخاب در پنجره‌ی فیلتر: parent، terms و now. */
function classicnav_shop_subcategories( ?WP_Term $term ): ?array {
	if ( ! $term || 'product_cat' !== $term->taxonomy || ! function_exists( 'cns_subcategories' ) ) {
		return null;
	}
	$parent = $term;
	$terms  = cns_subcategories( $term->term_id );
	if ( ! $terms && $term->parent ) {
		$parent = get_term( $term->parent, 'product_cat' );
		$terms  = cns_subcategories( $parent->term_id );
		if ( ! in_array( $term->term_id, array_column( $terms, 'term_id' ), true ) ) {
			return null;
		}
	}
	return $terms ? array( 'parent' => $parent, 'terms' => $terms, 'now' => $parent === $term ? 0 : $term->term_id ) : null;
}

/**
 * پیوند صفحه‌ی دسته به زیردسته‌های خودش یا هم‌ردیف‌هایش و به صفحه‌ی دوره: پیوند معمولی، تا خریدار و موتور جست‌وجو بدون باز کردن
 * پنجره‌ی فیلتر به آن‌ها برسند. در ویترین کلی و دسته‌ای که زیردسته ندارد، چیزی اضافه نمی‌شود.
 */
function classicnav_shop_topics( ?array $subs, ?WP_Term $term ): string {
	$links = array();
	foreach ( $subs['terms'] ?? array() as $sub ) {
		$sub->term_id === $subs['now'] || $links[] = array( $sub->name, get_term_link( $sub ) );
	}
	foreach ( $term ? classicnav_shop_call( 'cns_category_eras', array(), $term ) : array() as $era ) {
		$page = cns_era_page_url( $era );
		$page && $links[] = array( 'دوره‌ی ' . $era, $page );
	}
	return classicnav_topics( $links, 'زیردسته‌ها و دوره‌ها' );
}

/** یک ردیف پیوند، به همان شکل موضوع‌های مجله. @param array<array{string,string}> $links */
function classicnav_topics( array $links, string $label ): string {
	$out = '';
	foreach ( $links as [ $name, $url ] ) {
		$out .= is_string( $url ) && $url ? '<a class="text-link" href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a>' : '';
	}
	return $out ? '<nav class="cn-topics" aria-label="' . esc_attr( $label ) . '">' . $out . '</nav>' : '';
}

/**
 * گزینه‌های هر فیلتر از کالاهای موجود همین دسته: [کلید => مقدارها]. دوره همه‌ی گزینه‌ها را دارد و بقیه با دوره‌ی
 * انتخاب‌شده کم می‌شوند. فیلتری که کمتر از دو گزینه دارد به کاری نمی‌آید و نشان داده نمی‌شود.
 */
function classicnav_filter_options( array $state, array $filters ): array {
	$args  = array_intersect_key( classicnav_shop_find_args( $state ), array( 'term' => 1, 'tt' => 1 ) );
	$keys  = array_keys( $filters );
	$found = cns_find_options( $keys, $args );
	if ( isset( $state['specs']['era'] ) ) {
		$found = array_merge( $found, cns_find_options( array_values( array_diff( $keys, array( 'era' ) ) ), $args + array( 'specs' => array( 'era' => $state['specs']['era'] ) ) ) );
	}
	$out = array();
	foreach ( $keys as $key ) {
		$values = $found[ $key ] ?? array();
		$now    = $state['specs'][ $key ] ?? '';
		if ( '' !== $now && ! in_array( $now, $values, true ) ) {
			$values[] = $now;
		}
		if ( count( $values ) > 1 || '' !== $now || in_array( $key, array( 'era', 'ruler' ), true ) ) {
			$out[ $key ] = $values;
		}
	}
	return $out;
}

/** فیلترهای این صفحه: [کلید مشخصه => نام]. هر دسته فیلترهای خودش را دارد. */
function classicnav_shop_filters( ?WP_Term $term ): array {
	return function_exists( 'cns_category_filters' ) ? cns_category_filters( $term && 'product_cat' === $term->taxonomy ? $term->term_id : 0 ) : array();
}

/** نام فیلتر در نشانی صفحه؛ دوره و پادشاه همان نام‌های قبلی را دارند تا پیوندهای قدیمی کار کنند. */
function classicnav_filter_name( string $key ): string {
	return in_array( $key, array( 'era', 'ruler' ), true ) ? $key : 'f_' . $key;
}

function classicnav_shop_find_args( array $state ): array {
	$term = $state['term'];
	return array(
		'term'   => $term && 'product_cat' === $term->taxonomy ? $term->term_id : 0,
		'tt'     => $term && 'product_cat' !== $term->taxonomy ? array( $term->term_taxonomy_id ) : array(),
		'search' => $state['q'],
		'specs'  => $state['specs'],
		'min'    => $state['min'],
		'max'    => $state['max'],
		'sort'   => $state['sort'],
		'page'   => $state['page'],
		'span'   => $state['span'],
	);
}

/** کالاهای همین صفحه‌ی ویترین. */
function classicnav_shop_results(): array {
	static $found = null;
	return $found ??= classicnav_find( classicnav_shop_find_args( classicnav_shop_state() ) );
}

/** نشانی ویترین با همین فیلترها؛ $change چیزی را عوض می‌کند. */
function classicnav_shop_link( array $change = array() ): string {
	$state = $change + classicnav_shop_state();
	$url   = $state['term'] ? get_term_link( $state['term'] ) : classicnav_shop_url();
	$args  = array( 'q' => $state['q'] );
	foreach ( $state['specs'] as $key => $value ) {
		$args[ classicnav_filter_name( $key ) ] = $value;
	}
	$args += array( 'min' => $state['min'], 'max' => $state['max'], 'sort' => 'featured' === $state['sort'] ? '' : $state['sort'] );
	return classicnav_paged_link( is_wp_error( $url ) ? classicnav_shop_url() : $url, $state['page'], array_filter( $args, fn( $v ) => null !== $v && '' !== $v ) );
}

/** /shop/ → /shop/page/2/ */
function classicnav_paged_link( string $url, int $page, array $args = array() ): string {
	if ( $page > 1 ) {
		$url = $GLOBALS['wp_rewrite']->using_permalinks() && ! str_contains( $url, '?' )
			? user_trailingslashit( trailingslashit( $url ) . $GLOBALS['wp_rewrite']->pagination_base . '/' . $page, 'paged' )
			: add_query_arg( 'paged', $page, $url );
	}
	return $args ? add_query_arg( array_map( 'rawurlencode', array_map( 'strval', $args ) ), $url ) : $url;
}

/** آیا فقط بخش میانی صفحه خواسته شده؟ (فیلتر و «نمایش بیشتر» بدون بارگذاری دوباره‌ی کل صفحه) */
function classicnav_is_part(): bool {
	return isset( $_GET['cn_part'] ); // phpcs:ignore WordPress.Security.NonceVerification
}

/** بعد از برگشت با دکمه‌ی «عقب»، همه‌ی صفحه‌هایی که بازدیدکننده باز کرده بود یک‌جا می‌آیند. */
function classicnav_shop_span(): int {
	return classicnav_is_part() ? min( 20, max( 1, absint( $_GET['cn_pages'] ?? 1 ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
}

/** قصه‌های همین صفحه؛ قصه‌ی کالای فروخته‌شده هم می‌ماند. */
function classicnav_stories(): array {
	static $found = null;
	return $found ??= classicnav_find( array( 'story' => true, 'archive' => null, 'page' => max( 1, (int) get_query_var( 'paged' ) ), 'span' => classicnav_shop_span() ) );
}

/* ---- اتصال به پرس‌وجوی اصلی وردپرس تا صفحه‌بندی، ۴۰۴ و گوگل درست کار کنند ---- */

add_filter( 'loop_shop_per_page', fn() => CLASSICNAV_PER_PAGE, 999 );
add_filter( 'posts_pre_query', function ( $posts, WP_Query $query ) {
	if ( null !== $posts || is_admin() || ! $query->is_main_query() || $query->is_feed() || ! ( $query->is_post_type_archive( 'product' ) || $query->is_tax( get_object_taxonomies( 'product' ) ) ) ) {
		return $posts;
	}
	$found                = classicnav_shop_results();
	$query->found_posts   = $found['total'];
	$query->max_num_pages = $found['pages'];
	return array_map( 'get_post', $found['ids'] );
}, 10, 2 );

add_action( 'template_redirect', function () {
	$key = classicnav_page_key();
	if ( in_array( $key, array( 'home', 'shop', 'product', 'museum' ), true ) && ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // قیمت، موجودی و سبد هر بازدیدکننده؛ افزونه‌های کش این صفحه‌ها را نگه ندارند.
	}
	if ( classicnav_is_part() ) {
		nocache_headers();
		header( 'X-Robots-Tag: noindex' );
	}
	if ( 'story' === $key && is_paged() && ! classicnav_stories()['ids'] ) {
		$GLOBALS['wp_query']->set_404();
		status_header( 404 );
		remove_action( 'template_redirect', 'redirect_canonical' ); // صفحه‌ی ناموجود به فهرست برنگردد؛ ۴۰۴ واقعی باشد.
	}
	// نشانی‌های قبلی: ‎/shop/?category=coin → صفحه‌ی خود دسته.
	$old = isset( $_GET['category'] ) && is_string( $_GET['category'] ) ? sanitize_text_field( wp_unslash( $_GET['category'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( 'shop' === $key && '' !== $old && function_exists( 'cns_category_by_key' ) ) {
		$term = cns_category_by_key( $old );
		$term = $term ? $term : classicnav_shop_state()['term'];
		wp_safe_redirect( classicnav_shop_link( array( 'term' => $term ) ), 301, 'Classic Nav' );
		exit;
	}
}, 9 );

/* ---- دسته‌ها در ردیف بالای ویترین و منو ---- */

/** دسته‌های کالادار؛ پنج دسته‌ی اول همان ترتیب طرح را دارند و دسته‌های تازه پشت سرشان می‌آیند. */
function classicnav_shelves( array $first ): array {
	$all = function_exists( 'cns_shelves' ) ? array_column( cns_shelves(), null, 'key' ) : array();
	$out = array();
	foreach ( $first as $key ) {
		if ( isset( $all[ $key ] ) ) {
			$out[ $key ] = $all[ $key ];
		}
	}
	return array_values( $out + $all );
}

/** گروه‌های منوی کشویی ویترین با تعداد کالا. */
function classicnav_shop_groups(): array {
	$counts = function_exists( 'cns_category_counts' ) ? cns_category_counts() : array();
	if ( empty( $counts[0] ) ) {
		return array();
	}
	$groups = array( array( 'title' => 'همه‌ی کالاها', 'count' => $counts[0], 'url' => classicnav_shop_url() ) );
	foreach ( classicnav_shelves( array( 'coin', 'banknote', 'medal', 'set', 'error' ) ) as $shelf ) {
		$groups[] = array( 'title' => $shelf['menu'], 'count' => $shelf['count'], 'url' => get_term_link( $shelf['term'] ) );
	}
	return $groups;
}

/* ---- «نمایش بیشتر» و شماره‌ی صفحه‌ها ---- */

/** $link نشانی یک صفحه را می‌سازد. فقط وقتی بیش از یک صفحه هست چیزی نشان داده می‌شود. */
function classicnav_more( int $page, int $pages, callable $link ): string {
	$html = '';
	if ( $page < $pages ) {
		$html .= '<a class="button button-dark" data-more rel="next" href="' . esc_url( $link( $page + 1 ) ) . '">نمایش بیشتر</a>';
	}
	if ( $pages > 1 ) {
		$html .= '<nav class="cn-pages" aria-label="صفحه‌ها">';
		// در فهرست بلند، هر چند صفحه یک «ایستگاه» هم پیوند دارد و هر ایستگاه به همسایه‌هایش؛ پس هر صفحه از اولین صفحه حداکثر دو کلیک
		// فاصله دارد. تا هفت صفحه، همان ردیف کوتاه همیشگی است.
		$step  = $pages > 7 ? (int) ceil( sqrt( $pages ) ) : $pages + 1;
		$stop  = $pages > 7 ? intdiv( $step, 2 ) : $pages + 1;
		$side  = $pages > 7 && ( $page % $step === $stop || $page === $pages ) ? max( 2, $stop ) : 2;
		$last  = 0;
		$was   = true;
		foreach ( range( 1, $pages ) as $n ) {
			$near = abs( $n - $page ) <= $side || 1 === $n || $pages === $n;
			if ( ! $near && $n % $step !== $stop ) {
				continue;
			}
			// بین ایستگاه‌های پشت‌سرهم نقطه نمی‌آید تا ردیف کوتاه بماند.
			$html .= $n > $last + 1 && ( $near || $was ) ? '<i>…</i>' : '';
			$was   = $near;
			$html .= $n === $page
				? '<span aria-current="page">' . esc_html( classicnav_number( $n ) ) . '</span>'
				: sprintf( '<a href="%s" aria-label="صفحه‌ی %2$s">%2$s</a>', esc_url( $link( $n ) ), esc_html( classicnav_number( $n ) ) );
			$last  = $n;
		}
		$html .= '</nav>';
	}
	return $html;
}
