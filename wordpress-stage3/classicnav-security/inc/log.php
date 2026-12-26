<?php
/**
 * ثبت فعالیت‌های حساس. رمز، کد ورود، شماره‌ی کامل و محتوای رسید هیچ‌وقت در آن نوشته نمی‌شود.
 */

defined( 'ABSPATH' ) || exit;

const CNSEC_KEEP_DAYS = 180;

function cnsec_table(): string {
	global $wpdb;
	return $wpdb->prefix . 'cnsec_log';
}

function cnsec_log_install(): void {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . cnsec_table() . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		at int(10) unsigned NOT NULL,
		event varchar(40) NOT NULL,
		actor bigint(20) unsigned NOT NULL DEFAULT 0,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		ip varchar(45) NOT NULL DEFAULT '',
		note varchar(300) NOT NULL DEFAULT '',
		PRIMARY KEY  (id),
		KEY at (at),
		KEY event_at (event,at)
	) {$wpdb->get_charset_collate()};" );
}

function cnsec_events(): array {
	return array(
		'login_ok'          => 'ورود کامل با مرحله‌ی دوم',
		'login_limited'     => 'ورود با رمز؛ فقط برای راه‌اندازی مرحله‌ی دوم',
		'login_failed'      => 'ورود ناموفق',
		'login_blocked'     => 'ورود موقتاً بسته شد',
		'staff_otp_blocked' => 'تلاش ورود کارمند با کد مشتری؛ رد شد',
		'phone_changed'     => 'شماره‌ی ورود مشتری عوض شد',
		'phone_recovered'   => 'مدیر شماره‌ی ورود مشتری را برای بازیابی عوض کرد',
		'email_changed'     => 'ایمیل ورود مشتری عوض شد',
		'phone_conflict'    => 'شماره‌ی تکراری در چند حساب؛ به هیچ‌کدام وصل نشد',
		'twofactor_changed' => 'تنظیم ورود دومرحله‌ای عوض شد',
		'password_changed'  => 'رمز عوض شد',
		'staff_email'       => 'ایمیل کارمند عوض شد',
		'role_changed'      => 'نقش کاربر عوض شد',
		'user_created'      => 'حساب کارمند ساخته شد',
		'user_deleted'      => 'حساب پاک شد',
		'order_status'      => 'وضعیت سفارش عوض شد',
		'order_deleted'     => 'سفارش پاک شد',
		'order_refunded'    => 'بازپرداخت ثبت شد',
		'stock_confirmed'   => 'موجودی سفارش تأیید شد',
		'receipt_viewed'    => 'رسید بانکی دیده شد',
		'receipt_denied'    => 'تلاش بی‌اجازه برای دیدن رسید',
		'receipt_deleted'   => 'رسید بانکی پاک شد',
		'receipt_approved'  => 'پرداخت با رسید تأیید شد',
		'payment_confirmed' => 'پرداخت بدون رسید تأیید شد',
		'payment_gateway'   => 'پرداخت در درگاه آنلاین تأیید شد',
		'payment_revoked'   => 'تأیید پرداخت پس گرفته شد',
		'payment_denied'    => 'تلاش برای پرداخت‌شده کردن سفارش بدون تأیید؛ رد شد',
		'refund_deleted'    => 'ردیف بازپرداخت پاک شد',
		'refund_updated'    => 'وضعیت یا مدرک بازپرداخت ثبت شد',
		'refund_viewed'     => 'مدرک بازپرداخت دیده شد',
		'refund_denied'     => 'تلاش بی‌اجازه برای بازپرداخت؛ رد شد',
		'deadline_extended' => 'مهلت سفارش تمدید شد',
		'login_new_device'  => 'ورود کارمند از دستگاه تازه',
		'login_backup_code' => 'ورود کارمند با کد پشتیبان',
		'recover_mode'      => 'ورود کارمند در حالت بازیابی (بدون مرحله‌ی دوم)',
		'recover_denied'    => 'بازیابی حساب مشتری رد شد؛ مدیر هویت خودش را ثابت نکرد',
		'backup_made'       => 'پشتیبان رمزگذاری‌شده ساخته شد',
		'backup_downloaded' => 'پشتیبان رمزگذاری‌شده دانلود شد',
		'backup_deleted'    => 'فایل پشتیبان پاک شد',
		'receipt_restored'  => 'رسیدها از پشتیبان برگشتند',
		'receipt_rejected'  => 'رسید پذیرفته نشد و رسید تازه خواسته شد',
		'receipt_moved'     => 'رسیدهای قبلی منتقل شد',
		'product_changed'   => 'قیمت، موجودی یا وضعیت کالا عوض شد',
		'settings_changed'  => 'تنظیم حساس عوض شد',
		'payment_case_closed' => 'رسیدگی به تراکنش آنلاین ثبت شد',
		'settings_denied'   => 'تلاش بی‌اجازه برای تغییر تنظیم پرداخت',
		'plugin_changed'    => 'افزونه یا قالب عوض شد',
	);
}

