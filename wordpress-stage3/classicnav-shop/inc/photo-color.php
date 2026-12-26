<?php
/**
 * رنگ عکس: گوشی‌های تازه عکس را با نمایه‌ی رنگی گسترده (مثل Display P3) ذخیره می‌کنند. اگر سرور Imagick نداشته باشد، نسخه‌های
 * کوچک بدون آن نمایه ساخته می‌شوند و رنگ سکه یا اسکناس کمی کدر دیده می‌شود. این‌جا فقط چنین عکسی شناسایی و به مدیر گفته می‌شود؛
 * خود عکس دست نمی‌خورد.
 */

defined( 'ABSPATH' ) || exit;

const CNS_WIDE_COLOR = '_cns_wide_color';

/** نام نمایه‌ی رنگی فایل، یا خالی اگر ندارد یا همان sRGB معمول وب است. */
function cns_photo_profile( string $file ): string {
	$icc = '';
	$raw = is_readable( $file ) ? (string) file_get_contents( $file, false, null, 0, 2 * MB_IN_BYTES ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions -- فایل محلی.
	if ( str_starts_with( $raw, "\xFF\xD8" ) ) {
		$at  = strpos( $raw, "ICC_PROFILE\0" );
		$icc = false === $at ? '' : substr( $raw, $at + 14, 8192 );
	} elseif ( str_starts_with( $raw, "\x89PNG" ) ) {
		$at  = strpos( $raw, 'iCCP' );
		$end = false === $at ? false : strpos( $raw, "\0", $at );
		$icc = false === $end ? '' : (string) @gzuncompress( substr( $raw, $end + 2, unpack( 'N', substr( $raw, $at - 4, 4 ) )[1] - ( $end + 2 - $at - 4 ) ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- نمایه‌ی خراب یعنی بدون نمایه.
	} elseif ( 'WEBP' === substr( $raw, 8, 4 ) ) {
		$at  = strpos( $raw, 'ICCP' );
		$icc = false === $at ? '' : substr( $raw, $at + 8, 8192 );
	}
	if ( strlen( $icc ) < 132 ) {
		return '';
	}
	// جدول برچسب‌ها: نام نمایه در «desc» است، یا ASCII یا UTF-16.
	for ( $i = 0, $n = min( 100, unpack( 'N', substr( $icc, 128, 4 ) )[1] ); $i < $n; $i++ ) {
		$tag = substr( $icc, 132 + 12 * $i, 12 );
		if ( 12 === strlen( $tag ) && str_starts_with( $tag, 'desc' ) ) {
			[ , $from, $size ] = unpack( 'N2', substr( $tag, 4 ) );
			$name = trim( preg_replace( '/[^\x20-\x7E]+/', '', substr( $icc, $from + 12, min( 200, max( 0, $size - 12 ) ) ) ) );
			$name = preg_replace( '/^(?:en[A-Z]{2})+\W*/', '', $name );
			return preg_match( '/sRGB|IEC ?61966/i', $name ) ? '' : ( $name ? $name : 'ناشناس' );
		}
	}
	return '';
}

add_filter( 'wp_generate_attachment_metadata', function ( $data, $id ) {
	$file = wp_get_original_image_path( $id );
	$name = $file && ! class_exists( 'Imagick' ) ? cns_photo_profile( $file ) : '';
	$name ? update_post_meta( $id, CNS_WIDE_COLOR, $name ) : delete_post_meta( $id, CNS_WIDE_COLOR );
	return $data;
}, 10, 2 );

/** عکس‌هایی از این فهرست که رنگشان ممکن است در نسخه‌های کوچک فرق کند. @param int[] $ids */
function cns_wide_color( array $ids ): array {
	return array_values( array_filter( $ids, fn( $id ) => '' !== (string) get_post_meta( $id, CNS_WIDE_COLOR, true ) ) );
}
