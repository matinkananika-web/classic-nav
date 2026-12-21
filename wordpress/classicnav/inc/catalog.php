<?php
/**
 * ویترین: موجودی کالای تک، عکس بدون برش، جست‌وجوی کامل و فیلترهای دوره، شاه و قیمت.
 */

defined( 'ABSPATH' ) || exit;

// عکس‌ها بریده نشوند؛ برش مربعی ووکامرس نصف اسکناس را حذف می‌کند.
add_filter( 'woocommerce_get_image_size_thumbnail', fn() => array( 'width' => 720, 'height' => '', 'crop' => 0 ) );
add_filter( 'woocommerce_get_image_size_gallery_thumbnail', fn() => array( 'width' => 160, 'height' => '', 'crop' => 0 ) );

/**
 * هر قطعه تک است: کالای موجودی که «مدیریت موجودی» ندارد، موقع ذخیره موجودی ۱ می‌گیرد
 * تا بعد از فروش خودکار ناموجود شود. اگر چند عدد دارید، تعداد را در بخش «موجودی» بنویسید.
 */
add_action( 'woocommerce_admin_process_product_object', function ( WC_Product $product ) {
	if ( $product->is_type( 'simple' ) && ! $product->get_manage_stock() && 'instock' === $product->get_stock_status() ) {
		$product->set_manage_stock( true );
		$product->set_stock_quantity( 1 );
	}
}, 20 );

/** رقم‌های فارسی و عربی را لاتین می‌کند. */
function classicnav_en_digits( $text ) {
	$en = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
	$text = str_replace( array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ), $en, (string) $text );
	return str_replace( array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' ), $en, $text );
}

/** فیلترهای انتخاب‌شده در نشانی صفحه. */
function classicnav_catalog_filters() {
	// phpcs:disable WordPress.Security.NonceVerification -- فقط خواندن فیلتر از نشانی.
	$text  = fn( $key ) => isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
	// phpcs:enable
	$price = fn( $key ) => (int) preg_replace( '/\D/', '', classicnav_en_digits( $text( $key ) ) );
	return array(
		'era'   => $text( 'cn_era' ),
		'ruler' => $text( 'cn_ruler' ),
		'min'   => $price( 'cn_min' ),
		'max'   => $price( 'cn_max' ),
	);
}

/** مقدارهای موجود یک فیلد (دوره یا شاه) در کالاهای منتشرشده. */
function classicnav_meta_values( $key ) {
	global $wpdb;
	return $wpdb->get_col( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		"SELECT pm.meta_value FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
		WHERE pm.meta_key = %s AND pm.meta_value <> '' AND p.post_type = 'product' AND p.post_status = 'publish'
		GROUP BY pm.meta_value ORDER BY MIN(p.ID)",
		$key
	) );
}

add_action( 'woocommerce_product_query', function ( $query ) {
	$f    = classicnav_catalog_filters();
	$meta = (array) $query->get( 'meta_query' );
	if ( $f['era'] ) {
		$meta[] = array( 'key' => '_cn_era', 'value' => $f['era'] );
	}
	if ( $f['ruler'] ) {
		$meta[] = array( 'key' => '_cn_ruler', 'value' => $f['ruler'] );
	}
	if ( $f['min'] || $f['max'] ) {
		// کالای «استعلام قیمت» در بازه‌ی قیمت نمی‌آید.
		$meta[] = array( 'key' => '_price', 'value' => max( 1, $f['min'] ), 'compare' => '>=', 'type' => 'NUMERIC' );
		if ( $f['max'] ) {
			$meta[] = array( 'key' => '_price', 'value' => $f['max'], 'compare' => '<=', 'type' => 'NUMERIC' );
		}
	}
	$query->set( 'meta_query', $meta );
} );

/** متن را برای مقایسه یک‌دست می‌کند: بدون فاصله و نیم‌فاصله، با حروف و رقم‌های فارسی. */
function classicnav_search_key( $text ) {
	$text = classicnav_fa_digits( classicnav_en_digits( $text ) );
	return str_replace( array( ' ', "\u{200C}", 'ي', 'ك', 'ۀ', 'ٔ' ), array( '', '', 'ی', 'ک', 'ه', '' ), $text );
}

/** جست‌وجوی ویترین علاوه بر نام و متن، دوره، شاه، سال، سریال و کد کالا را هم می‌گردد. */
add_filter( 'posts_search', function ( $sql, $query ) {
	if ( is_admin() || ! $query->is_main_query() || 'product' !== $query->get( 'post_type' ) || '' === trim( (string) $query->get( 's' ) ) ) {
		return $sql;
	}
	global $wpdb;
	$clean = function ( $column ) {
		foreach ( array( ' ' => '', "\u{200C}" => '', 'ٔ' => '', 'ۀ' => 'ه', 'ي' => 'ی', 'ك' => 'ک' ) as $from => $to ) {
			$column = "REPLACE({$column}, '{$from}', '{$to}')";
		}
		return $column;
	};
	$keys  = "'_cn_era','_cn_ruler','_cn_year','_cn_serial','_cn_story_title','_sku'";
	$parts = array();
	foreach ( preg_split( '/\s+/u', trim( (string) $query->get( 's' ) ), 8, PREG_SPLIT_NO_EMPTY ) as $word ) {
		$word = classicnav_search_key( $word );
		if ( '' === $word ) {
			continue;
		}
		// کد کالا رقم لاتین دارد و بقیه‌ی متن‌ها رقم فارسی.
		$or = array();
		foreach ( array_unique( array( $word, classicnav_en_digits( $word ) ) ) as $form ) {
			$like = '%' . $wpdb->esc_like( $form ) . '%';
			foreach ( array( 'post_title', 'post_excerpt', 'post_content' ) as $column ) {
				$or[] = $wpdb->prepare( $clean( "{$wpdb->posts}.{$column}" ) . ' LIKE %s', $like ); // phpcs:ignore WordPress.DB.PreparedSQL
			}
			$or[] = $wpdb->prepare( "EXISTS (SELECT 1 FROM {$wpdb->postmeta} cnm WHERE cnm.post_id = {$wpdb->posts}.ID AND cnm.meta_key IN ({$keys}) AND " . $clean( 'cnm.meta_value' ) . ' LIKE %s)', $like ); // phpcs:ignore WordPress.DB.PreparedSQL
		}
		$parts[] = '(' . implode( ' OR ', $or ) . ')';
	}
	return $parts ? ' AND ' . implode( ' AND ', $parts ) . ' ' : $sql;
}, 20, 2 );
