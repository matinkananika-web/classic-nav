<?php
/**
 * کالاها به همان شکلی که طرح سایت لازم دارد. همه‌ی صفحه‌ها (ویترین، قصه‌ها، خانه، جست‌وجو) از همین فهرست ساخته می‌شوند.
 */

defined( 'ABSPATH' ) || exit;

const CLASSICNAV_ITEMS_CACHE = 'classicnav_items_22'; // با عوض شدن شکل داده، نام هم عوض می‌شود.

/** دسته‌های اصلی ویترین: نام دسته در ووکامرس → کلید فیلتر. */
function classicnav_category_keys() {
	return array(
		'سکه‌ها'     => 'coin',
		'اسکناس‌ها'  => 'banknote',
		'خطای ضرب'   => 'error',
		'مجموعه'     => 'set',
		'مدال‌ها'    => 'medal',
	);
}

/** کلید فیلتر یک دسته؛ دسته‌ای که خودتان بسازید با نامک خودش فیلتر می‌شود. */
function classicnav_category_key( WP_Term $term ) {
	return classicnav_category_keys()[ $term->name ] ?? urldecode( $term->slug );
}

/** عکس‌های کالا: عکس محصول و بعد گالری. */
function classicnav_item_photos( WC_Product $product ) {
	$ids    = array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) );
	$names  = array_map( 'trim', explode( '|', (string) $product->get_meta( '_cn_photo_labels' ) ) );
	$photos = array();
	foreach ( array_values( array_unique( $ids ) ) as $i => $id ) {
		$full = wp_get_attachment_image_url( $id, 'full' );
		if ( ! $full ) {
			continue;
		}
		$label    = ! empty( $names[ $i ] ) ? $names[ $i ] : ( array( 'رو', 'پشت' )[ $i ] ?? 'عکس ' . classicnav_fa_digits( $i + 1 ) );
		$photos[] = array(
			'src'   => $full,
			'small' => wp_get_attachment_image_url( $id, 'classicnav-small' ),
			'label' => $label,
		);
	}
	return $photos;
}

function classicnav_build_item( WC_Product $product ) {
	$meta  = fn( $key ) => trim( (string) $product->get_meta( $key ) );
	$terms = wc_get_product_terms( $product->get_id(), 'product_cat', array( 'fields' => 'all', 'orderby' => 'term_id' ) );
	// ریزترین دسته (زیردسته) دسته‌ی کالاست؛ مثل «خطای ضرب» زیر «سکه‌ها».
	usort( $terms, fn( $a, $b ) => (int) ( $b->parent > 0 ) <=> (int) ( $a->parent > 0 ) );
	$term = $terms[0] ?? null;

	$specs = array(); // [نام، مقدار، آیا ته شناسنامه بیاید (جایگاه ۱۰۰ به بالا)]
	foreach ( $product->get_attributes() as $attribute ) {
		if ( ! $attribute instanceof WC_Product_Attribute || ! $attribute->get_visible() ) {
			continue;
		}
		$values = $attribute->is_taxonomy()
			? wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) )
			: $attribute->get_options();
		if ( $values ) {
			$specs[] = array( wc_attribute_label( $attribute->get_name(), $product ), implode( '، ', $values ), $attribute->get_position() >= 100 );
		}
	}

	$sources = array();
	foreach ( preg_split( '/\R/u', $meta( '_cn_sources' ), -1, PREG_SPLIT_NO_EMPTY ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line ) );
		$url   = array_pop( $parts );
		if ( $parts && preg_match( '#^https?://#i', $url ) ) {
			$sources[] = array( implode( ' | ', $parts ), $url );
		}
	}

	$price   = (float) $product->get_price();
	$status  = classicnav_status( $product );
	$archive = 'sold' === $status || 'hidden' === $product->get_catalog_visibility();
	$sku     = $product->get_sku();
	$code    = $sku ? strtolower( $sku ) : 'cn-' . $product->get_id();
	$text    = trim( str_replace( "\r\n", "\n", wp_strip_all_tags( $product->get_description() ) ) );

	return array(
		'pid'         => $product->get_id(),
		'id'          => $code,
		'name'        => $product->get_name(),
		'era'         => $meta( '_cn_era' ),
		'ruler'       => $meta( '_cn_ruler' ),
		'year'        => $meta( '_cn_year' ),
		'serial'      => $meta( '_cn_serial' ),
		'type'        => $meta( '_cn_type' ) ? $meta( '_cn_type' ) : ( $term ? $term->name : '' ),
		'country'     => $meta( '_cn_country' ) ? $meta( '_cn_country' ) : 'ایران',
		'category'    => $term ? classicnav_category_key( $term ) : '',
		'description' => trim( wp_strip_all_tags( $product->get_short_description() ) ),
		'price'       => $price > 0 ? $price : null,
		'archive'     => $archive,
		'checkout'    => ! $archive && $price > 0 && $product->is_purchasable(),
		'one'         => $product->is_sold_individually(),
		'max'         => $product->is_sold_individually() ? 1 : max( 1, (int) $product->get_stock_quantity() ),
		'photos'      => classicnav_item_photos( $product ),
		'photoNote'   => $meta( '_cn_photo_note' ),
		'specs'       => $specs,
		'storyTitle'  => $meta( '_cn_story_title' ),
		'storyText'   => $text,
		'sources'     => $sources,
		'url'         => get_permalink( $product->get_id() ),
	);
}

