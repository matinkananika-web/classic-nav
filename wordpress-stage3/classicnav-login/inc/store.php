<?php
/**
 * نگه‌داری کدها، سقف درخواست‌ها و شماره‌های تأییدشده در جدول‌های خود افزونه.
 *
 * کارهای حساس با یک دستور پایگاه داده انجام می‌شوند تا دو درخواست هم‌زمان نتوانند یک کد را دو بار خرج کنند،
 * از سقف حدس رد شوند یا یک شماره را به دو حساب وصل کنند.
 */

defined( 'ABSPATH' ) || exit;

const CNL_DB = '1';

function cnl_table( string $name ): string {
	global $wpdb;
	return $wpdb->prefix . 'cnl_' . $name;
}

/** جدول‌ها هنگام فعال‌سازی و بعد از به‌روزرسانی فایل‌ها ساخته می‌شوند. */
function cnl_install(): void {
	if ( CNL_DB === get_option( 'cnl_db' ) ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$charset = $wpdb->get_charset_collate();
	dbDelta( 'CREATE TABLE ' . cnl_table( 'codes' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		slot char(64) NOT NULL,
		hash char(64) NOT NULL,
		tries tinyint(3) unsigned NOT NULL DEFAULT 0,
		expires int(10) unsigned NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY slot (slot)
	) $charset;" );
	dbDelta( 'CREATE TABLE ' . cnl_table( 'hits' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		k char(64) NOT NULL,
		at int(10) unsigned NOT NULL,
		PRIMARY KEY  (id),
		KEY k_at (k,at)
	) $charset;" );
	dbDelta( 'CREATE TABLE ' . cnl_table( 'phones' ) . " (
		phone varchar(16) NOT NULL,
		user_id bigint(20) unsigned NOT NULL,
		verified int(10) unsigned NOT NULL,
		PRIMARY KEY  (phone),
		UNIQUE KEY user_id (user_id)
	) $charset;" );

	// شماره‌های تأییدشده‌ی نسخه‌ی قبل. شماره‌ای که به بیش از یک حساب وصل باشد به هیچ‌کدام داده نمی‌شود تا مدیر بررسی کند.
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value <> ''", CNL_PHONE_META ) ); // phpcs:ignore WordPress.DB
	$count = array_count_values( array_map( fn( $r ) => $r->meta_value, $rows ) );
	foreach ( $rows as $r ) {
		if ( 1 === $count[ $r->meta_value ] && cnl_phone( $r->meta_value ) === $r->meta_value ) {
			$wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO ' . cnl_table( 'phones' ) . ' (phone, user_id, verified) VALUES (%s, %d, %d)', $r->meta_value, $r->user_id, time() ) ); // phpcs:ignore WordPress.DB
		} else {
			do_action( 'classicnav_audit', 'phone_conflict', array( 'user' => (int) $r->user_id ) );
		}
	}
	$made = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( cnl_table( 'phones' ) ) ) ); // phpcs:ignore WordPress.DB
	if ( $made ) {
		update_option( 'cnl_db', CNL_DB );
	}
}

/* ---- سقف درخواست ---- */

/** نشانی بازدیدکننده. اگر سایت پشت CDN است، نام سرآیند آن را در wp-config.php با CNL_IP_HEADER بنویسید. */
function cnl_ip(): string {
	$ip = (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( defined( 'CNL_IP_HEADER' ) ) {
		$given = trim( (string) ( $_SERVER[ 'HTTP_' . strtoupper( str_replace( '-', '_', CNL_IP_HEADER ) ) ] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$ip    = filter_var( $given, FILTER_VALIDATE_IP ) ? $given : $ip;
	}
	// یک خانه در IPv6 میلیاردها نشانی دارد؛ شبکه‌اش شمرده می‌شود.
	return str_contains( $ip, ':' ) ? bin2hex( substr( (string) inet_pton( $ip ), 0, 8 ) ) : $ip;
}

/** کلیدها درهم می‌شوند تا شماره، ایمیل و IP خوانا در جدول نماند. */
function cnl_hide( string $value ): string {
	return hash_hmac( 'sha256', $value, wp_salt( 'auth' ) );
}

function cnl_count( string $key, int $seconds ): int {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . cnl_table( 'hits' ) . ' WHERE k = %s AND at > %d', cnl_hide( $key ), time() - $seconds ) ); // phpcs:ignore WordPress.DB
}

/** یک درخواست ثبت می‌کند. اگر از یکی از سقف‌ها ([ثانیه => تعداد]) رد شود ثبت نمی‌ماند و طول همان بازه برمی‌گردد. */
function cnl_hit( string $key, array $limits ): int {
	global $wpdb;
	$wpdb->insert( cnl_table( 'hits' ), array( 'k' => cnl_hide( $key ), 'at' => time() ) ); // phpcs:ignore WordPress.DB
	$id = $wpdb->insert_id;
	foreach ( $limits as $seconds => $max ) {
		if ( cnl_count( $key, $seconds ) > $max ) {
			$wpdb->delete( cnl_table( 'hits' ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
			return $seconds;
		}
	}
	return 0;
}

function cnl_clean(): void {
	global $wpdb;
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . cnl_table( 'hits' ) . ' WHERE at < %d', time() - DAY_IN_SECONDS ) ); // phpcs:ignore WordPress.DB
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . cnl_table( 'codes' ) . ' WHERE expires < %d', time() ) ); // phpcs:ignore WordPress.DB
}

