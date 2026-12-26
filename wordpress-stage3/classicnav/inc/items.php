<?php
/**
 * کالا به همان شکلی که طرح سایت لازم دارد. هر صفحه فقط کالاهای خودش را می‌خواند و قیمت، موجودی و وضعیت خرید
 * هر بار از خود کالا می‌آید، نه از فهرست نگه‌داشته‌شده.
 */

defined( 'ABSPATH' ) || exit;

/** کد کالا در نشانی‌ها، سبد و علاقه‌مندی‌ها: شناسه‌ی کالا (SKU) با حرف کوچک. */
function classicnav_code( WC_Product $product ): string {
	$sku = $product->get_sku();
	return $sku ? strtolower( $sku ) : 'cn-' . $product->get_id();
}

/** دسته‌ی اصلی کالا: پایین‌ترین دسته‌ای که در آن است. */
function classicnav_item_term( array $item ): ?WP_Term {
	$product = function_exists( 'cns_product_categories' ) ? wc_get_product( $item['pid'] ) : null;
	return $product ? ( cns_product_categories( $product )[0] ?? null ) : null;
}

/** آیا کالا دو رو دارد؟ (سکه، اسکناس، مدال) در بقیه «رو» و «پشت» معنی ندارد. */
function classicnav_two_sided( WC_Product $product ): bool {
	if ( ! function_exists( 'cns_product_categories' ) ) {
		return true;
	}
	$terms = cns_product_categories( $product );
	foreach ( $terms as $term ) {
		$top = get_ancestors( $term->term_id, 'product_cat', 'taxonomy' );
		$top = $top ? get_term( end( $top ), 'product_cat' ) : $term;
		if ( in_array( cns_category_key( $top ), array( 'coin', 'banknote', 'medal' ), true ) ) {
			return true;
		}
	}
	return ! $terms;
}

/** عکس‌های کالا: عکس محصول و بعد گالری. */
function classicnav_item_photos( WC_Product $product ) {
	$ids    = array_values( array_unique( array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) ) ) );
	$names  = array_map( 'trim', explode( '|', (string) $product->get_meta( '_cn_photo_labels' ) ) );
	$sides  = classicnav_two_sided( $product ) ? array( 'رو', 'پشت' ) : array();
	$photos = array();
	foreach ( $ids as $i => $id ) {
		$full = wp_get_attachment_image_url( $id, 'full' );
		if ( ! $full ) {
			continue;
		}
		$label    = ! empty( $names[ $i ] ) ? $names[ $i ] : ( $sides[ $i ] ?? 'عکس ' . classicnav_fa_digits( $i + 1 ) );
		$own      = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
		$size     = wp_get_attachment_metadata( $id );
		$original = wp_get_original_image_url( $id ); // عکس بزرگ‌تر از ۲۵۶۰ پیکسل، همان‌طور که بارگذاری شده.
		$photos[] = array(
			'id'       => (int) $id,
			'src'      => $full,
			'original' => $original ? $original : $full,
			'small'    => wp_get_attachment_image_url( $id, 'classicnav-small' ),
			'srcset'   => (string) wp_get_attachment_image_srcset( $id, 'full' ),
			'label'    => $label,
			'width'    => (int) ( $size['width'] ?? 0 ) ?: 1200,
			'height'   => (int) ( $size['height'] ?? 0 ) ?: 1200,
			// متن جایگزینی که مدیر در «رسانه» نوشته، وگرنه نام عکس و کالا.
			'alt'      => $own ? $own : $label . '، ' . $product->get_name(),
		);
	}
	return $photos;
}

