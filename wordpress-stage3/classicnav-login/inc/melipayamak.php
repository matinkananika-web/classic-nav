<?php
/**
 * اتصال به وب‌سرویس ملی‌پیامک (خدمات اشتراکی / پترن).
 *
 * همه‌ی پیامک‌های سایت، چه کد ورود و چه خبر سفارش، فقط از cnl_mp_send() می‌روند. همان‌جا حالت ارسال، تکراری نبودن و گزارش بررسی می‌شود.
 * متن پیامک، کد ورود و مقدار متغیرها هیچ‌وقت در گزارش نوشته نمی‌شود.
 */

defined( 'ABSPATH' ) || exit;

const CNL_MP_API    = 'https://rest.payamak-panel.com/api/SendSMS/';
const CNL_MP_PAUSE  = 'cnl_mp_pause';
const CNL_MP_CREDIT = 'cnl_mp_credit';
const CNL_MP_KEEP   = 90; // روزهای نگه‌داری گزارش.

/* ---- تنظیمات ---- */

/** کلید پنل رمزشده در پایگاه داده می‌ماند تا در پشتیبان پایگاه داده خوانا نباشد. */
function cnl_seal( string $plain ): string {
	if ( '' === $plain ) {
		return '';
	}
	$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
	return 'enc1:' . base64_encode( $nonce . sodium_crypto_secretbox( $plain, $nonce, cnl_seal_key() ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
}
/** مقدار رمزنشده‌ی نسخه‌های قبل همان‌طور برمی‌گردد. اگر کلیدهای wp-config عوض شده باشند خالی برمی‌گردد و باید دوباره وارد شود. */
function cnl_open( string $stored ): string {
	if ( ! str_starts_with( $stored, 'enc1:' ) ) {
		return $stored;
	}
	$raw = (string) base64_decode( substr( $stored, 5 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	if ( strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
		return '';
	}
	return (string) sodium_crypto_secretbox_open( substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), cnl_seal_key() );
}
/** اگر مقدار عوض نشده، همان رمزشده‌ی قبلی می‌ماند تا گزارش امنیت آن را «تغییر» نشمارد. */
function cnl_reseal( string $key, string $plain ): string {
	$now = (string) ( ( (array) get_option( CNL_OPTION, array() ) )[ $key ] ?? '' );
	return str_starts_with( $now, 'enc1:' ) && cnl_open( $now ) === $plain ? $now : cnl_seal( $plain );
}
function cnl_seal_key(): string {
	return hash( 'sha256', 'cnl-seal|' . wp_salt( 'secure_auth' ), true );
}

function cnl_mp_options(): array {
	return array_merge( array(
		'mode'   => 'test',  // off، test (فقط شماره‌های آزمایشی)، live
		'phones' => array(), // شماره‌های آزمایشی، به شکل 09…
		'login'  => 'yes',
		'notify' => 'yes',
		'daily'  => 300,     // سقف پیامک کد ورود در روز برای کل سایت؛ صفر یعنی بدون سقف.
	), (array) ( cnl_settings()['mp'] ?? array() ) );
}
/** ملی‌پیامک به‌عنوان پنل سایت انتخاب شده است (شاید هنوز کامل نباشد). */
function cnl_mp_on(): bool {
	return 'melipayamak' === cnl_settings()['provider'];
}
function cnl_mp_connected(): bool {
	$s = cnl_settings();
	return cnl_mp_on() && $s['username'] && $s['password'];
}
/** حالت واقعی ارسال. تا وقتی فروشگاه در حالت آزمایشی است، «برای همه» هم فقط به شماره‌های آزمایشی می‌رود. */
function cnl_mp_mode(): string {
	if ( ! cnl_mp_connected() ) {
		return 'off';
	}
	$mode = cnl_mp_options()['mode'];
	return 'live' === $mode && function_exists( 'cns_trial' ) && cns_trial() ? 'test' : $mode;
}
/** @param string $local شماره به شکل 09… */
function cnl_mp_allowed( string $local ): bool {
	$mode = cnl_mp_mode();
	return 'live' === $mode || ( 'test' === $mode && in_array( $local, cnl_mp_options()['phones'], true ) );
}

/**
 * همه‌ی پیامک‌هایی که سایت می‌تواند بفرستد. هسته‌ی فروشگاه پیامک‌های سفارش را با همین فیلتر اضافه می‌کند.
 * هر ردیف: label، on (yes/no)، pattern (کد پترن)، body (متن پیشنهادی)، sample (مقدارهای نمونه)، main (در بخش اصلی نشان داده شود).
 */
function cnl_mp_events(): array {
	$s = cnl_settings();
	$o = cnl_mp_options();
	return (array) apply_filters( 'cnl_mp_events', array(
		'login'  => array(
			'label'   => 'کد ورود و ثبت‌نام',
			'on'      => $o['login'],
			'pattern' => $s['template'],
			'body'    => "کد تأیید شما در کلاسیک ناو: {0}\nاین کد را به کسی ندهید.",
			'sample'  => array( (string) random_int( 100000, 999999 ) ),
			'main'    => true,
			'help'    => 'اگر خاموش شود، ورود با شماره‌ی موبایل هم خاموش می‌شود.',
		),
		'notify' => array(
			'label'   => 'خبر تغییر شماره به شماره‌ی قبلی',
			'on'      => $o['notify'],
			'pattern' => $s['notify_template'],
			'body'    => 'شماره ورود حساب شما در کلاسیک ناو به شماره منتهی به {0} تغییر کرد. اگر کار شما نبود، فوری با ما تماس بگیرید.',
			'sample'  => array( '6789' ),
			'main'    => false,
		),
	) );
}

/* ---- خطاها ---- */

/** معنی کدها و کاری که باید کرد. */
function cnl_mp_message( int $code ): string {
	$list = array(
		0    => 'نام کاربری یا کلید API درست نیست.',
		2    => 'اعتبار پنل کافی نیست. پنل را شارژ کنید.',
		3    => 'سقف ارسال روزانه‌ی پنل پر شده است.',
		4    => 'سقف حجم ارسال پنل پر شده است.',
		5    => 'شماره‌ی فرستنده معتبر نیست.',
		6    => 'سامانه‌ی ملی‌پیامک در حال به‌روزرسانی است.',
		7    => 'متن کلمه‌ی فیلترشده دارد.',
		10   => 'پنل فعال نیست. با پشتیبانی ملی‌پیامک تماس بگیرید.',
		11   => 'ملی‌پیامک پیامک را نفرستاد. شاید شماره در فهرست سیاه است.',
		12   => 'مدارک پنل کامل نیست.',
		16   => 'شماره‌ی گیرنده پیدا نشد.',
		17   => 'متن پیامک خالی است.',
		18   => 'شماره‌ی گیرنده درست نیست.',
		19   => 'سقف ارسال ساعتی پنل پر شده است.',
		35   => 'ملی‌پیامک درخواست را نپذیرفت. شاید شماره در فهرست سیاه مخابرات است.',
		-1   => 'دسترسی وب‌سرویس این پنل فعال نیست.',
		-2   => 'هر بار فقط یک گیرنده مجاز است.',
		-3   => 'خط خدماتی برای این پنل تعریف نشده است.',
		-4   => 'کد پترن درست نیست یا هنوز تأیید نشده است.',
		-5   => 'تعداد متغیرهای پترن با متن پیشنهادی همین صفحه یکی نیست.',
		-6   => 'خطای داخلی ملی‌پیامک.',
		-7   => 'خط فرستنده مشکل دارد. با پشتیبانی ملی‌پیامک تماس بگیرید.',
		-10  => 'در متغیرها لینک هست و ملی‌پیامک آن را نمی‌پذیرد.',
		-108 => 'ملی‌پیامک IP هاست را به‌خاطر چند تلاش ناموفق بسته است. با پشتیبانی آن تماس بگیرید.',
		-109 => 'باید IP هاست در پنل ملی‌پیامک ثبت شود.',
		-110 => 'به‌جای رمز پنل باید «کلید API» را وارد کنید.',
		-111 => 'IP هاست در پنل ملی‌پیامک مجاز نیست. آن را در پنل ثبت کنید.',
	);
	return ( $list[ $code ] ?? 'ملی‌پیامک پیامک را نپذیرفت.' ) . " (کد $code)";
}
/** مشکل از خود حساب است و هر پیامک دیگری هم رد می‌شود. */
function cnl_mp_is_account_error( int $code ): bool {
	return in_array( $code, array( 0, 2, 10, 12, -1, -108, -109, -110, -111 ), true );
}

/**
 * بعد از خطای حساب، ارسال ۱۵ دقیقه می‌ایستد؛ چون ملی‌پیامک با تلاش‌های ناموفق پشت هم، IP هاست را می‌بندد.
 *
 * @return int کد خطایی که باعث توقف شده، یا null.
 */
function cnl_mp_paused(): ?int {
	$p = get_option( CNL_MP_PAUSE );
	return is_array( $p ) && $p['until'] > time() ? (int) $p['code'] : null;
}

/* ---- درخواست به وب‌سرویس ---- */

/**
 * @return array{value:string}|WP_Error داده‌ی خطا: code (کد ملی‌پیامک یا null)، sure (قطعاً فرستاده نشده)، retry (بعداً دوباره امتحان شود).
 */
function cnl_mp_call( string $method, array $body, int $timeout = 15 ) {
	$s = cnl_settings();
	$r = wp_remote_post( CNL_MP_API . $method, array(
		'timeout'     => $timeout,
		'redirection' => 0,
		'body'        => array( 'username' => $s['username'], 'password' => $s['password'] ) + $body,
	) );
	if ( is_wp_error( $r ) ) {
		// فقط وقتی اصلاً وصل نشده‌ایم مطمئنیم که پیامکی نرفته است.
		$sure = (bool) preg_match( '/cURL error (5|6|7|35|60):/', $r->get_error_message() );
		return new WP_Error( 'mp', $sure ? 'هاست به ملی‌پیامک وصل نشد.' : 'ملی‌پیامک به‌موقع جواب نداد. معلوم نیست پیامک رفته باشد.', array( 'code' => null, 'sure' => $sure, 'retry' => $sure ) );
	}
	$http = (int) wp_remote_retrieve_response_code( $r );
	$data = json_decode( wp_remote_retrieve_body( $r ), true, 8, JSON_BIGINT_AS_STRING );
	if ( ! is_array( $data ) ) {
		$sure = $http >= 400 && $http < 500;
		return new WP_Error( 'mp', "جواب ملی‌پیامک خوانده نشد (HTTP $http).", array( 'code' => null, 'sure' => $sure, 'retry' => false ) );
	}
	$value  = is_scalar( $data['Value'] ?? null ) ? trim( (string) $data['Value'] ) : '';
	$status = is_numeric( $data['RetStatus'] ?? null ) ? (int) $data['RetStatus'] : null;
	if ( 'GetCredit' === $method ? 1 === $status && is_numeric( $value ) : (bool) preg_match( '/^\d{5,}$/', $value ) ) {
		return array( 'value' => $value );
	}
	// کد خطا در Value می‌آید؛ RetStatus فقط وقتی معنی دارد که Value کد نباشد.
	$code = preg_match( '/^-?\d{1,4}$/', $value ) && ( '0' !== $value || null === $status || 1 === $status || 35 === $status ) ? (int) $value : ( null === $status || 1 === $status ? null : $status );
	if ( null === $code ) {
		return new WP_Error( 'mp', 'جواب ملی‌پیامک شناخته نشد.', array( 'code' => null, 'sure' => false, 'retry' => false ) );
	}
	return new WP_Error( 'mp', cnl_mp_message( $code ), array( 'code' => $code, 'sure' => true, 'retry' => cnl_mp_is_account_error( $code ) || in_array( $code, array( 3, 6, 19, -6 ), true ) ) );
}

/** اعتبار پنل؛ ده دقیقه نگه داشته می‌شود. @return string|WP_Error */
function cnl_mp_credit( bool $fresh = false ) {
	$saved = $fresh ? false : get_transient( CNL_MP_CREDIT );
	if ( is_array( $saved ) ) {
		return $saved['ok'] ? $saved['text'] : new WP_Error( 'mp', $saved['text'] );
	}
	$r = cnl_mp_call( 'GetCredit', array(), 8 );
	set_transient( CNL_MP_CREDIT, array( 'ok' => ! is_wp_error( $r ), 'text' => is_wp_error( $r ) ? $r->get_error_message() : $r['value'] ), 10 * MINUTE_IN_SECONDS );
	return is_wp_error( $r ) ? $r : $r['value'];
}

/** جداکننده‌ی متغیرها «;» است و لینک در متغیر پذیرفته نمی‌شود؛ متغیر خالی هم پترن را به هم می‌زند. */
function cnl_mp_clean_var( $value ): string {
	$value = preg_replace( '~\b(?:https?://|www\.)\S+~iu', '', (string) $value );
	$value = trim( preg_replace( '/\s+/u', ' ', str_replace( ';', '،', $value ) ) );
	return '' === $value ? '-' : $value;
}

/**
 * تنها راه فرستادن پیامک با ملی‌پیامک.
 *
 * @param string $event کلید پیامک در cnl_mp_events().
 * @param string $local شماره به شکل 09…
 * @param array  $vars  مقدار {0}، {1} و …
 * @param array  $opt   order: شماره‌ی سفارش برای گزارش؛ once: کلید یکتا، پیامک دوم با همین کلید فرستاده نمی‌شود؛
 *                      test: پیامک آزمایشی مدیر، فقط همین یک شماره و بدون توجه به حالت ارسال؛ timeout.
 * @return string|WP_Error شناسه‌ی پیامک. خطای «duplicate» یعنی قبلاً فرستاده شده.
 */
function cnl_mp_send( string $event, string $local, array $vars, array $opt = array() ) {
	$no   = fn( $text, $retry = false, $id = 'mp' ) => new WP_Error( $id, $text, array( 'code' => null, 'sure' => true, 'retry' => $retry ) );
	$row  = cnl_mp_events()[ $event ] ?? null;
	$test = ! empty( $opt['test'] );
	if ( ! $row || ! cnl_mp_connected() ) {
		return $no( 'اتصال ملی‌پیامک کامل نیست.' );
	}
	if ( ! preg_match( '/^\d+$/', (string) $row['pattern'] ) ) {
		return $no( 'کد پترن این پیامک وارد نشده است.' );
	}
	if ( ! preg_match( '/^09\d{9}$/', $local ) ) {
		return $no( 'شماره‌ی موبایل درست نیست.' );
	}
	if ( ! $test ) {
		if ( 'yes' !== $row['on'] || ! cnl_mp_allowed( $local ) ) {
			return $no( 'ارسال این پیامک به این شماره روشن نیست.' );
		}
		$paused = cnl_mp_paused();
		if ( null !== $paused ) {
			return $no( 'ارسال موقتاً متوقف است: ' . cnl_mp_message( $paused ), true );
		}
	}
	$id = cnl_mp_log_open( $event, $local, (int) ( $opt['order'] ?? 0 ), $test, (string) ( $opt['once'] ?? '' ) );
	if ( ! $id ) {
		return $no( 'این پیامک قبلاً فرستاده شده است.', false, 'duplicate' );
	}
	$r = cnl_mp_call( 'BaseServiceNumber', array(
		'text'   => implode( ';', array_map( 'cnl_mp_clean_var', $vars ) ),
		'to'     => $local,
		'bodyId' => $row['pattern'],
	), (int) ( $opt['timeout'] ?? 15 ) );
	if ( ! is_wp_error( $r ) ) {
		cnl_mp_log_close( $id, 'ok', '', $r['value'] );
		delete_option( CNL_MP_PAUSE );
		return $r['value'];
	}
	$e = $r->get_error_data();
	cnl_mp_log_close( $id, $e['sure'] ? 'fail' : 'unknown', $r->get_error_message() );
	if ( null !== $e['code'] && cnl_mp_is_account_error( $e['code'] ) ) {
		update_option( CNL_MP_PAUSE, array( 'until' => time() + 15 * MINUTE_IN_SECONDS, 'code' => $e['code'] ), true );
	}
	return $r;
}

/** چرا الان نمی‌شود به این شماره کد ورود فرستاد؛ خالی یعنی مانعی نیست. پیش از شمردن سقف‌ها بررسی می‌شود. */
function cnl_mp_login_block( string $phone ): string {
	if ( ! cnl_mp_on() ) {
		return '';
	}
	if ( ! cnl_mp_allowed( cnl_local( $phone ) ) ) {
		return 'ورود با شماره‌ی موبایل هنوز برای همه باز نشده است.';
	}
	return null !== cnl_mp_paused() ? 'سرویس پیامک موقتاً در دسترس نیست. کمی بعد دوباره امتحان کنید.' : '';
}

/* ---- گزارش و جلوگیری از تکرار ---- */

/** جدول گزارش جدا از جدول‌های ورود ساخته می‌شود تا به‌روزرسانی به شماره‌های تأییدشده دست نزند. */
function cnl_mp_install(): void {
	if ( '1' === get_option( 'cnl_sms_db' ) ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table = cnl_table( 'sms' );
	dbDelta( "CREATE TABLE $table (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		at int(10) unsigned NOT NULL,
		event varchar(20) NOT NULL,
		order_id bigint(20) unsigned NOT NULL DEFAULT 0,
		phone varchar(16) NOT NULL,
		is_test tinyint(1) unsigned NOT NULL DEFAULT 0,
		status varchar(10) NOT NULL,
		note varchar(190) NOT NULL DEFAULT '',
		ref varchar(32) NOT NULL DEFAULT '',
		once char(64) DEFAULT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY once (once),
		KEY at (at)
	) {$wpdb->get_charset_collate()};" );
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) { // phpcs:ignore WordPress.DB
		update_option( 'cnl_sms_db', '1' );
	}
}
add_action( 'plugins_loaded', 'cnl_mp_install' );
register_activation_hook( CNL_FILE, function () {
	delete_option( 'cnl_sms_db' );
	cnl_mp_install();
} );

/** پیش از ارسال ثبت می‌شود. کلید یکتای پایگاه داده نمی‌گذارد دو درخواست هم‌زمان یک پیامک را دو بار بفرستند. صفر یعنی تکراری. */
function cnl_mp_log_open( string $event, string $local, int $order_id, bool $test, string $once ): int {
	global $wpdb;
	$table = cnl_table( 'sms' );
	if ( 1 === wp_rand( 1, 50 ) ) {
		$wpdb->query( $wpdb->prepare( "DELETE FROM $table WHERE at < %d", time() - CNL_MP_KEEP * DAY_IN_SECONDS ) ); // phpcs:ignore WordPress.DB
	}
	$phone = substr( $local, 0, 4 ) . '***' . substr( $local, -4 );
	$added = '' === $once
		? $wpdb->query( $wpdb->prepare( "INSERT INTO $table (at, event, order_id, phone, is_test, status) VALUES (%d, %s, %d, %s, %d, 'open')", time(), $event, $order_id, $phone, (int) $test ) ) // phpcs:ignore WordPress.DB
		: $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO $table (at, event, order_id, phone, is_test, status, once) VALUES (%d, %s, %d, %s, %d, 'open', %s)", time(), $event, $order_id, $phone, (int) $test, cnl_hide( $once ) ) ); // phpcs:ignore WordPress.DB
	return $added ? (int) $wpdb->insert_id : 0;
}
/** کلید یکتا فقط وقتی آزاد می‌شود که مطمئنیم پیامک نرفته است. */
function cnl_mp_log_close( int $id, string $status, string $note = '', string $ref = '' ): void {
	global $wpdb;
	$data = array( 'status' => $status, 'note' => mb_substr( $note, 0, 190 ), 'ref' => substr( $ref, 0, 32 ) );
	if ( 'fail' === $status ) {
		$data['once'] = null;
	}
	$wpdb->update( cnl_table( 'sms' ), $data, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
}

/* ---- خبر به مدیر ---- */

/** افزونه‌های پیامکی دیگر که شاید همین پیامک‌ها را دوباره بفرستند. @return string[] */
function cnl_mp_rivals(): array {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	$out = array();
	foreach ( get_plugins() as $file => $data ) {
		if ( is_plugin_active( $file ) && ! str_starts_with( $file, 'classicnav-' ) && preg_match( '/sms|payamak|digits|پیامک|پیام کوتاه/iu', $file . ' ' . $data['Name'] ) ) {
			$out[] = $data['Name'];
		}
	}
	return $out;
}

add_action( 'admin_notices', function () {
	if ( ! cnl_mp_on() || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$link   = ' <a href="' . esc_url( admin_url( 'admin.php?page=cnl-melipayamak' ) ) . '">تنظیمات پیامک</a>';
	$paused = cnl_mp_paused();
	if ( null !== $paused ) {
		echo '<div class="notice notice-error"><p>' . esc_html( 'ارسال پیامک موقتاً متوقف شد: ' . cnl_mp_message( $paused ) ) . $link . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	$rivals = cnl_mp_rivals();
	if ( $rivals ) {
		echo '<div class="notice notice-warning"><p>' . esc_html( 'این افزونه‌ها هم شاید پیامک بفرستند و مشتری دو پیامک بگیرد: ' . implode( '، ', $rivals ) . '. پیامک‌های فروشگاه را همین سایت می‌فرستد؛ آن‌ها را خاموش کنید.' ) . '</p></div>';
	}
} );