/* ---- کد یک‌بارمصرف ---- */

function cnl_slot( string $purpose, string $type, string $value, int $user_id ): string {
	return cnl_hide( "$purpose|$type|$value|$user_id" );
}
function cnl_hash( string $code, string $slot ): string {
	return hash_hmac( 'sha256', $code . '|' . $slot, wp_salt( 'auth' ) );
}

/**
 * کد تازه می‌سازد و می‌فرستد. هر کد فقط برای یک کار ($purpose)، یک گیرنده و یک حساب است و جای کد قبلی را می‌گیرد.
 *
 * @return true|WP_Error داده‌ی خطا: status و wait.
 */
function cnl_issue_code( string $purpose, string $type, string $value, int $user_id = 0 ) {
	global $wpdb;
	if ( 1 === wp_rand( 1, 50 ) ) {
		cnl_clean();
	}
	$block = 'phone' === $type ? cnl_mp_login_block( $value ) : '';
	if ( $block ) {
		return new WP_Error( 'send', $block . ( 'login' === $purpose && cnl_email_ready() ? ' با ایمیل هم می‌توانید وارد شوید.' : '' ), array( 'status' => 503 ) );
	}
	if ( cnl_hit( 'ip|' . cnl_ip(), array( HOUR_IN_SECONDS => cnl_ip_hourly(), DAY_IN_SECONDS => cnl_ip_hourly() * 4 ) ) ) {
		return new WP_Error( 'limit', 'درخواست‌ها زیاد شد. کمی بعد دوباره امتحان کنید.', array( 'status' => 429 ) );
	}
	// سقف هر شماره یا ایمیل برای همه‌ی کارها (ورود، تأیید هویت و تغییر) مشترک است.
	$over = cnl_hit( "to|$type|$value", array( CNL_RESEND => 1, HOUR_IN_SECONDS => CNL_TO_HOURLY, DAY_IN_SECONDS => CNL_TO_DAILY ) );
	if ( CNL_RESEND === $over ) {
		return new WP_Error( 'limit', 'کد قبلی تازه فرستاده شده. یک دقیقه صبر کنید.', array( 'status' => 429, 'wait' => CNL_RESEND ) );
	}
	// همان پاسخ سقف شماره داده می‌شود تا معلوم نشود این شماره یا ایمیل حساب دارد.
	$owner = $user_id ? $user_id : cnl_owner_of( $type, $value );
	if ( ! $over && $owner ) {
		$over = cnl_hit( "account|$owner", array( HOUR_IN_SECONDS => CNL_ACC_HOURLY, DAY_IN_SECONDS => CNL_ACC_DAILY ) );
	}
	if ( $over ) {
		return new WP_Error( 'limit', 'phone' === $type ? 'برای این شماره کد زیادی خواسته شده. بعداً دوباره امتحان کنید.' : 'برای این ایمیل کد زیادی خواسته شده. بعداً دوباره امتحان کنید.', array( 'status' => 429 ) );
	}

	$daily = 'phone' === $type && cnl_mp_on() ? (int) cnl_mp_options()['daily'] : 0;
	if ( $daily && cnl_hit( 'sms|all', array( DAY_IN_SECONDS => $daily ) ) ) {
		cnl_log( 'Daily login SMS cap reached' );
		return new WP_Error( 'limit', 'سرویس پیامک موقتاً در دسترس نیست. کمی بعد دوباره امتحان کنید.' . ( 'login' === $purpose && cnl_email_ready() ? ' با ایمیل هم می‌توانید وارد شوید.' : '' ), array( 'status' => 503 ) );
	}

	$code   = (string) random_int( 100000, 999999 );
	$slot   = cnl_slot( $purpose, $type, $value, $user_id );
	$stored = $wpdb->query( $wpdb->prepare( 'REPLACE INTO ' . cnl_table( 'codes' ) . ' (slot, hash, tries, expires) VALUES (%s, %s, 0, %d)', $slot, cnl_hash( $code, $slot ), time() + CNL_CODE_TTL ) ); // phpcs:ignore WordPress.DB
	$sent   = $stored ? ( 'phone' === $type ? cnl_send_sms( $value, $code ) : cnl_send_email( $value, $code ) ) : new WP_Error( 'db', 'code not stored' );
	if ( is_wp_error( $sent ) ) {
		$wpdb->delete( cnl_table( 'codes' ), array( 'slot' => $slot ) ); // phpcs:ignore WordPress.DB
		cnl_log( 'Code not sent: ' . $sent->get_error_message() );
		return new WP_Error( 'send', 'phone' === $type ? 'پیامک فرستاده نشد. کمی بعد دوباره امتحان کنید' . ( cnl_email_ready() ? ' یا با ایمیل وارد شوید.' : '.' ) : 'ایمیل فرستاده نشد. کمی بعد دوباره امتحان کنید.', array( 'status' => 502 ) );
	}
	return true;
}

