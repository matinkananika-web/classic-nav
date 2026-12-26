<?php
/**
 * ستون «وضعیت» و فیلتر آن در فهرست محصولات پنل؛ کالاهای بی‌عکس و تعدادهای واردنشده هم از همین‌جا پیدا می‌شوند.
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
	if ( CNS_BUYABLE === cns_status( $product ) && ( ! $product->managing_stock() || ( $product->get_stock_quantity() > 0 && ! cns_stock_confirmed( $product ) ) ) ) {
		$lines[] = 'تعداد وارد نشده؛ خریدنی نیست';
	}
	if ( ! $product->get_image_id() ) {
		$lines[] = 'بدون عکس';
	}
	echo wp_kses( implode( '<br>', array_map( 'esc_html', $lines ) ), array( 'br' => array() ) );
}, 10, 2 );

add_action( 'admin_print_styles-edit.php', function () {
	echo '<style>.post-type-product .wp-list-table .column-cns_status{width:13ch;word-break:normal}</style>';
} );

/** کالاهای قدیمی که عدد فعلی‌شان اتفاقاً درست است، یک‌جا. */
add_filter( 'bulk_actions-edit-product', fn( $a ) => $a + array( 'cns_confirm' => 'تعداد فعلی، تعداد واقعی است' ) );
add_filter( 'handle_bulk_actions-edit-product', function ( $url, $action, $ids ) {
	if ( 'cns_confirm' === $action && current_user_can( 'edit_products' ) ) {
		$empty = 0;
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product || ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			if ( ! $product->managing_stock() ) {
				++$empty; // عددی ثبت نشده که تأیید شود.
				continue;
			}
			$product->update_meta_data( CNS_STOCK_CONFIRMED, 'yes' );
			$product->save();
		}
		$url = add_query_arg( 'cns_empty', $empty, $url );
	}
	return $url;
}, 10, 3 );
/** «ویرایش دسته‌جمعی» ووکامرس تعداد را مستقیم در پایگاه داده می‌نویسد؛ این هم وارد کردن تعداد واقعی است. */
add_action( 'woocommerce_product_bulk_edit_save', function ( WC_Product $product ) {
	if ( ! empty( $_REQUEST['change_stock'] ) && 'no' === $product->get_meta( CNS_STOCK_CONFIRMED ) && $product->managing_stock() ) { // phpcs:ignore WordPress.Security.NonceVerification -- ووکامرس nonce و دسترسی را بررسی کرده است.
		$product->update_meta_data( CNS_STOCK_CONFIRMED, 'yes' );
		$product->save();
	}
} );
add_action( 'admin_notices', function () {
	$empty = absint( $_GET['cns_empty'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( $empty && 'edit-product' === ( get_current_screen()->id ?? '' ) ) {
		echo '<div class="notice notice-warning"><p>' . esc_html( cns_fa_digits( $empty ) . ' کالا هنوز هیچ تعدادی ندارد و خریدنی نشد. آن‌ها را انتخاب کنید، از «کارهای دسته‌جمعی» گزینه‌ی «ویرایش» را بزنید، «مدیریت موجودی» را «بله» کنید و تعداد واقعی را بنویسید.' ) . '</p></div>';
	}
} );
add_filter( 'removable_query_args', fn( $args ) => array_merge( $args, array( 'cns_empty' ) ) );

add_action( 'restrict_manage_posts', function ( $type ) {
	if ( 'product' !== $type ) {
		return;
	}
	$now = sanitize_key( $_GET['cns_status'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
	echo '<select name="cns_status"><option value="">همه‌ی وضعیت‌های فروش</option>';
	foreach ( cns_statuses() + array( 'nophoto' => 'بدون عکس', 'unconfirmed' => 'تعداد وارد نشده' ) as $key => $label ) {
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
		// همان کالاهایی که ستون «وضعیت فروش» برایشان می‌نویسد «تعداد وارد نشده»: قیمت دارند، ولی عددی ندارند یا عددشان واقعی نیست.
		$meta[] = array( 'key' => CNS_STATUS, 'value' => CNS_BUYABLE );
		$meta[] = array(
			'relation' => 'OR',
			array( 'key' => '_manage_stock', 'value' => 'yes', 'compare' => '!=' ),
			array(
				array( 'key' => '_stock', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC' ),
				array( 'key' => CNS_STOCK_CONFIRMED, 'value' => 'no' ),
			),
		);
	} else {
		return;
	}
	$query->set( 'meta_query', $meta );
} );
