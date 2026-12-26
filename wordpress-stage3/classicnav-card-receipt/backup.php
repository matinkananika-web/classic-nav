<?php
/**
 * پشتیبان رمزگذاری‌شده از رسیدها و پایگاه داده، و انتقال رسیدهای نسخه‌ی قبل.
 *
 * فایل پشتیبان یک ZIP با رمز AES-256 است که با 7-Zip یا WinRAR هم باز می‌شود. رمزش تصادفی است، یک بار نشان داده می‌شود
 * و جایی در سایت نمی‌ماند. داخلش یک ZIP دیگر است تا نام فایل‌ها هم دیده نشود.
 */

defined( 'ABSPATH' ) || exit;

const CNCR_LAST = 'cncr_backup'; // آخرین پشتیبان سالم: file, time, count, hashes (اثر انگشت رسیدها)

/** پوشه‌ی پشتیبان‌ها، کنار پوشه‌ی رسیدها و بیرون از بخش عمومی؛ '' اگر ممکن نیست. */
function cncr_backup_dir(): string {
	$receipts = cncr_dir();
	$dir      = $receipts ? dirname( $receipts ) . '/backups' : '';
	return $dir && ( is_dir( $dir ) || @mkdir( $dir, 0700 ) ) && is_writable( $dir ) ? $dir : ''; // phpcs:ignore
}

function cncr_backup_ready(): string {
	if ( ! class_exists( 'ZipArchive' ) || ! defined( 'ZipArchive::EM_AES_256' ) || ( method_exists( 'ZipArchive', 'isEncryptionMethodSupported' ) && ! ZipArchive::isEncryptionMethodSupported( ZipArchive::EM_AES_256 ) ) ) {
		return 'افزونه‌ی zip در PHP این هاست رمزگذاری AES ندارد. از پشتیبانی هاست بخواهید php-zip را فعال یا به‌روز کند.';
	}
	return cncr_backup_dir() ? '' : 'پوشه‌ی خصوصی برای پشتیبان پیدا نشد.';
}

/** همه‌ی رسیدها: پوشه‌ی خصوصی و هرچه هنوز در پوشه‌ی عمومی نسخه‌ی قبل است. @return array<string,string> نام در پشتیبان => مسیر */
function cncr_all_receipts(): array {
	$list = array();
	foreach ( cncr_dir() ? glob( cncr_dir() . '/*' ) : array() as $f ) {
		$list[ 'receipts/' . basename( $f ) ] = $f;
	}
	foreach ( cncr_old_files() as $f ) {
		$list[ 'receipts-old/' . basename( $f ) ] = $f;
	}
	return array_filter( $list, 'is_file' );
}