/** کد را بررسی و همان لحظه باطل می‌کند. @return true|WP_Error */
function cnl_use_code( string $purpose, string $type, string $value, string $code, int $user_id = 0 ) {
	global $wpdb;
	$table = cnl_table( 'codes' );
	$slot  = cnl_slot( $purpose, $type, $value, $user_id );
	if ( cnl_count( 'bad|' . cnl_ip(), HOUR_IN_SECONDS ) >= CNL_IP_BAD ) {
		return new WP_Error( 'limit', 'کد اشتباه زیاد وارد شد. یک ساعت بعد دوباره امتحان کنید.', array( 'status' => 429 ) );
	}
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT id, hash, tries FROM $table WHERE slot = %s AND expires > %d", $slot, time() ) ); // phpcs:ignore WordPress.DB
	if ( ! $row ) {
		return new WP_Error( 'expired', 'وقت کد تمام شده. دوباره بفرستید.', array( 'status' => 400 ) );
	}
	// اول یک فرصت کم می‌شود، بعد کد مقایسه می‌شود؛ پس درخواست‌های هم‌زمان هم از سقف رد نمی‌شوند.
	$left = $wpdb->query( $wpdb->prepare( "UPDATE $table SET tries = tries + 1 WHERE id = %d AND hash = %s AND tries < %d", $row->id, $row->hash, CNL_TRIES ) ); // phpcs:ignore WordPress.DB
	if ( $left && hash_equals( $row->hash, cnl_hash( $code, $slot ) ) ) {
		$mine = $wpdb->query( $wpdb->prepare( "DELETE FROM $table WHERE id = %d AND hash = %s", $row->id, $row->hash ) ); // phpcs:ignore WordPress.DB
		return $mine ? true : new WP_Error( 'expired', 'این کد قبلاً استفاده شده. کد تازه بفرستید.', array( 'status' => 400 ) );
	}
	cnl_hit( 'bad|' . cnl_ip(), array() );
	if ( ! $left || $row->tries + 1 >= CNL_TRIES ) {
		return new WP_Error( 'tries', 'کد چند بار اشتباه وارد شد. کد تازه بفرستید.', array( 'status' => 400 ) );
	}
	return new WP_Error( 'wrong', 'کد درست نیست.', array( 'status' => 400 ) );
}