/** همه‌ی کالاهای منتشرشده به ترتیب افزوده شدن. نتیجه تا تغییر بعدی کالاها نگه داشته می‌شود. */
function classicnav_items() {
	static $items = null;
	if ( null !== $items ) {
		return $items;
	}
	if ( ! function_exists( 'wc_get_products' ) ) {
		return array();
	}
	$items = get_transient( CLASSICNAV_ITEMS_CACHE );
	if ( ! is_array( $items ) ) {
		$items = array_map( 'classicnav_build_item', wc_get_products( array(
			'status'  => 'publish',
			'limit'   => -1,
			'orderby' => 'ID',
			'order'   => 'ASC',
		) ) );
		set_transient( CLASSICNAV_ITEMS_CACHE, $items, 12 * HOUR_IN_SECONDS );
	}
	return $items;
}

function classicnav_item( $key, $value ) {
	foreach ( classicnav_items() as $item ) {
		if ( $item[ $key ] === $value ) {
			return $item;
		}
	}
	return null;
}

function classicnav_forget_items() {
	delete_transient( CLASSICNAV_ITEMS_CACHE );
}
foreach ( array( 'woocommerce_new_product', 'woocommerce_update_product', 'woocommerce_product_set_stock', 'woocommerce_product_set_stock_status', 'cns_rules_changed', 'edited_product_cat', 'created_product_cat', 'delete_product_cat', 'permalink_structure_changed', 'switch_theme', 'after_switch_theme', 'edit_attachment', 'delete_attachment' ) as $classicnav_hook ) {
	add_action( $classicnav_hook, 'classicnav_forget_items' );
}
foreach ( array( 'save_post_product', 'trashed_post', 'untrashed_post', 'deleted_post' ) as $classicnav_hook ) {
	add_action( $classicnav_hook, 'classicnav_forget_items' );
}

/** فقط آنچه جست‌وجو، علاقه‌مندی‌ها و سبد در مرورگر لازم دارند. */
function classicnav_items_for_browser() {
	return array_map( function ( $item ) {
		$out          = array_intersect_key( $item, array_flip( array( 'pid', 'id', 'name', 'era', 'ruler', 'year', 'serial', 'type', 'category', 'description', 'price', 'archive', 'checkout', 'url' ) ) );
		$out['thumb'] = $item['photos'][0]['small'] ?? '';
		return $out;
	}, classicnav_items() );
}

/** فیلترهای ویترین: پنج دسته‌ی اصلی و هر دسته‌ی تازه‌ای که کالا دارد. */
function classicnav_extra_categories() {
	$known = classicnav_category_keys();
	$used  = array_column( array_filter( classicnav_items(), fn( $i ) => ! $i['archive'] ), 'category' );
	$extra = array();
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
	foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
		$key = classicnav_category_key( $term );
		if ( ! isset( $known[ $term->name ] ) && in_array( $key, $used, true ) ) {
			$extra[ $key ] = $term->name;
		}
	}
	return $extra;
}

/** گروه‌های منوی کشویی ویترین با تعداد کالا. */
function classicnav_shop_groups() {
	$shop   = classicnav_shop_url();
	$stock  = array_filter( classicnav_items(), fn( $i ) => ! $i['archive'] );
	$groups = array();
	$labels = array( 'all' => 'همه‌ی کالاها', 'coin' => 'سکه‌ها', 'banknote' => 'اسکناس‌ها', 'medal' => 'مدال‌ها', 'set' => 'مجموعه‌ها', 'error' => 'خطای ضرب' ) + classicnav_extra_categories();
	foreach ( $labels as $key => $title ) {
		$count = count( array_filter( $stock, fn( $i ) => 'all' === $key || $i['category'] === $key || ( 'coin' === $key && in_array( $i['category'], array( 'set', 'error' ), true ) ) ) );
		if ( $count ) {
			$groups[] = array(
				'title' => $title,
				'count' => $count,
				'url'   => 'all' === $key ? $shop : add_query_arg( 'category', rawurlencode( $key ), $shop ),
			);
		}
	}
	return $groups;
}
