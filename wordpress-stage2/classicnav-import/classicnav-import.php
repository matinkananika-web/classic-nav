<?php
/**
 * Plugin Name: انتقال یک‌باره‌ی کالاها (کلاسیک ناو)
 * Description: ۳۶ کالا، ۳۶ قصه و همه‌ی عکس‌ها را از داخل همین بسته وارد ووکامرس می‌کند؛ به هیچ سایت بیرونی وصل نمی‌شود. ابزارها › انتقال کالاها. بعد از انتقال، این افزونه را پاک کنید؛ کالاها و عکس‌ها می‌مانند.
 * Version: 1.0.0
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce, classicnav-shop
 * Author: Classic Nav
 * License: GPLv2 or later
 * Text Domain: classicnav-import
 */

defined( 'ABSPATH' ) || exit;

const CNI_SOURCE = '_cn_source_file';

function cni_data(): array {
	static $data = null;
	return $data ??= json_decode( file_get_contents( __DIR__ . '/data/products.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}

function cni_ready(): bool {
	return function_exists( 'wc_get_product' ) && function_exists( 'cns_status' );
}

/** دسته و زیردسته را پیدا می‌کند یا می‌سازد. */
function cni_category( array $path ): int {
	$parent = 0;
	foreach ( $path as $name ) {
		$found  = term_exists( $name, 'product_cat', $parent );
		$found  = $found ? $found : wp_insert_term( $name, 'product_cat', array( 'parent' => $parent ) );
		$parent = is_wp_error( $found ) ? 0 : (int) $found['term_id'];
	}
	return $parent;
}

/** عکس را از بسته به کتابخانه‌ی رسانه‌ی خود سایت می‌برد؛ عکسی که قبلاً آمده دوباره ساخته نمی‌شود. */
function cni_image( string $file, int $product_id, string $alt ) {
	$old = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => CNI_SOURCE, 'meta_value' => $file, 'fields' => 'ids', 'numberposts' => 1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	if ( $old && is_file( (string) get_attached_file( $old[0] ) ) ) {
		return $old[0];
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$from   = __DIR__ . '/data/images/' . basename( $file );
	$upload = wp_upload_bits( $file, null, file_get_contents( $from ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( $upload['error'] ) {
		return new WP_Error( 'upload', $file . ': ' . $upload['error'] );
	}
	$id = wp_insert_attachment( array(
		'post_title'     => $alt,
		'post_mime_type' => 'image/webp',
		'post_status'    => 'inherit',
	), $upload['file'], $product_id, true );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	$meta = wp_generate_attachment_metadata( $id, $upload['file'] );
	// عکس کوچک کارت‌ها همان فایل سایت فعلی باشد، نه نسخه‌ی دوباره فشرده‌شده.
	$small = __DIR__ . '/data/images/' . str_replace( '.webp', '-small.webp', basename( $file ) );
	if ( isset( $meta['sizes']['classicnav-small'] ) && is_file( $small ) ) {
		[ $w, $h ] = getimagesize( $small );
		$name      = str_replace( '.webp', '-small.webp', basename( $upload['file'] ) );
		if ( copy( $small, dirname( $upload['file'] ) . '/' . $name ) ) {
			$meta['sizes']['classicnav-small'] = array_merge( $meta['sizes']['classicnav-small'], array( 'file' => $name, 'width' => $w, 'height' => $h, 'filesize' => filesize( $small ) ) );
		}
	}
	wp_update_attachment_metadata( $id, $meta );
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	update_post_meta( $id, CNI_SOURCE, $file );
	return $id;
}

/**
 * یک کالا را وارد می‌کند. کالایی که از قبل هست (با همان کد) بازنویسی نمی‌شود؛ فقط وضعیت و عکس نداشته‌اش کامل می‌شود.
 *
 * @return string|WP_Error new، done یا fixed
 */
function cni_import( array $row ) {
	$id      = wc_get_product_id_by_sku( $row['sku'] );
	$product = $id ? wc_get_product( $id ) : new WC_Product_Simple();
	$is_new  = ! $id;
	$result  = $is_new ? 'new' : 'done';

	if ( $is_new ) {
		$product->set_name( $row['name'] );
		$product->set_status( 'draft' ); // تا عکس‌ها نیایند منتشر نمی‌شود.
		$product->set_sku( $row['sku'] );
		$product->set_regular_price( $row['price'] );
		$product->set_short_description( $row['short'] );
		$product->set_description( $row['description'] );
		$product->set_category_ids( array( cni_category( $row['category'] ) ) );
		$product->set_reviews_allowed( false );
		$attributes = array();
		foreach ( $row['attributes'] as [ $label, $value, $position ] ) {
			$attribute = new WC_Product_Attribute();
			$attribute->set_name( $label );
			$attribute->set_options( array( $value ) );
			$attribute->set_position( $position );
			$attribute->set_visible( true );
			$attributes[] = $attribute;
		}
		$product->set_attributes( $attributes );
		foreach ( $row['meta'] as $key => $value ) {
			$product->update_meta_data( $key, $value );
		}
		if ( 'sold' === $row['status'] ) {
			$product->set_stock_status( 'outofstock' );
		}
	}
	if ( $is_new || ! $product->get_meta( CNS_STATUS ) ) {
		$product->update_meta_data( CNS_STATUS, $row['status'] );
		if ( 'buyable' === $row['status'] ) {
			$product->update_meta_data( CNS_STOCK_CONFIRMED, 'no' );
		}
		$product->save();
		$result = $is_new ? 'new' : 'fixed';
	}
	if ( $row['images'] && ! $product->get_image_id() ) {
		$ids = array();
		foreach ( $row['images'] as $file ) {
			$image = cni_image( $file, $product->get_id(), $row['name'] );
			if ( is_wp_error( $image ) ) {
				return $image;
			}
			$ids[] = $image;
		}
		$product->set_image_id( array_shift( $ids ) );
		$product->set_gallery_image_ids( $ids );
		$result = $is_new ? 'new' : 'fixed';
	}
	if ( $is_new || ( 'draft' === $product->get_status() && 'fixed' === $result ) ) {
		$product->set_status( 'publish' );
	}
	if ( 'done' !== $result ) {
		$product->save();
	}
	return $result;
}

/** مقایسه‌ی حرف‌به‌حرف کالاهای سایت با بسته؛ هر تفاوت یک سطر. */
function cni_check(): array {
	$problems = array();
	foreach ( cni_data() as $row ) {
		$id = wc_get_product_id_by_sku( $row['sku'] );
		$p  = $id ? wc_get_product( $id ) : null;
		if ( ! $p ) {
			$problems[] = $row['sku'] . ': وارد نشده است';
			continue;
		}
		$pairs = array(
			'نام'        => array( $row['name'], $p->get_name() ),
			'قیمت'       => array( $row['price'], $p->get_regular_price() ),
			'توضیح کوتاه' => array( $row['short'], $p->get_short_description() ),
			'قصه'        => array( $row['description'], $p->get_description() ),
			'وضعیت'      => array( $row['status'], cns_status( $p ) ),
			'کد'         => array( $row['sku'], $p->get_sku() ),
			'انتشار'     => array( 'publish', $p->get_status() ),
			'تعداد عکس'  => array( count( $row['images'] ), count( array_filter( array_merge( array( $p->get_image_id() ), $p->get_gallery_image_ids() ) ) ) ),
		);
		foreach ( $row['meta'] as $key => $value ) {
			$pairs[ $key ] = array( $value, $p->get_meta( $key ) );
		}
		$specs = array();
		foreach ( $p->get_attributes() as $a ) {
			$specs[] = array( $a->get_name(), implode( ' | ', $a->get_options() ), $a->get_position() );
		}
		$pairs['مشخصات'] = array( wp_json_encode( $row['attributes'] ), wp_json_encode( $specs ) );
		foreach ( $pairs as $label => [ $want, $have ] ) {
			if ( (string) $want !== (string) $have ) {
				$problems[] = "{$row['sku']}: {$label} فرق دارد";
			}
		}
		$home = wp_get_upload_dir()['baseurl'];
		foreach ( array_filter( array_merge( array( $p->get_image_id() ), $p->get_gallery_image_ids() ) ) as $image ) {
			if ( ! str_starts_with( (string) wp_get_attachment_url( $image ), $home ) || ! is_file( (string) get_attached_file( $image ) ) ) {
				$problems[] = "{$row['sku']}: عکس روی همین سایت نیست";
			}
		}
	}
	return $problems;
}

/* ---- صفحه‌ی مدیریت: ابزارها › انتقال کالاها ---- */

add_action( 'admin_menu', function () {
	add_management_page( 'انتقال کالاها', 'انتقال کالاها', 'manage_woocommerce', 'classicnav-import', 'cni_page' );
} );

function cni_page(): void {
	echo '<div class="wrap"><h1>انتقال کالاهای کلاسیک ناو</h1>';
	if ( ! cni_ready() ) {
		echo '<p>اول «ووکامرس» و «هسته‌ی فروشگاه (کلاسیک ناو)» را فعال کنید.</p></div>';
		return;
	}
	$error = get_transient( 'cni_error' );
	if ( $error ) {
		delete_transient( 'cni_error' );
		printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( $error ) );
	}
	$total = count( cni_data() );
	$rows  = '';
	$have  = 0;
	foreach ( cni_data() as $row ) {
		$id    = wc_get_product_id_by_sku( $row['sku'] );
		$have += $id ? 1 : 0;
		$rows .= sprintf(
			'<tr><td dir="ltr">%s</td><td>%s</td><td>%s</td><td dir="auto">%s</td><td>%s</td><td>%s</td></tr>',
			esc_html( $row['sku'] ),
			esc_html( $row['name'] ),
			esc_html( cns_statuses()[ $row['status'] ] ),
			esc_html( $row['meta']['_cn_serial'] ?? '' ),
			$row['images'] ? count( $row['images'] ) : '<strong>بدون عکس</strong>',
			$id ? '<a href="' . esc_url( get_edit_post_link( $id ) ) . '">وارد شده</a>' : '—'
		);
	}
	printf( '<p>%d کالا از %d کالا وارد شده است. کالای واردشده دوباره‌نویسی نمی‌شود.</p>', (int) $have, (int) $total );
	if ( $have ) {
		$problems = cni_check();
		echo $problems ? '<p>تفاوت با سایت فعلی (اگر خودتان کالایی را ویرایش کرده‌اید طبیعی است):</p><ul><li>' . implode( '</li><li>', array_map( 'esc_html', $problems ) ) . '</li></ul>' : '<p><strong>همه‌ی کالاها، قصه‌ها، قیمت‌ها، سریال‌ها و عکس‌ها با سایت فعلی یکی هستند.</strong></p>';
	}
	printf( '<p><a class="button button-primary" href="%s">%s</a></p>', esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cni_run' ), 'cni_run' ) ), $have ? 'ادامه یا کامل کردن انتقال' : 'شروع انتقال' );
	echo '<table class="widefat striped"><thead><tr><th>کد</th><th>نام</th><th>وضعیت</th><th>سریال</th><th>عکس</th><th>نتیجه</th></tr></thead><tbody>' . $rows . '</tbody></table></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- بالا امن شده است.
}

/** در تکه‌های حداکثر ۱۰ ثانیه‌ای کار می‌کند تا هاست‌های کند وسط کار قطعش نکنند. */
add_action( 'admin_post_cni_run', function () {
	check_admin_referer( 'cni_run' );
	if ( ! current_user_can( 'manage_woocommerce' ) || ! cni_ready() ) {
		wp_die( 'اجازه‌ی این کار را ندارید.', 403 );
	}
	$start = microtime( true );
	$from  = absint( $_GET['from'] ?? 0 );
	$data  = cni_data();
	for ( $i = $from; $i < count( $data ); $i++ ) {
		if ( $i > $from && microtime( true ) - $start > 10 ) {
			wp_safe_redirect( add_query_arg( array( 'action' => 'cni_run', 'from' => $i, '_wpnonce' => wp_create_nonce( 'cni_run' ) ), admin_url( 'admin-post.php' ) ) );
			exit;
		}
		$done = cni_import( $data[ $i ] );
		if ( is_wp_error( $done ) ) {
			set_transient( 'cni_error', $done->get_error_message(), 60 );
			break;
		}
	}
	wp_safe_redirect( admin_url( 'tools.php?page=classicnav-import' ) );
	exit;
} );
