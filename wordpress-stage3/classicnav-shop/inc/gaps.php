<?php
/**
 * «محصولات › تکمیل اطلاعات»: کدام کالاها عکس ندارند، عکسشان کوچک است، وزن ندارند یا مشخصاتشان خالی مانده است.
 *
 * فقط گزارش می‌دهد. هیچ مقداری ساخته یا پیشنهاد نمی‌شود. اگر مشخصه‌ای واقعاً به قطعه‌ای نمی‌خورد یا معلوم نیست، مدیر «بررسی شد»
 * را می‌زند تا کالا از فهرست بیرون برود، نه آنکه چیزی حدس بزند.
 */

defined( 'ABSPATH' ) || exit;

const CNS_PHOTO_MIN    = 800; // ضلع بلند عکس، به پیکسل. کوچک‌تر از این در نمای بزرگ و ذره‌بین محو می‌شود.
const CNS_GAPS_CHECKED = '_cn_gaps_checked'; // کمبودهایی که مدیر دیده و پذیرفته؛ کمبود تازه کالا را به فهرست برمی‌گرداند.

/**
 * کمبودهای همه‌ی کالاها، یک‌جا و مستقیم از پایگاه داده تا با هزاران کالا هم سبک بماند.
 *
 * @return array<int,array{name:string,status:string,sku:string,sold:bool,cats:int[],photos:int,small:array,nophoto:bool,specs:array,total:int,weighs:bool,checked:bool}>
 */
function cns_gaps(): array {
	global $wpdb;
	// phpcs:disable WordPress.DB -- همه‌ی نام‌ها و عددها از خود کد می‌آیند.
	$products = "SELECT ID FROM $wpdb->posts WHERE post_type = 'product' AND post_status IN ('publish','draft','pending','private','future')";
	$out      = array();
	foreach ( $wpdb->get_results( "SELECT ID, post_title, post_status FROM $wpdb->posts WHERE ID IN ($products) ORDER BY ID DESC" ) as $row ) {
		$out[ (int) $row->ID ] = array( 'name' => $row->post_title, 'status' => $row->post_status, 'sku' => '', 'sold' => false, 'cats' => array(), 'photos' => 0, 'small' => array(), 'nophoto' => true, 'specs' => array(), 'total' => 0, 'weighs' => false, 'checked' => false );
	}
	$meta = $ids = $photos = $found = array();
	foreach ( $wpdb->get_results( "SELECT post_id, meta_key, meta_value FROM $wpdb->postmeta WHERE post_id IN ($products) AND meta_value <> '' AND (meta_key IN ('_sku','_thumbnail_id','_product_image_gallery','_product_attributes','_cn_era','_cn_ruler','_cn_year','_cn_serial','_cn_country','" . CNS_STATUS . "','" . CNS_GAPS_CHECKED . "') OR meta_key LIKE '\\_cn\\_spec\\_%')", ARRAY_N ) as [ $id, $key, $value ] ) {
		$meta[ $id ][ $key ] = $value;
	}
	foreach ( $wpdb->get_results( "SELECT r.object_id, t.term_id, t.taxonomy FROM $wpdb->term_relationships r JOIN $wpdb->term_taxonomy t USING (term_taxonomy_id) WHERE r.object_id IN ($products) AND (t.taxonomy = 'product_cat' OR t.taxonomy LIKE 'pa\\_%')", ARRAY_N ) as [ $id, $term, $taxonomy ] ) {
		if ( 'product_cat' === $taxonomy ) {
			$out[ $id ]['cats'][] = (int) $term;
		} else {
			$meta[ $id ]['terms'][ $taxonomy ] = true;
		}
	}
	foreach ( $out as $id => $row ) {
		$ids[ $id ] = array_unique( array_filter( array_map( 'intval', array_merge( array( $meta[ $id ]['_thumbnail_id'] ?? 0 ), explode( ',', $meta[ $id ]['_product_image_gallery'] ?? '' ) ) ) ) );
		$photos    += array_flip( $ids[ $id ] );
	}
	foreach ( array_chunk( array_keys( $photos ), 1000 ) as $some ) {
		$in = implode( ',', $some );
		foreach ( $wpdb->get_results( "SELECT p.ID, m.meta_value FROM $wpdb->posts p LEFT JOIN $wpdb->postmeta m ON m.post_id = p.ID AND m.meta_key = '_wp_attachment_metadata' WHERE p.ID IN ($in) AND p.post_type = 'attachment'", ARRAY_N ) as [ $id, $data ] ) {
			$data         = $data ? maybe_unserialize( $data ) : array();
			$found[ $id ] = array( (int) ( $data['width'] ?? 0 ), (int) ( $data['height'] ?? 0 ) );
		}
	}
	// phpcs:enable
	$sets = array();
	foreach ( $out as $id => &$row ) {
		$m              = $meta[ $id ] ?? array();
		$row['sku']     = $m['_sku'] ?? '';
		$row['sold']    = CNS_SOLD === ( $m[ CNS_STATUS ] ?? '' );
		$have           = array_intersect_key( $found, array_flip( $ids[ $id ] ) );
		$row['photos']  = count( $have );
		$row['nophoto'] = ! isset( $have[ (int) ( $m['_thumbnail_id'] ?? 0 ) ] ); // عکس اصلی حساب است؛ کارت ویترین همان را نشان می‌دهد.
		$row['small']   = array_values( array_filter( $have, fn( $size ) => max( $size ) < CNS_PHOTO_MIN ) );
		sort( $row['cats'] );
		$set = implode( ',', $row['cats'] );
		if ( ! isset( $sets[ $set ] ) ) {
			$sets[ $set ] = array();
			foreach ( $row['cats'] as $term ) {
				$sets[ $set ] += cns_category_specs( $term );
			}
			$sets[ $set ] = array_map( fn( $spec ) => $spec['label'], $sets[ $set ] ? $sets[ $set ] : cns_product_definitions( new WC_Product_Simple() ) );
		}
		$filled = array();
		foreach ( (array) maybe_unserialize( $m['_product_attributes'] ?? '' ) as $attribute ) {
			if ( ! is_array( $attribute ) || empty( $attribute['is_visible'] ) ) {
				continue;
			}
			$taxonomy = ! empty( $attribute['is_taxonomy'] );
			$value    = $taxonomy ? isset( $m['terms'][ $attribute['name'] ] ) : ! in_array( trim( (string) $attribute['value'] ), array( '', CNS_ASK ), true );
			if ( $value ) {
				$filled[ cns_spec_key( $taxonomy ? wc_attribute_label( $attribute['name'] ) : $attribute['name'] ) ] = true;
			}
		}
		$row['total']  = count( $sets[ $set ] );
		$row['weighs'] = isset( $sets[ $set ]['weight'] ); // این دسته اصلاً وزن دارد؟
		foreach ( $sets[ $set ] as $key => $label ) {
			if ( ! isset( $filled[ $key ] ) && in_array( trim( $m[ cns_spec_meta( $key ) ] ?? '' ), array( '', CNS_ASK ), true ) ) {
				$row['specs'][ $key ] = $label;
			}
		}
		$row['checked'] = isset( $m[ CNS_GAPS_CHECKED ] ) && ! array_diff( cns_gaps_list( $row ), explode( ',', $m[ CNS_GAPS_CHECKED ] ) );
	}
	return $out;
}

