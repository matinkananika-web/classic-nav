<?php
/**
 * «محصولات › سئو»: گزارش کمبودها، قالب عنوان و توضیح، دسته‌ها، نشانی‌های خراب، ابزارهای گوگل و وضعیت سایت اصلی و آزمایشی.
 *
 * گزارش فقط نشان می‌دهد و چیزی نمی‌سازد. همه‌ی شمارش‌ها یک‌جا از پایگاه داده است تا با هزاران کالا هم سبک بماند.
 */

defined( 'ABSPATH' ) || exit;

const CNS_BRIEF_MIN = 50; // توضیح کوتاه‌تر از این، برای گوگل و خریدار چیزی نمی‌گوید.

function cns_seo_tabs(): array {
	return array(
		'report'    => array( 'گزارش', 'edit_products', 'cns_seo_report_tab' ),
		'templates' => array( 'قالب عنوان و توضیح', 'manage_options', 'cns_seo_templates_tab' ),
		'tree'      => array( 'دسته‌ها و مجله', 'manage_product_terms', 'cns_tree_tab' ),
		'links'     => array( 'نشانی‌ها و لینک‌های خراب', 'manage_woocommerce', 'cns_seo_links_tab' ),
		'google'    => array( 'ابزارهای گوگل', 'manage_options', 'cns_google_tab' ),
		'site'      => array( 'سایت اصلی یا آزمایشی', 'manage_options', 'cns_live_form' ),
	);
}

function cns_seo_url( string $tab = 'report' ): string {
	return admin_url( 'edit.php?post_type=product&page=cns-seo&tab=' . $tab );
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=product', 'سئو', 'سئو', 'edit_products', 'cns-seo', 'cns_seo_page' );
}, 60 );
add_filter( 'option_page_capability_cns_seo', fn() => 'manage_options' );
add_action( 'admin_init', function () {
	register_setting( 'cns_seo', CNS_SEO_OPTION, array( 'type' => 'array', 'sanitize_callback' => 'cns_seo_clean' ) );
} );

/** هر زبانه فقط بخش خودش را می‌فرستد؛ بقیه همان که بود می‌ماند. */
function cns_seo_clean( $in ): array {
	$in  = is_array( $in ) ? $in : array();
	$out = cns_seo_options();
	if ( isset( $in['templates'] ) && is_array( $in['templates'] ) ) {
		$out['templates'] = array();
		foreach ( cns_seo_templates() as $key => [ $label, $default, $words ] ) {
			$text = trim( mb_substr( sanitize_text_field( is_string( $in['templates'][ $key ] ?? null ) ? $in['templates'][ $key ] : '' ), 0, 300 ) );
			if ( '' === $text || $default === $text ) {
				continue;
			}
			preg_match_all( '/\{([^{}]+)\}/u', $text, $m );
			$wrong = array_diff( $m[1], $words );
			if ( $wrong || ( str_ends_with( $key, '_title' ) && ! in_array( 'نام', $m[1], true ) ) || substr_count( $text, '[' ) !== substr_count( $text, ']' ) ) {
				add_settings_error( 'cns_seo', 'tpl_' . $key, '«' . $label . '» ذخیره نشد: ' . ( $wrong ? 'نشانه‌ی {' . reset( $wrong ) . '} را نمی‌شناسیم.' : 'در عنوان {نام} لازم است و هر [ باید ] داشته باشد.' ) );
				$old = cns_seo_options()['templates'][ $key ] ?? '';
				$old && $out['templates'][ $key ] = $old;
				continue;
			}
			$out['templates'][ $key ] = $text;
		}
		$out['footer'] = 'yes' === ( $in['footer'] ?? '' ) ? 'yes' : 'no';
	}
	if ( isset( $in['google'] ) ) {
		$out['google'] = cns_google_clean( $in['google'] );
		do_action( 'classicnav_audit', 'settings_changed', array( 'note' => 'ابزارهای گوگل: ' . $out['google']['mode'] ) );
	}
	return $out;
}

