<?php
/**
 * عکس‌ها: هر صفحه اندازه‌ی مناسب خودش را می‌گیرد و فایل اصلی فقط برای «نمای بزرگ» باز می‌شود.
 *
 * اندازه‌هایی که برای هر عکس تازه ساخته می‌شود: ۱۵۰ (پیشخوان)، ۳۰۰ (کتابخانه‌ی رسانه)، ۳۸۰×۲۹۰ (کارت‌ها)، ۷۶۸ و ۱۰۲۴
 * (صفحه‌ی کالا و قصه). اندازه‌های ۱۵۳۶، ۲۰۴۸ و سه اندازه‌ی ووکامرس در هیچ صفحه‌ای به کار نمی‌روند و ساخته نمی‌شوند.
 * فایل‌هایی که از قبل ساخته شده‌اند دست نمی‌خورند.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', function () {
	// عکس کارت‌ها، بدون برش تا هیچ اسکناسی نصف نشود.
	add_image_size( 'classicnav-small', 380, 290 );
} );

/** اندازه‌ی ووکامرس → نزدیک‌ترین اندازه‌ای که داریم؛ برای افزونه‌ها و ایمیل‌هایی که نامش را می‌برند. */
const CLASSICNAV_SAME_SIZE = array(
	'woocommerce_thumbnail'         => 'classicnav-small',
	'woocommerce_gallery_thumbnail' => 'thumbnail',
	'woocommerce_single'            => 'large',
	'1536x1536'                     => 'full',
	'2048x2048'                     => 'full',
);
add_filter( 'intermediate_image_sizes_advanced', fn( $sizes ) => array_diff_key( $sizes, CLASSICNAV_SAME_SIZE ) );
add_filter( 'image_downsize', function ( $out, $id, $size ) {
	if ( $out || ! is_string( $size ) || ! isset( CLASSICNAV_SAME_SIZE[ $size ] ) || image_get_intermediate_size( $id, $size ) ) {
		return $out;
	}
	return image_downsize( $id, CLASSICNAV_SAME_SIZE[ $size ] );
}, 10, 3 );
// ووکامرس این اندازه‌ها را هنگام باز شدن صفحه دوباره نسازد.
add_filter( 'woocommerce_resize_images', '__return_false' );
add_filter( 'woocommerce_background_image_regeneration', '__return_false' );

// عکس JPEG تازه برای کارت و صفحه به WebP ساخته می‌شود که سبک‌تر است؛ فایل اصلی همان که هست می‌ماند.
add_filter( 'image_editor_output_format', function ( $formats ) {
	if ( wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
		$formats['image/jpeg'] = 'image/webp';
	}
	return $formats;
} );

// «نمای بزرگ» نسخه‌ی ۲۵۶۰ پیکسلی را باز می‌کند؛ این یکی با کیفیت بالاتر ساخته می‌شود تا نوشته و جزئیات ریز بماند.
add_filter( 'wp_editor_set_quality', fn( $quality, $mime, $size = array() ) => max( (int) ( $size['width'] ?? 0 ), (int) ( $size['height'] ?? 0 ) ) > 2000 ? max( 92, (int) $quality ) : $quality, 10, 3 );

/** ویژگی‌های عکس بزرگ: مرورگر از میان اندازه‌ها، آنی را می‌گیرد که به صفحه می‌خورد. */
function classicnav_large_photo( array $photo ): string {
	$large = wp_get_attachment_image_url( $photo['id'], 'large' );
	return sprintf( 'src="%s" srcset="%s"', esc_url( $large ? $large : $photo['src'] ), esc_attr( $photo['srcset'] ) );
}