/** کارهای مالی برای همیشه می‌مانند. */
function cnsec_money_sql(): string {
	return "event IN ('receipt_approved','receipt_rejected','receipt_deleted','payment_confirmed','payment_gateway','payment_revoked','payment_denied','order_refunded','refund_deleted','refund_updated','refund_denied')";
}

function cnsec_ip(): string {
	$ip = (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( defined( 'CNL_IP_HEADER' ) ) {
		$given = trim( (string) ( $_SERVER[ 'HTTP_' . strtoupper( str_replace( '-', '_', CNL_IP_HEADER ) ) ] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$ip    = filter_var( $given, FILTER_VALIDATE_IP ) ? $given : $ip;
	}
	return $ip;
}

/** @param int $user کاربری که کار روی او انجام شده؛ خود انجام‌دهنده از نشست خوانده می‌شود. */
function cnsec_log( string $event, int $user = 0, string $note = '' ): void {
	global $wpdb;
	$quiet = $wpdb->suppress_errors(); // نبودن جدول نباید کار فروشگاه را متوقف کند.
	$wpdb->insert( cnsec_table(), array( // phpcs:ignore WordPress.DB
		'at'      => time(),
		'event'   => $event,
		'actor'   => get_current_user_id(),
		'user_id' => $user,
		'ip'      => cnsec_ip(),
		'note'    => mb_substr( wp_strip_all_tags( $note ), 0, 300 ),
	) );
	$wpdb->suppress_errors( $quiet );
}

add_action( 'cnsec_clean', function () {
	global $wpdb;
	$old = time() - CNSEC_KEEP_DAYS * DAY_IN_SECONDS;
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . cnsec_table() . ' WHERE at < %d AND NOT ' . cnsec_money_sql(), $old ) ); // phpcs:ignore WordPress.DB
	$wpdb->query( $wpdb->prepare( 'UPDATE ' . cnsec_table() . " SET ip = '' WHERE at < %d AND ip <> ''", $old ) ); // phpcs:ignore WordPress.DB -- کار مالی می‌ماند، نشانی اینترنتی نه.
} );

/* ---- رویدادها ---- */

// افزونه‌های دیگر کلاسیک ناو از همین قلاب خبر می‌دهند.
add_action( 'classicnav_audit', fn( $event, $args = array() ) => cnsec_log( (string) $event, (int) ( $args['user'] ?? 0 ), (string) ( $args['note'] ?? '' ) ), 10, 2 );

function cnsec_actor_is_staff(): bool {
	return cnsec_is_staff( wp_get_current_user() );
}

add_action( 'two_factor_user_authenticated', fn( $user ) => cnsec_log( 'login_ok', $user->ID ) );
add_action( 'wp_login', function ( $login, $user ) {
	if ( cnsec_is_staff( $user ) && ! cnsec_enrolled( $user->ID ) ) {
		cnsec_log( 'login_limited', $user->ID );
	}
}, 10, 2 );
add_action( 'wp_login_failed', function ( $name, $error = null ) {
	if ( is_wp_error( $error ) && 'cnsec_blocked' === $error->get_error_code() ) {
		return;
	}
	$user = get_user_by( 'login', $name ) ?: get_user_by( 'email', $name );
	// نام ناشناس نوشته نمی‌شود؛ گاهی کسی اشتباهی رمزش را در خانه‌ی نام کاربری می‌نویسد.
	cnsec_log( 'login_failed', $user ? $user->ID : 0, $user ? '' : 'نام کاربری ناشناس' );
}, 10, 2 );

add_action( 'after_password_reset', fn( $user ) => cnsec_log( 'password_changed', $user->ID, 'با پیوند بازیابی' ) );
add_action( 'profile_update', function ( $id, $old, $data = array() ) {
	$user = get_userdata( $id );
	if ( ! $user || ! cnsec_is_staff( $user ) ) {
		return;
	}
	if ( $user->user_email !== $old->user_email ) {
		cnsec_log( 'staff_email', $id );
	}
	if ( $user->user_pass !== $old->user_pass ) {
		cnsec_log( 'password_changed', $id );
	}
}, 10, 3 );
add_action( 'user_register', function ( $id ) {
	$user = get_userdata( $id );
	if ( cnsec_is_staff( $user ) ) {
		cnsec_log( 'user_created', $id, implode( '، ', $user->roles ) );
	}
} );
add_action( 'delete_user', fn( $id ) => cnsec_log( 'user_deleted', $id, (string) ( get_userdata( $id )->user_login ?? '' ) ) );
add_action( 'set_user_role', function ( $id, $role, $old ) {
	if ( $old && array( $role ) !== $old ) {
		cnsec_log( 'role_changed', $id, implode( '، ', $old ) . ' ← ' . $role );
	}
}, 10, 3 );
add_action( 'add_user_role', function ( $id, $role ) {
	if ( did_action( 'user_register' ) || 'customer' !== $role ) {
		cnsec_log( 'role_changed', $id, 'اضافه شد: ' . $role );
	}
}, 10, 2 );

foreach ( array( 'added_user_meta', 'updated_user_meta', 'deleted_user_meta' ) as $cnsec_hook ) {
	add_action( $cnsec_hook, function ( $meta_id, $user_id, $key ) {
		if ( in_array( $key, array( '_two_factor_enabled_providers', '_two_factor_totp_key', '_two_factor_backup_codes' ), true ) ) {
			// با هر ورود با کد پشتیبان، همان کد از فهرست برداشته می‌شود؛ آن هم ثبت می‌ماند.
			cnsec_log( 'twofactor_changed', (int) $user_id, array( '_two_factor_enabled_providers' => 'روش‌های فعال', '_two_factor_totp_key' => 'کلید برنامه‌ی کدساز', '_two_factor_backup_codes' => 'کدهای پشتیبان' )[ $key ] );
		}
	}, 10, 3 );
}
unset( $cnsec_hook );

add_action( 'woocommerce_order_status_changed', function ( $id, $from, $to ) {
	if ( $from !== $to && cnsec_actor_is_staff() ) {
		cnsec_log( 'order_status', 0, "سفارش $id: " . wc_get_order_status_name( $from ) . ' ← ' . wc_get_order_status_name( $to ) );
	}
}, 10, 3 );
add_action( 'woocommerce_before_delete_order', fn( $id ) => cnsec_log( 'order_deleted', 0, "سفارش $id برای همیشه" ) );
add_action( 'woocommerce_before_trash_order', fn( $id ) => cnsec_log( 'order_deleted', 0, "سفارش $id به زباله‌دان" ) );

add_action( 'woocommerce_before_product_object_save', function ( WC_Product $product ) {
	if ( ! $product->get_id() || ! cnsec_actor_is_staff() ) {
		return;
	}
	$old  = $product->get_data();
	$new  = $product->get_changes();
	$what = array();
	foreach ( array( 'regular_price' => 'قیمت', 'sale_price' => 'قیمت حراج', 'stock_quantity' => 'تعداد', 'status' => 'انتشار' ) as $key => $label ) {
		$before = get_post_meta( $product->get_id(), array( 'regular_price' => '_regular_price', 'sale_price' => '_sale_price', 'stock_quantity' => '_stock', 'status' => '' )[ $key ] ?: '_', true );
		$before = 'status' === $key ? get_post_status( $product->get_id() ) : $before;
		if ( array_key_exists( $key, $new ) && (string) wc_format_decimal( $before ) !== (string) wc_format_decimal( $new[ $key ] ) || 'status' === $key && isset( $new['status'] ) && $new['status'] !== $before ) {
			$what[] = "$label: " . ( '' === (string) $before ? '—' : $before ) . ' ← ' . ( '' === (string) $new[ $key ] ? '—' : $new[ $key ] );
		}
	}
	$before = (string) get_post_meta( $product->get_id(), '_cn_status', true );
	$after  = (string) $product->get_meta( '_cn_status' );
	if ( $before !== $after ) {
		$what[] = "وضعیت فروش: $before ← $after";
	}
	if ( $what ) {
		cnsec_log( 'product_changed', 0, ( $product->get_sku() ?: '#' . $product->get_id() ) . ' | ' . implode( ' | ', $what ) );
	}
}, 110 );

/** تنظیم‌های حساس؛ فقط نام خانه‌های عوض‌شده ثبت می‌شود، نه مقدارشان. */
add_action( 'updated_option', function ( $name, $old, $new ) {
	$watched = array( 'admin_email', 'new_admin_email', 'users_can_register', 'default_role', 'siteurl', 'home', 'cnl_settings', 'cns_options', 'cncr_storage', 'two_factor_enabled_providers' );
	if ( ! in_array( $name, $watched, true ) && ! preg_match( '/^woocommerce_[a-z0-9_-]+_settings$/', $name ) ) {
		return;
	}
	$keys = is_array( $old ) && is_array( $new )
		? array_keys( array_filter( $new + $old, fn( $v, $k ) => ( $old[ $k ] ?? null ) !== ( $new[ $k ] ?? null ), ARRAY_FILTER_USE_BOTH ) )
		: array();
	cnsec_log( 'settings_changed', 0, $name . ( $keys ? ': ' . implode( '، ', $keys ) : '' ) );
}, 10, 3 );

add_action( 'activated_plugin', fn( $file ) => cnsec_log( 'plugin_changed', 0, 'روشن شد: ' . dirname( $file ) ) );
add_action( 'deactivated_plugin', fn( $file ) => cnsec_log( 'plugin_changed', 0, 'خاموش شد: ' . dirname( $file ) ) );
add_action( 'deleted_plugin', fn( $file ) => cnsec_log( 'plugin_changed', 0, 'پاک شد: ' . dirname( $file ) ) );
add_action( 'switch_theme', fn( $name ) => cnsec_log( 'plugin_changed', 0, 'قالب: ' . $name ) );
add_action( 'upgrader_process_complete', fn( $u, $extra ) => cnsec_log( 'plugin_changed', 0, 'نصب یا به‌روزرسانی: ' . ( $extra['type'] ?? '' ) . ' ' . implode( '، ', array_map( 'dirname', (array) ( $extra['plugins'] ?? $extra['plugin'] ?? array() ) ) ) ), 10, 2 );