function cns_seo_page(): void {
	$tab  = sanitize_key( $_GET['tab'] ?? 'report' ); // phpcs:ignore WordPress.Security.NonceVerification
	$tabs = array_filter( cns_seo_tabs(), fn( $t ) => current_user_can( $t[1] ) );
	$tab  = isset( $tabs[ $tab ] ) ? $tab : 'report';
	$say  = get_transient( 'cns_seo_say_' . get_current_user_id() );
	delete_transient( 'cns_seo_say_' . get_current_user_id() );
	echo '<div class="wrap" dir="rtl"><h1>سئو</h1>';
	settings_errors();
	if ( is_array( $say ) ) {
		printf( '<div class="notice notice-%s"><p>%s</p></div>', esc_attr( $say[0] ), esc_html( $say[1] ) );
	}
	if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) ) {
		echo '<div class="notice notice-warning"><p>یک افزونه‌ی سئوی دیگر روشن است. برای آنکه عنوان و داده‌ی ساختاریافته دو بار نوشته نشود، بخش سئوی کلاسیک ناو کنار کشیده است. فقط یکی را نگه دارید.</p></div>';
	}
	echo '<nav class="nav-tab-wrapper">';
	foreach ( $tabs as $key => [ $label ] ) {
		printf( '<a class="nav-tab%s" href="%s">%s</a>', $key === $tab ? ' nav-tab-active' : '', esc_url( cns_seo_url( $key ) ), esc_html( $label ) );
	}
	echo '</nav>';
	if ( in_array( $tab, array( 'templates', 'google' ), true ) ) {
		echo '<form method="post" action="options.php">';
		settings_fields( 'cns_seo' );
		$tabs[ $tab ][2]();
		submit_button( 'ذخیره' );
		echo '</form>';
	} else {
		$tabs[ $tab ][2]();
	}
	echo '</div>';
}

/* ---- قالب عنوان و توضیح ---- */

function cns_seo_templates_tab(): void {
	$o = cns_seo_options();
	echo '<h2>وقتی برای صفحه‌ای عنوان یا توضیح اختصاصی ننوشته‌اید</h2><p>نشانه‌های داخل { } از اطلاعات واقعی همان کالا پر می‌شوند. تکه‌ای که داخل [ ] است، اگر اطلاعاتش خالی باشد نوشته نمی‌شود؛ پس چیزی حدس زده نمی‌شود. نام «کلاسیک ناو» خودش پشت عنوان می‌آید.</p><table class="form-table" role="presentation">';
	foreach ( cns_seo_templates() as $key => [ $label, $default, $words ] ) {
		printf( '<tr><th scope="row"><label for="cns-t-%1$s">%2$s</label></th><td><input type="text" class="large-text" id="cns-t-%1$s" name="cns_seo[templates][%1$s]" maxlength="300" value="%3$s" placeholder="%4$s"><p class="description">%5$s</p></td></tr>', esc_attr( $key ), esc_html( $label ), esc_attr( $o['templates'][ $key ] ?? '' ), esc_attr( $default ), esc_html( '{' . implode( '} {', $words ) . '}' ) );
	}
	$sample = cns_find( array( 'per_page' => 1, 'count' => false ) )['ids'];
	if ( $sample ) {
		$auto = (array) apply_filters( 'cns_seo_auto', array( '', '' ), get_post( $sample[0] ) );
		printf( '<tr><th scope="row">نمونه با قالب ذخیره‌شده</th><td><strong>%s</strong><br>%s</td></tr>', esc_html( $auto[0] ), esc_html( $auto[1] ) );
	}
	printf( '</table><h2>پیوندهای پایین سایت</h2><p><label><input type="checkbox" name="cns_seo[footer]" value="yes"%s> پیوند «آرشیو فروش» و «مجله‌ی کلاسیک ناو» کنار بقیه‌ی پیوندهای پایین سایت بیاید</label></p><p class="description">هر پیوند فقط وقتی می‌آید که صفحه‌اش محتوا داشته باشد؛ مجله تا اولین نوشته منتشر نشود، دیده نمی‌شود.</p>', checked( 'yes', $o['footer'], false ) );
}

