<?php
/**
 * ستون «وضعیت» و فیلتر آن در فهرست محصولات پنل؛ کالاهای بی‌عکس و تعدادهای تأییدنشده هم از همین‌جا پیدا می‌شوند.
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'manage_edit-product_columns', function ( $columns ) {
	$out = array();
	foreach ( $columns as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'name' === $key ) {
			$out['cns_status'] = 'وضعیت فروش';
		}
	}
	return $out;
}, 20 );

add_action( 'manage_product_posts_custom_column', function ( $column, $id ) {
	$product = 'cns_status' === $column ? wc_get_product( $id ) : null;
	if ( ! $product ) {
		return;
	}
	$lines = array( cns_statuses()[ cns_status( $product ) ] );
	if ( $product->managing_stock() && $product->get_stock_quantity() > 0 && 'yes' !== $product->get_meta( CNS_STOCK_CONFIRMED ) ) {
		$lines[] = 'تعداد تأیید نشده';
	}
	if ( ! $product->get_image_id() ) {
		$lines[] = 'بدون عکس';
	}
	echo wp_kses( implode( '<br>', array_map( 'esc_html', $lines ) ), array( 'br' => array() ) );
}, 10, 2 );

add_action( 'admin_print_styles-edit.php', function () {
	echo '<style>.post-type-product .wp-list-table .column-cns_status{width:13ch;word-break:normal}</style>';
} );

/** تأیید یک‌جای تعداد، بعد از شمردن. */
add_filter( 'bulk_actions-edit-product', fn( $a ) => $a + array( 'cns_confirm' => 'تعداد فعلی تأیید شود' ) );
add_filter( 'handle_bulk_actions-edit-product', function ( $url, $action, $ids ) {
	if ( 'cns_confirm' === $action && current_user_can( 'edit_products' ) ) {
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( $product && current_user_can( 'edit_post', $id ) && $product->managing_stock() ) {
				$product->update_meta_data( CNS_STOCK_CONFIRMED, 'yes' );
				$product->save();
			}
		}
	}
	return $url;
}, 10, 3 );

add_action( 'restrict_manage_posts', function ( $type ) {
	if ( 'product' !== $type ) {
		return;
	}
	$now = sanitize_key( $_GET['cns_status'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
	echo '<select name="cns_status"><option value="">همه‌ی وضعیت‌های فروش</option>';
	foreach ( cns_statuses() + array( 'nophoto' => 'بدون عکس', 'unconfirmed' => 'تعداد تأیید نشده' ) as $key => $label ) {
		printf( '<option value="%s"%s>%s</option>', esc_attr( $key ), selected( $now, $key, false ), esc_html( $label ) );
	}
	echo '</select>';
} );

add_action( 'pre_get_posts', function ( WP_Query $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || 'product' !== $query->get( 'post_type' ) ) {
		return;
	}
	$now  = sanitize_key( $_GET['cns_status'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
	$meta = (array) $query->get( 'meta_query' );
	if ( isset( cns_statuses()[ $now ] ) ) {
		$meta[] = array( 'key' => CNS_STATUS, 'value' => $now );
	} elseif ( 'nophoto' === $now ) {
		$meta[] = array(
			'relation' => 'OR',
			array( 'key' => '_thumbnail_id', 'compare' => 'NOT EXISTS' ),
			array( 'key' => '_thumbnail_id', 'value' => array( '', '0' ), 'compare' => 'IN' ),
		);
	} elseif ( 'unconfirmed' === $now ) {
		$meta[] = array( 'key' => '_manage_stock', 'value' => 'yes' );
		$meta[] = array( 'key' => '_stock', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC' );
		$meta[] = array(
			'relation' => 'OR',
			array( 'key' => CNS_STOCK_CONFIRMED, 'compare' => 'NOT EXISTS' ),
			array( 'key' => CNS_STOCK_CONFIRMED, 'value' => 'yes', 'compare' => '!=' ),
		);
	} else {
		return;
	}
	$query->set( 'meta_query', $meta );
} );