/** آنچه کارت، سبد و پیام‌ها لازم دارند. */
function classicnav_build_item( WC_Product $product ) {
	$meta    = fn( $key ) => trim( (string) $product->get_meta( $key ) );
	$spec    = fn( $key ) => function_exists( 'cns_spec_value' ) ? cns_spec_value( $product, $key ) : $meta( '_cn_' . $key );
	$specs   = function_exists( 'cns_product_definitions' ) ? cns_product_definitions( $product ) : array_flip( array( 'era', 'ruler', 'year', 'serial' ) );
	$term    = function_exists( 'cns_product_categories' ) ? ( cns_product_categories( $product )[0] ?? null ) : null;
	$price   = (float) $product->get_price();
	$archive = 'sold' === classicnav_status( $product ) || 'hidden' === $product->get_catalog_visibility();
	$small   = $product->get_image_id();

	// خط ریز بالای نام کالا: دوره و سال، یا در دسته‌هایی که این‌ها را ندارند، دو مشخصه‌ی اول کالا.
	$line = array( isset( $specs['era'] ) ? $spec( 'era' ) : '', isset( $specs['year'] ) ? $spec( 'year' ) : '' );
	if ( '' === implode( '', $line ) && function_exists( 'cns_product_specs' ) ) {
		$line = array_pad( array_slice( array_values( cns_product_specs( $product ) ), 0, 2 ), 2, '' );
	}

	return array(
		'pid'         => $product->get_id(),
		'id'          => classicnav_code( $product ),
		'name'        => $product->get_name(),
		'era'         => $line[0],
		'year'        => $line[1],
		'serial'      => isset( $specs['serial'] ) ? $spec( 'serial' ) : '',
		'type'        => $meta( '_cn_type' ) ? $meta( '_cn_type' ) : ( $term ? $term->name : '' ),
		'description' => trim( wp_strip_all_tags( $product->get_short_description() ) ),
		'price'       => $price > 0 ? $price : null,
		'archive'     => $archive,
		'checkout'    => ! $archive && $price > 0 && $product->is_purchasable(),
		'one'         => $product->is_sold_individually(),
		'max'         => $product->is_sold_individually() ? 1 : max( 1, (int) $product->get_stock_quantity() ),
		'image'       => (int) $small,
		'thumb'       => $small ? (string) wp_get_attachment_image_url( $small, 'classicnav-small' ) : '',
		'storyTitle'  => $meta( '_cn_story_title' ),
		'url'         => get_permalink( $product->get_id() ),
	);
}

/** آنچه فقط صفحه‌ی خود کالا و قصه‌اش لازم دارند. */
function classicnav_item_details( array $item ): array {
	$product = wc_get_product( $item['pid'] );
	$sources = array();
	foreach ( preg_split( '/\R/u', trim( (string) $product->get_meta( '_cn_sources' ) ), -1, PREG_SPLIT_NO_EMPTY ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line ) );
		$url   = array_pop( $parts );
		if ( $parts && preg_match( '#^https?://#i', $url ) ) {
			$sources[] = array( implode( ' | ', $parts ), $url );
		}
	}
	return $item + array(
		'photos'    => classicnav_item_photos( $product ),
		'photoNote' => trim( (string) $product->get_meta( '_cn_photo_note' ) ),
		'twoSided'  => classicnav_two_sided( $product ),
		'specs'     => function_exists( 'cns_spec_rows' ) ? cns_spec_rows( $product ) : array(),
		'storyText' => trim( str_replace( "\r\n", "\n", wp_strip_all_tags( $product->get_description() ) ) ),
		'sources'   => $sources,
	);
}

/** کالاهای منتشرشده با این شناسه‌ها، به همان ترتیب. */
function classicnav_items( array $ids ): array {
	return array_values( array_filter( array_map( fn( $id ) => classicnav_item( 'pid', (int) $id ), $ids ) ) );
}