/** کمبودهای یک کالا به شکل کلید: nophoto، small، spec:weight… */
function cns_gaps_list( array $row ): array {
	return array_merge( $row['nophoto'] ? array( 'nophoto' ) : array(), $row['small'] ? array( 'small' ) : array(), array_map( fn( $key ) => 'spec:' . $key, array_keys( $row['specs'] ) ) );
}

/** @return array<string,array{0:string,1:callable}> */
function cns_gaps_kinds(): array {
	return array(
		'all'     => array( 'همه‌ی ناقص‌ها', fn( $r ) => (bool) cns_gaps_list( $r ) ),
		'nophoto' => array( 'بدون عکس', fn( $r ) => $r['nophoto'] ),
		'small'   => array( 'عکس کم‌کیفیت', fn( $r ) => (bool) $r['small'] ),
		'weight'  => array( 'بدون وزن', fn( $r ) => isset( $r['specs']['weight'] ) ),
		'specs'   => array( 'مشخصات ناقص', fn( $r ) => (bool) array_diff_key( $r['specs'], array( 'weight' => 1 ) ) ),
	);
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=product', 'تکمیل اطلاعات', 'تکمیل اطلاعات', 'edit_products', 'cns-gaps', 'cns_gaps_page' );
}, 59 );

add_action( 'admin_post_cns_gaps_check', function () {
	$id = absint( $_POST['id'] ?? 0 );
	check_admin_referer( 'cns_gaps_' . $id );
	if ( 'product' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
		wp_die( 'دسترسی ندارید.', 403 );
	}
	if ( empty( $_POST['undo'] ) ) {
		update_post_meta( $id, CNS_GAPS_CHECKED, implode( ',', cns_gaps_list( cns_gaps()[ $id ] ) ) );
	} else {
		delete_post_meta( $id, CNS_GAPS_CHECKED );
	}
	$back = wp_get_referer();
	wp_safe_redirect( $back ? $back : admin_url( 'edit.php?post_type=product&page=cns-gaps' ) );
	exit;
} );