/* ---- گزارش ---- */

/** @return array<string,array{0:string,1:string}> [کلید => نام، توضیح] */
function cns_seo_issues(): array {
	return array(
		'title'  => array( 'بدون عنوان اختصاصی', 'عنوان از قالب ساخته می‌شود و ایراد نیست. برای کالاهای مهم، خودتان عنوان بنویسید.' ),
		'text'   => array( 'توضیح ناقص', 'توضیح کوتاه خالی یا کمتر از ' . cns_fa_digits( CNS_BRIEF_MIN ) . ' حرف است و توضیح گوگل هم نوشته نشده.' ),
		'alt'    => array( 'عکس بدون متن جایگزین', 'فعلاً نام عکس و کالا به‌جایش نوشته می‌شود؛ توصیف خود عکس بهتر است.' ),
		'color'  => array( 'رنگ عکس', 'عکس با نمایه‌ی رنگی گوشی ذخیره شده و این هاست نمی‌تواند آن را در نسخه‌های کوچک نگه دارد؛ رنگ شاید کمی کدر دیده شود. عکس را با نمایه‌ی sRGB ذخیره و دوباره بارگذاری کنید.' ),
		'same'   => array( 'عنوان تکراری', 'دو صفحه با یک عنوان. تفاوت واقعی‌شان (سال، سریال، کیفیت) را در عنوان بنویسید.' ),
		'cat'    => array( 'بدون دسته‌ی مناسب', 'کالا دسته ندارد یا فقط در دسته‌ی پیش‌فرض است.' ),
		'alone'  => array( 'بدون لینک داخلی', 'هیچ صفحه‌ای از سایت به این صفحه پیوند ندارد و فقط از نقشه‌ی سایت پیدا می‌شود.' ),
		'sample' => array( 'صفحه‌ی نمونه‌ی وردپرس', 'خود وردپرس ساخته و در گوگل نمی‌آید. پاکش کنید.' ),
	);
}

/**
 * @return array<int,array{name:string,type:string,sold:bool,issues:array<string,string>}> صفحه‌های منتشرشده و ایرادهایشان
 */
