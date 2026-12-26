<?php
/**
 * جای رسیدها: پوشه‌ای بیرون از بخش عمومی هاست، که هیچ نشانی اینترنتی ندارد.
 *
 * جای پوشه خودکار پیدا می‌شود. اگر هاست ساختار دیگری دارد، در wp-config.php بنویسید:
 *   define( 'CNCR_PRIVATE_DIR', '/home/user/classicnav-private' );
 * اگر جای امنی پیدا نشود، رسید پذیرفته نمی‌شود؛ هیچ‌وقت به پوشه‌ی عمومی برنمی‌گردد.
 */

defined( 'ABSPATH' ) || exit;

const CNCR_TIME = '_cncr_receipt_time'; // زمان رسیدن رسید. رسیدهای نسخه‌ی قبل آن را ندارند.
const CNCR_REJECTED = '_cncr_rejected'; // رسیدهای پذیرفته‌نشده: فهرست [name, time, reason].
const CNCR_GONE = '_cncr_receipt_gone'; // زمان پاک شدن طبق مدت نگه‌داری.

/** پوشه‌هایی که از اینترنت دیده می‌شوند. */
function cncr_public_roots(): array {
	$up    = wp_upload_dir( null, false );
	$roots = array( ABSPATH, WP_CONTENT_DIR, $up['basedir'], (string) ( $_SERVER['DOCUMENT_ROOT'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	return array_unique( array_filter( array_map( fn( $d ) => $d ? trailingslashit( wp_normalize_path( realpath( $d ) ?: $d ) ) : '', $roots ), fn( $d ) => '' !== $d && '/' !== $d ) );
}

/** آیا این مسیر داخل بخش عمومی است، یا خودش به ریشه‌ی یک سایت می‌ماند؟ */
function cncr_is_public( string $dir ): bool {
	$real = trailingslashit( wp_normalize_path( realpath( $dir ) ?: $dir ) );
	foreach ( cncr_public_roots() as $root ) {
		if ( str_starts_with( $real, $root ) ) {
			return true;
		}
	}
	return (bool) preg_match( '#/(public_html|www|htdocs|httpdocs|public|html|web)/#i', $real );
}

/** نزدیک‌ترین پوشه‌ی بالاتر که عمومی نیست و می‌شود در آن نوشت. */
function cncr_find_private(): string {
	$dir = untrailingslashit( wp_normalize_path( realpath( ABSPATH ) ?: ABSPATH ) );
	for ( $i = 0; $i < 6; $i++ ) {
		$dir = dirname( $dir );
		if ( '/' === $dir || '.' === $dir || preg_match( '#^[A-Za-z]:/?$#', $dir ) ) {
			break;
		}
		// پوشه‌ای که صفحه‌ی index دارد، ریشه‌ی سایت دیگری است.
		$site = @file_exists( $dir . '/index.php' ) || @file_exists( $dir . '/index.html' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- open_basedir
		if ( ! $site && ! cncr_is_public( $dir ) && @is_writable( $dir ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			return $dir . '/classicnav-private';
		}
	}
	return '';
}

/** پوشه‌ی خصوصی رسیدها، یا '' اگر جای امنی نیست. */
function cncr_dir(): string {
	$saved = get_option( 'cncr_dir', '' );
	if ( $saved && ! is_dir( $saved . '/receipts' ) && ! @mkdir( $saved . '/receipts', 0700, true ) ) { // phpcs:ignore
		$saved = ''; // سایت از پشتیبان روی هاست دیگری برگشته و نشانی پوشه‌ی هاست قبلی اینجا معنا ندارد؛ جای تازه پیدا می‌شود.
	}
	$base  = defined( 'CNCR_PRIVATE_DIR' ) ? untrailingslashit( wp_normalize_path( CNCR_PRIVATE_DIR ) ) : ( $saved ? $saved : cncr_find_private() );
	if ( '' === $base || cncr_is_public( $base ) ) {
		return '';
	}
	$dir = $base . '/receipts';
	if ( ! is_dir( $dir ) && ! @mkdir( $dir, 0700, true ) ) { // phpcs:ignore
		return '';
	}
	if ( ! is_writable( $dir ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		return '';
	}
	if ( ! defined( 'CNCR_PRIVATE_DIR' ) && $saved !== $base ) {
		update_option( 'cncr_dir', $base, false ); // تا با جابه‌جا شدن چیزی، رسیدهای قبلی گم نشوند.
	}
	return $dir;
}

/** پوشه‌ی نسخه‌ی قبل، داخل uploads. */
function cncr_old_dir(): string {
	return trailingslashit( wp_upload_dir( null, false )['basedir'] ) . 'cn-receipts';
}

/** مسیر کامل رسید؛ اگر هنوز منتقل نشده باشد از پوشه‌ی قبلی. */
function cncr_path( string $name ): string {
	$name = basename( $name );
	if ( '' === $name || str_starts_with( $name, '.' ) ) {
		return '';
	}
	$dir = cncr_dir();
	foreach ( array( $dir, cncr_old_dir() ) as $place ) {
		if ( $place && is_file( $place . '/' . $name ) ) {
			return $place . '/' . $name;
		}
	}
	return '';
}

function cncr_types(): array {
	return array(
		'jpg'  => 'image/jpeg',
		'png'  => 'image/png',
		'webp' => 'image/webp',
		'heic' => 'image/heic',
		'pdf'  => 'application/pdf',
	);
}

/** نوع واقعی از روی محتوای فایل؛ نام و نوعی که مرورگر می‌گوید حساب نیست. فایل نامعتبر: ''. */
function cncr_real_type( string $file ): string {
	$head = (string) file_get_contents( $file, false, null, 0, 32 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( strlen( $head ) < 32 ) {
		return '';
	}
	if ( str_starts_with( $head, '%PDF-' ) ) {
		$tail = (string) file_get_contents( $file, false, null, max( 0, filesize( $file ) - 2048 ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return str_contains( $tail, '%%EOF' ) ? 'pdf' : '';
	}
	if ( 'ftyp' === substr( $head, 4, 4 ) ) {
		return in_array( substr( $head, 8, 4 ), array( 'heic', 'heix', 'hevc', 'heim', 'heis', 'mif1', 'msf1' ), true ) ? 'heic' : '';
	}
	$info = @getimagesize( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	$ext  = array( IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp' )[ $info[2] ?? 0 ] ?? '';
	if ( ! $ext || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 80000000 ) {
		return '';
	}
	// سرآیند درست کافی نیست؛ خود عکس هم باید باز شود.
	$open = array( 'jpg' => 'imagecreatefromjpeg', 'png' => 'imagecreatefrompng', 'webp' => 'imagecreatefromwebp' )[ $ext ];
	if ( function_exists( $open ) && $info[0] * $info[1] <= 25000000 && ! @$open( $file ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return '';
	}
	return $ext;
}

/** فایل بارگذاری‌شده را با نام تصادفی به پوشه‌ی خصوصی می‌برد. نام فایل، یا '' اگر نشد. */
function cncr_store( string $tmp, string $ext ): string {
	$dir = cncr_dir();
	if ( ! $dir ) {
		wc_get_logger()->critical( 'No private folder for receipts. Set CNCR_PRIVATE_DIR in wp-config.php.', array( 'source' => 'classicnav-card-receipt' ) );
		return '';
	}
	$name = bin2hex( random_bytes( 20 ) ) . '.' . $ext;
	if ( ! move_uploaded_file( $tmp, $dir . '/' . $name ) ) { // phpcs:ignore
		return '';
	}
	chmod( $dir . '/' . $name, 0600 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	return $name;
}

add_action( 'admin_notices', function () {
	if ( current_user_can( 'manage_options' ) && ! cncr_dir() ) {
		echo '<div class="notice notice-error"><p><strong>رسید بانکی پذیرفته نمی‌شود:</strong> پوشه‌ای بیرون از بخش عمومی هاست پیدا نشد. یک پوشه کنار <code dir="ltr">public_html</code> (نه داخل آن) بسازید و مسیرش را در wp-config.php بنویسید: <code dir="ltr">define( \'CNCR_PRIVATE_DIR\', \'/home/.../classicnav-private\' );</code></p></div>';
	}
} );