function cns_gaps_page(): void {
	// phpcs:disable WordPress.Security.NonceVerification -- فقط خواندن فیلترها
	$get   = fn( $key ) => isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
	$kinds = cns_gaps_kinds();
	$kind  = 'checked' === $get( 'kind' ) || isset( $kinds[ $get( 'kind' ) ] ) ? $get( 'kind' ) : 'all';
	$where = in_array( $get( 'where' ), array( 'publish', 'draft', 'sold', 'every' ), true ) ? $get( 'where' ) : 'open';
	$cat   = absint( $get( 'cat' ) );
	$spec  = $get( 'spec' );
	$page  = max( 1, absint( $get( 'paged' ) ) );
	// phpcs:enable
	$places = array(
		'open'    => array( 'همه جز فروخته‌شده‌ها', fn( $r ) => ! $r['sold'] ),
		'publish' => array( 'منتشرشده‌ها', fn( $r ) => ! $r['sold'] && 'publish' === $r['status'] ),
		'draft'   => array( 'پیش‌نویس‌ها', fn( $r ) => ! $r['sold'] && 'publish' !== $r['status'] ),
		'sold'    => array( 'فروخته‌شده‌ها', fn( $r ) => $r['sold'] ),
		'every'   => array( 'همه', fn( $r ) => true ),
	);
	$in   = $cat ? array_merge( array( $cat ), array_map( 'intval', (array) get_term_children( $cat, 'product_cat' ) ) ) : array();
	$rows = array_filter( cns_gaps(), fn( $r ) => $places[ $where ][1]( $r ) && ( ! $in || array_intersect( $in, $r['cats'] ) ) );
	$all  = count( $rows );
	$seen = array_filter( $rows, fn( $r ) => $r['checked'] && cns_gaps_list( $r ) );
	$todo = array_diff_key( $rows, $seen );
	$empty = array(); // هر مشخصه در چند کالا خالی است
	foreach ( $todo as $row ) {
		foreach ( $row['specs'] as $key => $label ) {
			$empty[ $key ] = array( $label, ( $empty[ $key ][1] ?? 0 ) + 1 );
		}
	}
	uasort( $empty, fn( $a, $b ) => $b[1] <=> $a[1] );
	$counts = array_map( fn( $k ) => count( array_filter( $todo, $k[1] ) ), $kinds );
	$list   = 'checked' === $kind ? $seen : array_filter( $todo, $kinds[ $kind ][1] );
	$list   = isset( $empty[ $spec ] ) ? array_filter( $list, fn( $r ) => isset( $r['specs'][ $spec ] ) ) : $list;
	$url    = admin_url( 'edit.php?post_type=product&page=cns-gaps' );
	$keep   = array_filter( array( 'where' => 'open' === $where ? '' : $where, 'cat' => $cat, 'spec' => isset( $empty[ $spec ] ) ? $spec : '' ) );
	$fa     = fn( $n ) => esc_html( cns_fa_digits( number_format( (int) $n ) ) );
	// phpcs:disable WordPress.Security.EscapeOutput -- تکه‌ها همان‌جا امن شده‌اند.
	echo '<div class="wrap" dir="rtl"><h1>تکمیل اطلاعات کالاها</h1><p>از ' . $fa( $all ) . ' کالا، ' . $fa( $counts['all'] ) . ' کالا چیزی کم دارد. سایت هیچ مقداری را حدس نمی‌زند و جای خالی را به مشتری نشان نمی‌دهد. اگر مشخصه‌ای به قطعه‌ای نمی‌خورد یا واقعاً معلوم نیست، «بررسی شد» را بزنید.</p><ul class="subsubsub">';
	$links = array();
	foreach ( array_map( fn( $k ) => $k[0], $kinds ) + array( 'checked' => 'بررسی‌شده' ) as $key => $label ) {
		$links[] = sprintf( '<li><a href="%s"%s>%s <span class="count">(%s)</span></a></li>', esc_url( add_query_arg( array( 'kind' => $key ) + $keep, $url ) ), $key === $kind ? ' class="current" aria-current="page"' : '', esc_html( $label ), $fa( $counts[ $key ] ?? count( $seen ) ) );
	}
	echo implode( ' | ', $links ) . '</ul><form method="get" action="' . esc_url( admin_url( 'edit.php' ) ) . '" style="clear:both;padding:8px 0"><input type="hidden" name="post_type" value="product"><input type="hidden" name="page" value="cns-gaps"><input type="hidden" name="kind" value="' . esc_attr( $kind ) . '"><select name="where" aria-label="وضعیت">';
	foreach ( $places as $key => [ $label ] ) {
		printf( '<option value="%s"%s>%s</option>', esc_attr( $key ), selected( $where, $key, false ), esc_html( $label ) );
	}
	echo '</select> ';
	wp_dropdown_categories( array( 'taxonomy' => 'product_cat', 'name' => 'cat', 'selected' => $cat, 'show_option_all' => 'همه‌ی دسته‌ها', 'hierarchical' => true, 'orderby' => 'name', 'hide_empty' => false ) );
	echo ' <select name="spec" aria-label="مشخصه‌ی خالی"><option value="">هر مشخصه‌ی خالی</option>';
	foreach ( $empty as $key => [ $label, $n ] ) {
		printf( '<option value="%s"%s>%s (%s)</option>', esc_attr( $key ), selected( $spec, $key, false ), esc_html( $label ), $fa( $n ) );
	}
	echo '</select> <button class="button">فیلتر</button></form><table class="wp-list-table widefat striped"><thead><tr><th style="width:64px">عکس</th><th>کالا</th><th>عکس‌ها</th><th>وزن</th><th>مشخصات خالی</th><th></th></tr></thead><tbody>';
	foreach ( array_slice( $list, ( $page - 1 ) * 50, 50, true ) as $id => $row ) {
		$lines   = array( $row['nophoto'] ? '<strong style="color:#b32d2e">بدون عکس</strong>' : $fa( $row['photos'] ) . ' عکس' );
		$rest    = array_diff_key( $row['specs'], array( 'weight' => 1 ) );
		$checked = $row['checked'];
		foreach ( $row['small'] as [ $w, $h ] ) {
			$lines[] = '<span style="color:#996800;white-space:nowrap">کوچک: ' . ( $w ? $fa( $w ) . ' × ' . $fa( $h ) : 'اندازه نامشخص' ) . '</span>';
		}
		printf(
			'<tr><td>%s</td><td><strong><a href="%s">%s</a></strong><br><code dir="ltr">%s</code>%s</td><td>%s</td><td>%s</td><td>%s</td><td><a class="button" href="%2$s">تکمیل</a> <form method="post" action="%s" style="display:inline"><input type="hidden" name="action" value="cns_gaps_check"><input type="hidden" name="id" value="%d">%s<button class="button-link"%s>%s</button></form></td></tr>',
			$row['nophoto'] ? '' : get_the_post_thumbnail( $id, array( 48, 48 ) ),
			esc_url( (string) get_edit_post_link( $id ) ),
			esc_html( $row['name'] ),
			esc_html( $row['sku'] ? $row['sku'] : 'CN-' . $id ),
			'publish' === $row['status'] ? ( $row['sold'] ? ' فروخته‌شده' : '' ) : ' پیش‌نویس',
			implode( '<br>', $lines ),
			isset( $row['specs']['weight'] ) ? '<strong style="color:#b32d2e">نوشته نشده</strong>' : ( $row['weighs'] ? 'دارد' : 'این دسته وزن ندارد' ),
			$rest ? esc_html( implode( '، ', $rest ) ) . '<br><span class="description">' . $fa( $row['total'] - count( $row['specs'] ) ) . ' از ' . $fa( $row['total'] ) . ' پر است</span>' : 'کامل',
			esc_url( admin_url( 'admin-post.php' ) ),
			(int) $id,
			wp_nonce_field( 'cns_gaps_' . $id, '_wpnonce', true, false ),
			$checked ? ' name="undo" value="1"' : '',
			$checked ? 'برگردد به فهرست' : 'بررسی شد'
		);
	}
	echo $list ? '' : '<tr><td colspan="6">چیزی در این فهرست نیست.</td></tr>';
	echo '</tbody></table><div class="tablenav"><div class="tablenav-pages">' . paginate_links( array( 'base' => add_query_arg( array( 'kind' => $kind, 'paged' => '%#%' ) + $keep, $url ), 'format' => '', 'current' => $page, 'total' => max( 1, (int) ceil( count( $list ) / 50 ) ) ) ) . '</div></div><p class="description">عکس کم‌کیفیت یعنی ضلع بلند عکس کمتر از ' . $fa( CNS_PHOTO_MIN ) . ' پیکسل است. تاری و نور عکس را سایت نمی‌تواند بسنجد؛ آن را با چشم ببینید.</p></div>';
	// phpcs:enable
}