function cns_seo_audit(): array {
	global $wpdb;
	// phpcs:disable WordPress.DB -- همه‌ی نام‌ها و عددها از خود کد می‌آیند.
	$all  = "SELECT ID FROM $wpdb->posts WHERE post_status = 'publish' AND post_type IN ('product','post','page')";
	$skip = array_merge( cns_seo_private_pages(), array( (int) get_option( 'page_on_front' ) ) );
	$rows = $meta = $names = array();
	foreach ( $wpdb->get_results( "SELECT ID, post_title, post_type, CHAR_LENGTH(TRIM(post_excerpt)) brief FROM $wpdb->posts WHERE ID IN ($all) ORDER BY ID DESC" ) as $row ) {
		in_array( (int) $row->ID, $skip, true ) || $rows[ (int) $row->ID ] = array( 'name' => $row->post_title, 'type' => $row->post_type, 'sold' => false, 'brief' => (int) $row->brief, 'issues' => array() );
	}
	$keys = array( CNS_SEO_TITLE, CNS_SEO_TEXT, CNS_SEO_HIDE, CNS_STATUS, '_thumbnail_id', '_product_image_gallery', '_cn_story_title' );
	foreach ( $wpdb->get_results( "SELECT post_id, meta_key, meta_value FROM $wpdb->postmeta WHERE post_id IN ($all) AND meta_value <> '' AND meta_key IN ('" . implode( "','", $keys ) . "')", ARRAY_N ) as [ $id, $key, $value ] ) {
		$meta[ $id ][ $key ] = $value;
	}
	$cats = array_flip( $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT r.object_id FROM $wpdb->term_relationships r JOIN $wpdb->term_taxonomy t USING (term_taxonomy_id) WHERE t.taxonomy = 'product_cat' AND t.term_id <> %d", (int) get_option( 'default_product_cat' ) ) ) );
	$alts = array_flip( $wpdb->get_col( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key = '_wp_attachment_image_alt' AND TRIM(meta_value) <> ''" ) );
	$wide = array_flip( $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key = %s", CNS_WIDE_COLOR ) ) );
	// phpcs:enable
	$linked  = cns_seo_linked_pages();
	$archive = '' !== cns_sold_url() && 'yes' === cns_seo_options()['footer'];
	foreach ( $rows as $id => &$row ) {
		$m = $meta[ $id ] ?? array();
		if ( isset( $m[ CNS_SEO_HIDE ] ) ) {
			unset( $rows[ $id ] );
			continue;
		}
		$is          = 'product' === $row['type'];
		$row['sold'] = $is && CNS_SOLD === ( $m[ CNS_STATUS ] ?? '' );
		$bad         = &$row['issues'];
		if ( cns_seo_is_sample( $id ) ) {
			$bad['sample'] = '';
			continue;
		}
		$own = trim( $m[ CNS_SEO_TITLE ] ?? '' );
		$is && '' === $own && $bad['title'] = '';
		if ( ! isset( $m[ CNS_SEO_TEXT ] ) && $row['brief'] < CNS_BRIEF_MIN && 'page' !== $row['type'] ) {
			$bad['text'] = $row['brief'] ? cns_fa_digits( $row['brief'] ) . ' حرف' : 'خالی';
		}
		if ( $is ) {
			$photos = array_unique( array_filter( array_map( 'intval', array_merge( array( $m['_thumbnail_id'] ?? 0 ), explode( ',', $m['_product_image_gallery'] ?? '' ) ) ) ) );
			$none   = count( array_diff_key( array_flip( $photos ), $alts ) );
			$none && $bad['alt'] = cns_fa_digits( $none ) . ' از ' . cns_fa_digits( count( $photos ) ) . ' عکس';
			$dull   = count( array_intersect_key( array_flip( $photos ), $wide ) );
			$dull && $bad['color'] = cns_fa_digits( $dull ) . ' عکس';
			isset( $cats[ $id ] ) || $bad['cat'] = '';
			$row['sold'] && ! $archive && empty( $m['_cn_story_title'] ) && ! isset( $linked[ $id ] ) && $bad['alone'] = 'فروخته‌شده و بدون قصه';
		} elseif ( ! isset( $linked[ $id ] ) && ( 'page' === $row['type'] || '' === cns_journal_url() ) ) {
			$bad['alone'] = '';
		}
		$names[ '' === $own ? $row['name'] : $own ][ $id ] = $own;
	}
	unset( $row, $bad );
	// عنوان واقعی فقط برای هم‌نام‌ها ساخته می‌شود؛ قالب همیشه {نام} دارد، پس نام‌های متفاوت عنوان یکسان نمی‌شوند.
	foreach ( array_filter( $names, fn( $ids ) => count( $ids ) > 1 ) as $ids ) {
		_prime_post_caches( array_keys( $ids ), true, true );
		$real = array();
		foreach ( $ids as $id => $own ) {
			$real[ '' !== $own ? $own : (string) ( (array) apply_filters( 'cns_seo_auto', array( $rows[ $id ]['name'], '' ), get_post( $id ) ) )[0] ][] = $id;
		}
		foreach ( $real as $title => $same ) {
			foreach ( count( $same ) > 1 ? $same : array() as $id ) {
				$rows[ $id ]['issues']['same'] = $title;
			}
		}
	}
	return $rows;
}

/** برگه‌ها و کالاهایی که از منو، متن صفحه‌ها یا نوشته‌ها به آن‌ها پیوند هست: [شناسه => 1] */
function cns_seo_linked_pages(): array {
	global $wpdb;
	$out = array_fill_keys( array_filter( array( (int) get_option( 'page_for_posts' ), wc_get_page_id( 'shop' ) ) ), 1 );
	foreach ( (array) apply_filters( 'cns_linked_urls', array() ) as $url ) {
		$out[ url_to_postid( $url ) ] = 1;
	}
	foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT meta_value FROM $wpdb->postmeta WHERE meta_key = %s", CNS_POST_ITEM ) ) as $id ) { // phpcs:ignore WordPress.DB
		$out[ (int) $id ] = 1;
	}
	foreach ( cns_seo_text_links( true ) as $url => $from ) {
		array_diff( $from, array( url_to_postid( $url ) ) ) && $out[ url_to_postid( $url ) ] = 1;
	}
	// صفحه‌ی دوره از هر کالای همان دوره پیوند دارد.
	foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key = %s AND meta_value <> ''", CNS_ERA ) ) as $id ) { // phpcs:ignore WordPress.DB
		cns_find( array( 'specs' => array( 'era' => cns_page_era( (int) $id ) ), 'archive' => null, 'per_page' => 1 ) )['total'] && $out[ (int) $id ] = 1;
	}
	return $out;
}

/** پیوندهای نوشته‌شده در متن‌ها: [نشانی => شناسه‌ی صفحه‌هایی که آن را دارند]. $inside: فقط پیوندهای داخل سایت. */
function cns_seo_text_links( bool $inside = false ): array {
	global $wpdb;
	$out  = array();
	$home = untrailingslashit( home_url() );
	$add  = function ( string $url, int $id ) use ( &$out, $home, $inside ) {
		$url = html_entity_decode( trim( $url ), ENT_QUOTES );
		$url = str_starts_with( $url, '/' ) && ! str_starts_with( $url, '//' ) ? $home . $url : $url;
		$url = strtok( $url, '#' );
		if ( $url && preg_match( '#^https?://#i', $url ) && ( ! $inside || str_starts_with( $url, $home . '/' ) || $url === $home ) ) {
			$out[ $url ][] = $id;
		}
	};
	// phpcs:disable WordPress.DB
	foreach ( $wpdb->get_results( "SELECT ID, CONCAT(post_content, ' ', post_excerpt) text FROM $wpdb->posts WHERE post_status = 'publish' AND post_type IN ('product','post','page') AND (post_content LIKE '%href=%' OR post_excerpt LIKE '%href=%')" ) as $row ) {
		preg_match_all( '/<a\s[^>]*?href=["\']([^"\']+)["\']/i', $row->text, $m );
		foreach ( $m[1] as $url ) {
			$add( $url, (int) $row->ID );
		}
	}
	foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT m.post_id, m.meta_value FROM $wpdb->postmeta m JOIN $wpdb->posts p ON p.ID = m.post_id AND p.post_status = 'publish' WHERE m.meta_key IN ('_cn_sources', %s)", CNS_POST_FROM ), ARRAY_N ) as [ $id, $text ] ) {
		preg_match_all( '#https?://\S+#', $text, $m );
		foreach ( $m[0] as $url ) {
			$add( $url, (int) $id );
		}
	}
	// phpcs:enable
	return $out;
}

function cns_seo_report_tab(): void {
	// phpcs:disable WordPress.Security.NonceVerification -- فقط خواندن فیلترها
	$issues = cns_seo_issues();
	$kind   = isset( $issues[ $_GET['kind'] ?? '' ] ) ? sanitize_key( $_GET['kind'] ) : '';
	$page   = max( 1, absint( $_GET['paged'] ?? 1 ) );
	// phpcs:enable
	$rows   = cns_seo_audit();
	$counts = array_map( fn( $key ) => count( array_filter( $rows, fn( $row ) => isset( $row['issues'][ $key ] ) ) ), array_combine( array_keys( $issues ), array_keys( $issues ) ) );
	$fa     = fn( $n ) => esc_html( cns_fa_digits( number_format( (int) $n ) ) );
	$url    = cns_seo_url( 'report' );
	$broken = count( cns_links_broken() );
	$kind   = $kind ? $kind : (string) ( array_key_first( array_filter( array_diff_key( $counts, array( 'title' => 1 ) ) ) ) ?? 'title' );
	$list   = array_filter( $rows, fn( $row ) => isset( $row['issues'][ $kind ] ) );
	// phpcs:disable WordPress.Security.EscapeOutput -- تکه‌ها همان‌جا امن شده‌اند.
	echo '<p>از ' . $fa( count( $rows ) ) . ' صفحه‌ی منتشرشده. سایت هیچ عنوان یا توضیحی را از خودش نمی‌سازد؛ فقط از نام و مشخصات ثبت‌شده استفاده می‌کند.</p><ul class="subsubsub">';
	foreach ( $issues as $key => [ $label ] ) {
		printf( '<li><a href="%s"%s>%s <span class="count">(%s)</span></a> |&nbsp;</li>', esc_url( add_query_arg( 'kind', $key, $url ) ), $key === $kind ? ' class="current" aria-current="page"' : '', esc_html( $label ), $fa( $counts[ $key ] ) );
	}
	printf( '<li><a href="%s">لینک خراب <span class="count">(%s)</span></a></li></ul>', esc_url( cns_seo_url( 'links' ) ), $fa( $broken ) );
	echo '<p class="description" style="clear:both">' . esc_html( $issues[ $kind ][1] ) . '</p><table class="wp-list-table widefat striped"><thead><tr><th>صفحه</th><th>نوع</th><th>جزئیات</th><th></th></tr></thead><tbody>';
	foreach ( array_slice( $list, ( $page - 1 ) * 50, 50, true ) as $id => $row ) {
		printf( '<tr><td><strong>%s</strong></td><td>%s</td><td>%s</td><td><a class="button" href="%s">ویرایش</a> <a class="button-link" href="%s">دیدن</a></td></tr>', esc_html( $row['name'] ), esc_html( array( 'product' => $row['sold'] ? 'کالای فروخته‌شده' : 'کالا', 'post' => 'نوشته', 'page' => 'برگه' )[ $row['type'] ] ), esc_html( $row['issues'][ $kind ] ), esc_url( (string) get_edit_post_link( $id ) ), esc_url( (string) get_permalink( $id ) ) );
	}
	echo ( $list ? '' : '<tr><td colspan="4">چیزی در این فهرست نیست.</td></tr>' ) . '</tbody></table><div class="tablenav"><div class="tablenav-pages">' . paginate_links( array( 'base' => add_query_arg( array( 'kind' => $kind, 'paged' => '%#%' ), $url ), 'format' => '', 'current' => $page, 'total' => max( 1, (int) ceil( count( $list ) / 50 ) ) ) ) . '</div></div>';
	// phpcs:enable
}

/* ---- لینک‌های خراب: فقط وقتی مدیر دکمه را بزند، نشانی‌ها یکی‌یکی باز می‌شوند ---- */

const CNS_LINKS = 'cns_links'; // [نشانی => [پاسخ، زمان]]

/** نشانی‌هایی که باید سالم باشند: متن‌ها، منبع‌ها و منو. */
function cns_links_all(): array {
	$out = cns_seo_text_links();
	foreach ( (array) apply_filters( 'cns_linked_urls', array() ) as $url ) {
		$out += array( $url => array( 0 ) );
	}
	return $out;
}
/** پاسخ‌هایی که یعنی «دیده نمی‌شود». بعضی سایت‌ها به ربات جواب نمی‌دهند (۴۰۳ و ۴۲۹)؛ آن‌ها خراب حساب نمی‌شوند. */
function cns_links_broken(): array {
	return array_intersect_key( array_filter( (array) get_option( CNS_LINKS, array() ), fn( $row ) => ! $row[0] || ( $row[0] >= 400 && ! in_array( $row[0], array( 401, 403, 405, 429, 999 ), true ) ) ), cns_links_all() );
}
function cns_link_code( string $url ): int {
	$args = array( 'timeout' => 8, 'redirection' => 4, 'user-agent' => 'Mozilla/5.0 (link check)', 'reject_unsafe_urls' => ! str_starts_with( $url, home_url( '/' ) ) );
	$code = (int) wp_remote_retrieve_response_code( wp_remote_head( $url, $args ) );
	return in_array( $code, array( 0, 403, 404, 405, 501 ), true ) ? (int) wp_remote_retrieve_response_code( wp_remote_get( $url, $args + array( 'limit_response_size' => 2048 ) ) ) : $code;
}
add_action( 'wp_ajax_cns_links', function () {
	check_ajax_referer( 'cns_links' );
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_send_json_error( null, 403 );
	}
	$start = absint( $_POST['start'] ?? time() );
	$all   = array_keys( cns_links_all() );
	$known = array_intersect_key( (array) get_option( CNS_LINKS, array() ), array_flip( $all ) );
	$todo  = array_filter( $all, fn( $url ) => ( $known[ $url ][1] ?? 0 ) < $start );
	$end   = microtime( true ) + 10;
	foreach ( array_slice( $todo, 0, 20 ) as $url ) {
		$known[ $url ] = array( cns_link_code( $url ), time() );
		if ( microtime( true ) > $end ) {
			break;
		}
	}
	update_option( CNS_LINKS, $known, false );
	wp_send_json_success( array( 'all' => count( $all ), 'left' => count( array_filter( $all, fn( $url ) => ( $known[ $url ][1] ?? 0 ) < $start ) ) ) );
} );