/** خطای پیامک و ایمیل در گزارش ووکامرس؛ کد، شماره و کلید پنل از متن آن پاک می‌شود. */
function cnl_log( string $message ): void {
	$s       = cnl_settings();
	$secrets = array_filter( array( $s['api_key'], $s['password'], $s['username'] ), fn( $v ) => strlen( $v ) > 3 );
	$message = str_replace( $secrets, '***', $message );
	$message = preg_replace( '/[\d۰-۹٠-٩]{4,}/u', '***', $message );
	wc_get_logger()->error( (string) $message, array( 'source' => 'classicnav-login' ) );
}

/* ---- شماره‌ی تأییدشده؛ هر شماره یک حساب، هر حساب یک شماره ---- */

function cnl_phone_of( int $user_id ): string {
	global $wpdb;
	return (string) $wpdb->get_var( $wpdb->prepare( 'SELECT phone FROM ' . cnl_table( 'phones' ) . ' WHERE user_id = %d', $user_id ) ); // phpcs:ignore WordPress.DB
}

function cnl_user_by_phone( string $phone ): ?WP_User {
	global $wpdb;
	$id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT user_id FROM ' . cnl_table( 'phones' ) . ' WHERE phone = %s', $phone ) ); // phpcs:ignore WordPress.DB
	return $id ? ( get_user_by( 'id', $id ) ?: null ) : null;
}

/** شناسه‌ی حسابی که این شماره یا ایمیل مال آن است؛ صفر یعنی هیچ‌کدام. */
function cnl_owner_of( string $type, string $value ): int {
	$user = 'phone' === $type ? cnl_user_by_phone( $value ) : get_user_by( 'email', $value );
	return $user ? $user->ID : 0;
}

/** شماره را به حساب وصل می‌کند. اگر مال حساب دیگری باشد false؛ خود پایگاه داده جلوی تکرار را می‌گیرد. */
function cnl_claim_phone( int $user_id, string $phone ): bool {
	global $wpdb;
	$old   = cnl_phone_of( $user_id );
	$quiet = $wpdb->suppress_errors();
	$ok    = $old === $phone || ( $old
		? $wpdb->update( cnl_table( 'phones' ), array( 'phone' => $phone, 'verified' => time() ), array( 'user_id' => $user_id ) ) // phpcs:ignore WordPress.DB
		: $wpdb->insert( cnl_table( 'phones' ), array( 'phone' => $phone, 'user_id' => $user_id, 'verified' => time() ) ) ); // phpcs:ignore WordPress.DB
	$wpdb->suppress_errors( $quiet );
	if ( $ok ) {
		// رونوشت برای برگشت به نسخه‌ی قبلی افزونه؛ این نسخه فقط جدول را می‌خواند.
		update_user_meta( $user_id, CNL_PHONE_META, $phone );
	}
	return (bool) $ok;
}

add_action( 'deleted_user', function ( $user_id ) {
	global $wpdb;
	$wpdb->delete( cnl_table( 'phones' ), array( 'user_id' => $user_id ) ); // phpcs:ignore WordPress.DB
} );