/** یک کالا با شناسه‌ی وردپرس (pid) یا کد خودش (id)؛ null یعنی نیست یا منتشر نشده. */
function classicnav_item( $key, $value ) {
	static $items = array();
	if ( ! function_exists( 'wc_get_product' ) ) {
		return null;
	}
	$id = (int) $value;
	if ( 'id' === $key ) {
		$value = strtolower( (string) $value );
		$id    = '' === $value ? 0 : (int) wc_get_product_id_by_sku( $value );
		if ( ! $id && preg_match( '/^cn-(\d+)$/', $value, $m ) ) {
			$id = (int) $m[1];
		}
	}
	if ( $id <= 0 || 'product' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
		return null;
	}
	if ( ! isset( $items[ $id ] ) ) {
		$product      = wc_get_product( $id );
		$items[ $id ] = $product ? classicnav_build_item( $product ) : null;
	}
	return 'id' === $key && $items[ $id ] && $items[ $id ]['id'] !== $value ? null : $items[ $id ];
}

/** تازه‌ترین کالاهای قیمت‌دار و عکس‌دار، برای صفحه‌ی اصلی. */
function classicnav_new_items( int $count ): array {
	return classicnav_items( classicnav_find( array( 'sort' => 'new', 'priced' => true, 'photo' => true, 'per_page' => $count, 'count' => false ) )['ids'] );
}

/** کالاهای مشابه زیر صفحه‌ی کالا؛ تا در «ووکامرس › فروشگاه کلاسیک ناو» روشن نشود، خالی است. */
function classicnav_similar_items( WC_Product $product ): array {
	if ( ! function_exists( 'cns_similar' ) || 'yes' !== cns_options()['similar'] ) {
		return array();
	}
	$ids = cns_similar( $product );
	classicnav_prime( $ids );
	return classicnav_items( $ids );
}

/* ---- جست‌وجوی بالای صفحه و فهرست علاقه‌مندی‌ها: فقط همان چند کالا، وقتی باز می‌شوند. ---- */

add_action( 'wc_ajax_cn_items', function () {
	// phpcs:disable WordPress.Security.NonceVerification -- فقط خواندن کالاهای منتشرشده.
	$out = '';
	if ( isset( $_GET['ids'] ) && is_string( $_GET['ids'] ) ) {
		$items = array();
		foreach ( array_slice( array_unique( explode( ',', sanitize_text_field( wp_unslash( $_GET['ids'] ) ) ) ), 0, 200 ) as $code ) {
			$item = classicnav_item( 'id', $code );
			if ( $item ) {
				$items[ $item['pid'] ] = $item;
			}
		}
		// «اخیراً دیده‌اید» به ترتیب بازدید و با عکس بزرگ‌تر؛ علاقه‌مندی‌ها به همان ترتیب همیشگی.
		$recent = isset( $_GET['recent'] );
		if ( $recent ) {
			$items = array_slice( $items, 0, 8 );
		} else {
			ksort( $items );
		}
		foreach ( $items as $item ) {
			if ( $recent ) {
				$out .= sprintf( '<a class="recent-item" href="%s">%s<span>%s</span><small>%s</small></a>', esc_url( $item['url'] ), classicnav_thumbnail( $item, true ), esc_html( $item['name'] ), esc_html( $item['archive'] ? 'فروخته شد' : classicnav_price_label( $item ) ) );
				continue;
			}
			$out .= sprintf( '<a class="saved-item" href="%s">%s<span>%s<small>%s</small></span><i>←</i></a>', esc_url( $item['url'] ), classicnav_thumbnail( $item, true ), esc_html( $item['name'] ), esc_html( classicnav_price_label( $item ) ) );
		}
	} else {
		$query = isset( $_GET['q'] ) && is_string( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
		foreach ( classicnav_items( classicnav_find( array( 'search' => $query, 'archive' => null, 'per_page' => 5, 'count' => false ) )['ids'] ) as $item ) {
			$out .= sprintf( '<a class="search-item" href="%s"><span>%s<small>%s</small></span><strong>%s</strong></a>', esc_url( $item['url'] ), esc_html( $item['name'] ), esc_html( implode( ' · ', array_filter( array( $item['era'], $item['year'] ) ) ) ), esc_html( classicnav_price_label( $item ) ) );
		}
	}
	// phpcs:enable
	wp_send_json( array( 'html' => $out ) );
} );