function cns_seo_links_tab(): void {
	$all    = cns_links_all();
	$broken = cns_links_broken();
	$times  = array_column( (array) get_option( CNS_LINKS, array() ), 1 );
	printf( '<h2>لینک‌های خراب</h2><p>%s لینک در متن‌ها، منبع‌ها و منو. آخرین بررسی: %s.</p><p><button type="button" class="button button-primary" data-cns-links>بررسی لینک‌ها</button> <span role="status" data-links-say></span></p>', esc_html( cns_fa_digits( count( $all ) ) ), $times ? esc_html( cns_jalali( (int) max( $times ) ) ) : 'انجام نشده' );
	if ( $broken ) {
		echo '<table class="widefat striped"><thead><tr><th>نشانی</th><th>پاسخ</th><th>در کدام صفحه</th></tr></thead><tbody>';
		foreach ( $broken as $url => [ $code ] ) {
			$in = array_map( fn( $id ) => $id ? '<a href="' . esc_url( (string) get_edit_post_link( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a>' : 'منوی سایت', array_unique( $all[ $url ] ) );
			printf( '<tr><td dir="ltr" style="text-align:right">%s</td><td>%s</td><td>%s</td></tr>', esc_html( rawurldecode( $url ) ), $code ? esc_html( cns_fa_digits( $code ) ) : 'جواب نداد', implode( '، ', $in ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</tbody></table>';
	}
	?>
	<script>
	document.querySelector('[data-cns-links]').addEventListener('click', async event => {
		const button = event.currentTarget, say = document.querySelector('[data-links-say]');
		button.disabled = true;
		try {
			for (;;) {
				const body = new URLSearchParams({ action: 'cns_links', _ajax_nonce: <?php echo wp_json_encode( wp_create_nonce( 'cns_links' ) ); ?>, start: <?php echo time(); ?> });
				const { data } = await (await fetch(ajaxurl, { method: 'POST', credentials: 'same-origin', body })).json();
				say.textContent = (data.all - data.left).toLocaleString('fa-IR') + ' از ' + data.all.toLocaleString('fa-IR');
				if (!data.left) break;
			}
			location.reload();
		} catch { say.textContent = 'بررسی نیمه‌کاره ماند. دوباره بزنید.'; button.disabled = false; }
	});
	</script>
	<?php
	cns_redirects_tab();
}