/** همه‌ی جدول‌های این سایت در یک فایل SQL؛ ردیف به ردیف نوشته می‌شود تا حافظه پر نشود. */
function cncr_dump_db( string $file ): bool {
	global $wpdb;
	$out = fopen( $file, 'wb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! $out ) {
		return false;
	}
	// phpcs:disable WordPress.DB, WordPress.WP.AlternativeFunctions
	$ok     = false !== fwrite( $out, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n" );
	$tables = $wpdb->get_col( $wpdb->prepare( "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' AND TABLE_NAME LIKE %s", $wpdb->esc_like( $wpdb->prefix ) . '%' ) );
	$wpdb->query( 'SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ' );
	$wpdb->query( 'START TRANSACTION WITH CONSISTENT SNAPSHOT' ); // همه‌ی جدول‌ها از یک لحظه
	$link = $wpdb->get_var( 'SELECT CONNECTION_ID()' );
	foreach ( $tables as $t ) {
		$create = $wpdb->get_row( "SHOW CREATE TABLE `$t`", ARRAY_N );
		$ok     = $ok && $create && false !== fwrite( $out, "DROP TABLE IF EXISTS `$t`;\n{$create[1]};\n" );
		$key    = $wpdb->get_col( "SHOW KEYS FROM `$t` WHERE Key_name = 'PRIMARY'", 4 );
		$order  = $key ? ' ORDER BY `' . implode( '`,`', $key ) . '`' : '';
		$from   = 0;
		do {
			$rows = $wpdb->get_results( "SELECT * FROM `$t`$order LIMIT 500 OFFSET $from", ARRAY_N );
			$ok   = $ok && '' === $wpdb->last_error;
			$from += 500;
			foreach ( $rows as $row ) {
				$cells = array_map( fn( $v ) => null === $v ? 'NULL' : "'" . $wpdb->remove_placeholder_escape( esc_sql( $v ) ) . "'", $row );
				$ok    = $ok && false !== fwrite( $out, "INSERT INTO `$t` VALUES (" . implode( ',', $cells ) . ");\n" );
			}
		} while ( 500 === count( $rows ) );
	}
	// اگر وسط کار ارتباط قطع و دوباره وصل شده باشد، جدول‌ها دیگر از یک لحظه نیستند؛ چنین پشتیبانی پذیرفته نمی‌شود.
	$ok = $ok && $link && $wpdb->get_var( 'SELECT CONNECTION_ID()' ) === $link;
	$wpdb->query( 'COMMIT' );
	$ok = $ok && $tables && false !== fwrite( $out, "SET FOREIGN_KEY_CHECKS=1;\n-- end\n" );
	return fclose( $out ) && $ok;
	// phpcs:enable
}

/** رمز ۲۴ حرفی بدون حرف‌های شبیه هم؛ حدس زدنش عملاً ممکن نیست. */
function cncr_backup_password(): string {
	$abc = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
	$out = '';
	for ( $i = 0; $i < 24; $i++ ) {
		$out .= ( $i && 0 === $i % 6 ? '-' : '' ) . $abc[ random_int( 0, strlen( $abc ) - 1 ) ];
	}
	return $out;
}

/** @return array{file:string,password:string,count:int}|WP_Error */
function cncr_backup_make() {
	$error = cncr_backup_ready();
	if ( $error ) {
		return new WP_Error( 'cncr_backup', $error );
	}
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 600 ); // phpcs:ignore
	}
	$dir   = cncr_backup_dir();
	$id    = wp_date( 'Ymd-His' ) . '-' . bin2hex( random_bytes( 3 ) );
	$sql   = "$dir/.tmp-$id.sql";
	$inner = "$dir/.tmp-$id.zip";
	$file  = "$dir/poshtiban-$id.zip";
	$tmp   = array( $sql, $inner );
	$fail  = function ( string $why ) use ( &$tmp, $file ) {
		foreach ( array_merge( $tmp, array( $file ) ) as $f ) {
			is_file( $f ) && unlink( $f ); // phpcs:ignore
		}
		return new WP_Error( 'cncr_backup', 'پشتیبان ساخته نشد: ' . $why );
	};
	register_shutdown_function( function () use ( $tmp ) { // اگر کار نیمه‌کاره ماند، فایل بی‌رمز نماند.
		foreach ( $tmp as $f ) {
			is_file( $f ) && unlink( $f ); // phpcs:ignore
		}
	} );
	$files  = cncr_all_receipts();
	$hashes = array_map( fn( $f ) => hash_file( 'sha256', $f ), $files );
	if ( ! cncr_dump_db( $sql ) ) {
		return $fail( 'پایگاه داده خوانده نشد.' );
	}
	chmod( $sql, 0600 ); // phpcs:ignore
	$zip = new ZipArchive();
	$ok  = true === $zip->open( $inner, ZipArchive::CREATE | ZipArchive::EXCL ) && $zip->addFile( $sql, 'database.sql' );
	foreach ( $files as $name => $path ) {
		$ok = $ok && $zip->addFile( $path, $name ) && $zip->setCompressionName( $name, ZipArchive::CM_STORE );
	}
	$ok = $ok && $zip->addFromString( 'fehrest.json', wp_json_encode( array( 'site' => home_url(), 'time' => wp_date( 'c' ), 'sha256' => $hashes + array( 'database.sql' => hash_file( 'sha256', $sql ) ) ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
	if ( ! $ok || ! $zip->close() ) {
		return $fail( 'فایل فشرده نوشته نشد؛ شاید فضای هاست پر است.' );
	}
	$pass = cncr_backup_password();
	$zip  = new ZipArchive();
	$ok   = true === $zip->open( $file, ZipArchive::CREATE | ZipArchive::EXCL ) && $zip->addFile( $inner, 'poshtiban.zip' )
		&& $zip->setCompressionName( 'poshtiban.zip', ZipArchive::CM_STORE ) && $zip->setEncryptionName( 'poshtiban.zip', ZipArchive::EM_AES_256, $pass );
	if ( ! $ok || ! $zip->close() ) {
		return $fail( 'رمزگذاری انجام نشد.' );
	}
	chmod( $file, 0600 ); // phpcs:ignore
	$sum = hash_file( 'sha256', $inner );
	array_map( 'unlink', $tmp );
	// پشتیبانی که باز نشود پشتیبان نیست: همین حالا با رمز باز و با اصل مقایسه می‌شود.
	$tmp[]  = "$dir/.tmp-$id-check.zip";
	$opened = cncr_backup_open( $file, $pass, "$dir/.tmp-$id-check.zip" );
	$good   = ! is_wp_error( $opened ) && hash_file( 'sha256', "$dir/.tmp-$id-check.zip" ) === $sum;
	foreach ( $good ? $hashes : array() as $name => $hash ) {
		$good = $good && hash( 'sha256', (string) $opened->getFromName( $name ) ) === $hash;
	}
	is_wp_error( $opened ) || $opened->close();
	is_file( "$dir/.tmp-$id-check.zip" ) && unlink( "$dir/.tmp-$id-check.zip" ); // phpcs:ignore
	if ( ! $good ) {
		return $fail( 'فایل ساخته‌شده با اصل یکی نبود.' );
	}
	update_option( CNCR_LAST, array( 'file' => basename( $file ), 'time' => time(), 'count' => count( $files ), 'hashes' => array_values( array_unique( $hashes ) ) ), false );
	do_action( 'classicnav_audit', 'backup_made', array( 'note' => basename( $file ) . '، ' . count( $files ) . ' رسید' ) );
	return array( 'file' => basename( $file ), 'password' => $pass, 'count' => count( $files ) );
}

/** لایه‌ی رمزدار را در $to می‌گذارد و فهرست داخلی را برمی‌گرداند. @return ZipArchive|WP_Error */
function cncr_backup_open( string $file, string $password, string $to ) {
	$outer = new ZipArchive();
	if ( true !== $outer->open( $file, ZipArchive::RDONLY ) ) {
		return new WP_Error( 'cncr_backup', 'این فایل پشتیبان باز نشد.' );
	}
	$outer->setPassword( $password );
	$in  = $outer->getStream( 'poshtiban.zip' );
	$out = $in ? fopen( $to, 'wb' ) : false; // phpcs:ignore
	$n   = $out ? stream_copy_to_stream( $in, $out ) : 0;
	$out && fclose( $out ); // phpcs:ignore
	$in && fclose( $in ); // phpcs:ignore
	$size = (int) ( $outer->statName( 'poshtiban.zip' )['size'] ?? 0 );
	$outer->close();
	$zip = new ZipArchive();
	if ( ! $n || $n !== $size || true !== $zip->open( $to, ZipArchive::RDONLY ) ) {
		is_file( $to ) && unlink( $to ); // phpcs:ignore
		return new WP_Error( 'cncr_backup', 'رمز درست نیست یا فایل خراب است.' );
	}
	return $zip;
}

/** رسیدهای گم‌شده را فقط به پوشه‌ی خصوصی برمی‌گرداند. فایل موجود هرگز عوض نمی‌شود. @return int|WP_Error */
function cncr_backup_restore( string $name, string $password ) {
	$dir   = cncr_backup_dir();
	$place = cncr_dir();
	$file  = "$dir/" . basename( $name );
	if ( ! $dir || ! $place || ! preg_match( '/^poshtiban-[\w-]+\.zip$/', basename( $name ) ) || ! is_file( $file ) ) {
		return new WP_Error( 'cncr_backup', 'فایل پشتیبان پیدا نشد.' );
	}
	$tmp = "$dir/.tmp-" . bin2hex( random_bytes( 6 ) ) . '.zip';
	$zip = cncr_backup_open( $file, trim( $password ), $tmp );
	if ( is_wp_error( $zip ) ) {
		return $zip;
	}
	$sums = json_decode( (string) $zip->getFromName( 'fehrest.json' ), true )['sha256'] ?? array();
	$back = 0;
	foreach ( $sums as $entry => $hash ) {
		if ( ! preg_match( '#^receipts(?:-old)?/([\w.-]+)$#', $entry, $m ) || str_starts_with( $m[1], '.' ) || cncr_path( $m[1] ) ) {
			continue;
		}
		$data = $zip->getFromName( $entry );
		if ( false !== $data && hash( 'sha256', $data ) === $hash && strlen( $data ) === file_put_contents( "$place/{$m[1]}", $data ) ) { // phpcs:ignore
			chmod( "$place/{$m[1]}", 0600 ); // phpcs:ignore
			$back++;
		}
	}
	$zip->close();
	unlink( $tmp ); // phpcs:ignore
	do_action( 'classicnav_audit', 'receipt_restored', array( 'note' => basename( $name ) . "، $back رسید" ) );
	return $back;
}

/** آیا همه‌ی رسیدهای پوشه‌ی عمومی، همین‌طور که الان هستند، در آخرین پشتیبان سالم هستند؟ */
function cncr_backup_covers( array $files ): bool {
	$last = get_option( CNCR_LAST );
	if ( ! is_array( $last ) || ! cncr_backup_dir() || ! is_file( cncr_backup_dir() . '/' . $last['file'] ) ) {
		return false;
	}
	foreach ( $files as $f ) {
		if ( ! in_array( hash_file( 'sha256', $f ), $last['hashes'], true ) ) {
			return false;
		}
	}
	return true;
}

/** هر رسید اول کپی و با اثر انگشت فایل مقایسه می‌شود؛ فقط بعد از یکی بودن، نسخه‌ی پوشه‌ی عمومی برداشته می‌شود. @return int|WP_Error */
function cncr_move_old() {
	$dir = cncr_dir();
	$old = cncr_old_files();
	if ( ! $dir ) {
		return new WP_Error( 'cncr_move', 'پوشه‌ی خصوصی پیدا نشد.' );
	}
	if ( ! cncr_backup_covers( $old ) ) {
		return new WP_Error( 'cncr_move', 'اول پشتیبان بگیرید. رسیدی منتقل نشد.' );
	}
	$moved = 0;
	foreach ( $old as $from ) {
		$to = $dir . '/' . basename( $from );
		if ( ! file_exists( $to ) && ! copy( $from, $to ) ) {
			continue;
		}
		if ( hash_file( 'sha256', $from ) === hash_file( 'sha256', $to ) ) {
			chmod( $to, 0600 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$moved += unlink( $from ) ? 1 : 0; // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
	}
	do_action( 'classicnav_audit', 'receipt_moved', array( 'note' => "$moved فایل" ) );
	return $moved;
}

/* ---- کارهای صفحه‌ی «رسیدهای بانکی»؛ همه فقط برای مدیر کل ---- */

function cncr_admin_only( string $nonce ): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.', 403 );
	}
	check_admin_referer( $nonce );
}
function cncr_back( $done, string $ok ): void {
	set_transient( 'cncr_say_' . get_current_user_id(), is_wp_error( $done ) ? array( 'error', $done->get_error_message() ) : array( 'success', sprintf( $ok, (int) $done ) ), 60 );
	wp_safe_redirect( admin_url( 'admin.php?page=cncr-storage' ) );
	exit;
}

add_action( 'admin_post_cncr_backup', function () {
	cncr_admin_only( 'cncr_backup' );
	$made = cncr_backup_make();
	if ( is_wp_error( $made ) ) {
		cncr_back( $made, '' );
	}
	nocache_headers();
	header( 'Cache-Control: no-store, private, max-age=0' );
	// رمز فقط در همین پاسخ است؛ نه در نشانی، نه در پایگاه داده.
	wp_die(
		'<div dir="rtl"><h1>پشتیبان ساخته و آزمایش شد</h1><p>' . (int) $made['count'] . ' رسید و همه‌ی پایگاه داده در آن است.</p><p>رمز این فایل:</p><p><code dir="ltr" id="cncr-pass" style="font-size:18px;user-select:all">' . esc_html( $made['password'] ) . '</code></p><p><strong>همین حالا رمز را جای امنی بیرون از سایت بنویسید.</strong> دوباره نشان داده نمی‌شود و بدون آن این فایل باز نمی‌شود.</p><p><a class="button" href="' . esc_url( cncr_backup_link( $made['file'] ) ) . '">دانلود پشتیبان</a> <a href="' . esc_url( admin_url( 'admin.php?page=cncr-storage' ) ) . '">رمز را نوشتم؛ برگشت</a></p></div>',
		'پشتیبان',
		array( 'response' => 200 )
	);
} );

function cncr_backup_link( string $file ): string {
	return wp_nonce_url( admin_url( 'admin-post.php?action=cncr_backup_get&file=' . rawurlencode( $file ) ), 'cncr_backup_get' );
}
add_action( 'admin_post_cncr_backup_get', function () {
	cncr_admin_only( 'cncr_backup_get' );
	$name = basename( sanitize_text_field( wp_unslash( $_GET['file'] ?? '' ) ) );
	$path = cncr_backup_dir() . '/' . $name;
	if ( ! preg_match( '/^poshtiban-[\w-]+\.zip$/', $name ) || ! is_file( $path ) ) {
		wp_die( 'فایل پیدا نشد.', 404 );
	}
	do_action( 'classicnav_audit', 'backup_downloaded', array( 'note' => $name ) );
	while ( ob_get_level() ) {
		ob_end_clean();
	}
	nocache_headers();
	header( 'Cache-Control: no-store, private, max-age=0' );
	header( 'Content-Type: application/zip' );
	header( 'Content-Length: ' . filesize( $path ) );
	header( 'Content-Disposition: attachment; filename="' . $name . '"' );
	readfile( $path ); // phpcs:ignore
	exit;
} );
add_action( 'admin_post_cncr_backup_delete', function () {
	cncr_admin_only( 'cncr_backup_delete' );
	$name = basename( sanitize_text_field( wp_unslash( $_POST['file'] ?? '' ) ) );
	$path = cncr_backup_dir() . '/' . $name;
	$ok   = preg_match( '/^poshtiban-[\w-]+\.zip$/', $name ) && is_file( $path ) && ! empty( $_POST['sure'] ) && unlink( $path ); // phpcs:ignore
	$ok && do_action( 'classicnav_audit', 'backup_deleted', array( 'note' => $name ) );
	cncr_back( $ok ? 1 : new WP_Error( 'x', 'پاک نشد. اول تیک «مطمئنم» را بزنید.' ), 'فایل پشتیبان پاک شد.' );
} );
add_action( 'admin_post_cncr_restore', function () {
	cncr_admin_only( 'cncr_restore' );
	cncr_back( cncr_backup_restore( sanitize_text_field( wp_unslash( $_POST['file'] ?? '' ) ), sanitize_text_field( wp_unslash( $_POST['password'] ?? '' ) ) ), '%d رسید گم‌شده به پوشه‌ی خصوصی برگشت.' );
} );
add_action( 'admin_post_cncr_move', function () {
	cncr_admin_only( 'cncr_move' );
	cncr_back( empty( $_POST['saved'] ) ? new WP_Error( 'x', 'اول تیک «رمز پشتیبان را نوشته‌ام» را بزنید. رسیدی منتقل نشد.' ) : cncr_move_old(), '%d رسید به پوشه‌ی خصوصی منتقل شد.' );
} );

function cncr_backup_section(): void {
	$post = admin_url( 'admin-post.php' );
	$why  = cncr_backup_ready();
	$list = $why ? array() : array_reverse( glob( cncr_backup_dir() . '/poshtiban-*.zip' ) ?: array() );
	$old  = cncr_old_files();
	$form = function ( string $action, string $inside ) use ( $post ) {
		return '<form method="post" action="' . esc_url( $post ) . '" style="display:inline"><input type="hidden" name="action" value="' . $action . '">' . wp_nonce_field( $action, '_wpnonce', true, false ) . $inside . '</form>';
	};
	// phpcs:disable WordPress.Security.EscapeOutput -- تکه‌ها بالاتر امن شده‌اند.
	echo '<h2>پشتیبان رمزگذاری‌شده</h2><p>همه‌ی رسیدها و کل پایگاه داده (سفارش‌ها، مشتری‌ها، گزارش‌ها و تنظیمات) در یک فایل ZIP با رمز AES-256. فایل بیرون از بخش عمومی سایت می‌ماند. یک نسخه هم دانلود و جای دیگری نگه دارید.</p><p>عکس کالاها، قالب، افزونه‌ها و فایل <code dir="ltr">wp-config.php</code> در این فایل نیستند. برای برگرداندن کل سایت، پشتیبان فایل‌های هاست (سی‌پنل) هم لازم است.</p>';
	if ( $why ) {
		echo '<p><strong>' . esc_html( $why ) . '</strong></p>';
		return;
	}
	echo $form( 'cncr_backup', '<p><button class="button button-primary">ساختن پشتیبان</button></p>' );
	if ( $list ) {
		echo '<table class="widefat striped" style="max-width:900px"><tbody>';
		foreach ( $list as $f ) {
			$name = basename( $f );
			echo '<tr><td><code dir="ltr">' . esc_html( $name ) . '</code></td><td>' . esc_html( size_format( filesize( $f ) ) ) . '</td><td><a href="' . esc_url( cncr_backup_link( $name ) ) . '">دانلود</a></td><td>'
				. $form( 'cncr_backup_delete', '<input type="hidden" name="file" value="' . esc_attr( $name ) . '"><label><input type="checkbox" name="sure" value="1"> مطمئنم</label> <button class="button-link-delete button-link">پاک کردن پشتیبان</button>' ) . '</td></tr>';
		}
		echo '</tbody></table>';
		$options = implode( '', array_map( fn( $f ) => '<option>' . esc_html( basename( $f ) ) . '</option>', $list ) );
		echo '<details><summary>بازگرداندن رسیدهای گم‌شده از پشتیبان</summary><p>رسیدها فقط به پوشه‌ی خصوصی برمی‌گردند و رسیدی که هست عوض نمی‌شود. برگرداندن پایگاه داده در راهنمای نصب آمده است.</p>'
			. $form( 'cncr_restore', '<p><select name="file" aria-label="فایل پشتیبان">' . $options . '</select> <input type="text" name="password" dir="ltr" class="regular-text" autocomplete="off" placeholder="رمز پشتیبان" aria-label="رمز پشتیبان"> <button class="button">بازگرداندن رسیدها</button></p>' ) . '</details>';
	}
	if ( $old ) {
		echo '<h2>رسیدهای نسخه‌ی قبل</h2><p>' . count( $old ) . ' رسید هنوز در پوشه‌ی عمومی uploads است. انتقال، رسیدی را از بین نمی‌برد؛ فقط جایش امن می‌شود.</p>';
		echo cncr_backup_covers( $old )
			? $form( 'cncr_move', '<p><label><input type="checkbox" name="saved" value="1"> رمز پشتیبان را جای امنی نوشته‌ام</label></p><p><button class="button button-primary">انتقال به پوشه‌ی خصوصی</button></p>' )
			: '<p><strong>اول پشتیبان بسازید؛ بعد دکمه‌ی انتقال همین‌جا باز می‌شود.</strong></p>';
	}
	// phpcs:enable
}
