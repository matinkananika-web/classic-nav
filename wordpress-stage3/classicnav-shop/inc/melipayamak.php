<?php
/**
 * پیامک‌های سفارش با پترن ملی‌پیامک. اتصال، حالت ارسال، گزارش و قفل تکرار در افزونه‌ی «ورود با کد» است (cnl_mp_send).
 *
 * پیامک در پایان همان درخواست فرستاده می‌شود، بعد از این‌که جواب به مرورگر رفت؛ پس ثبت سفارش معطل پنل پیامک نمی‌ماند.
 * یک کار زمان‌دار هم گذاشته می‌شود تا اگر ارسال به‌خاطر اختلال انجام نشد، بعداً دوباره امتحان شود.
 */

defined( 'ABSPATH' ) || exit;

const CNS_MP_RETRY = array( 1 => 300, 2 => 900, 3 => 3600 ); // فاصله تا تلاش بعدی، به ثانیه.

function cns_mp(): bool {
	return function_exists( 'cnl_mp_on' ) && cnl_mp_on();
}

/** متن پیشنهادی هر پترن و واژه‌هایی که به ترتیب جای {0}، {1} و … می‌نشینند. پیوند سفارش در پترن نمی‌آید، چون ملی‌پیامک لینک را در متغیر نمی‌پذیرد. */
function cns_mp_patterns(): array {
	return array(
		'placed'        => array( 'از انتخاب شما سپاسگزاریم. سفارش {0} در کلاسیک ناو ثبت شد. مبلغ: {1}. مهلت واریز و فرستادن رسید در صفحه سفارش {2} است.', array( '{شماره}', '{مبلغ}', '{مهلت}' ) ),
		'placed_online' => array( 'از انتخاب شما سپاسگزاریم. سفارش {0} در کلاسیک ناو ثبت شد و پس از پرداخت نهایی می‌شود.', array( '{شماره}' ) ),
		'paid'          => array( 'پرداخت سفارش {0} تأیید شد. از اعتماد شما به کلاسیک ناو سپاسگزاریم. فاکتور در صفحه سفارش شما آماده است.', array( '{شماره}' ) ),
		'receipt'       => array( 'رسید سفارش {0} به کلاسیک ناو رسید و در حال بررسی است. نتیجه را پیامک می‌کنیم. لطفاً دوباره واریز نکنید.', array( '{شماره}' ) ),
		'rejected'      => array( 'رسید سفارش {0} در کلاسیک ناو تأیید نشد. دلیل: {1}. لطفاً رسید درست را در صفحه سفارش بفرستید و دوباره واریز نکنید.', array( '{شماره}', '{دلیل}' ) ),
		'approved'      => array( 'رسید سفارش {0} در کلاسیک ناو تأیید شد. سپاس از همراهی شما.', array( '{شماره}' ) ),
		'remind'        => array( 'کالای سفارش {0} در کلاسیک ناو هنوز برای شما نگه داشته شده است. مهلت پرداخت {1} است. اگر واریز کرده‌اید، رسید را در صفحه سفارش بفرستید.', array( '{شماره}', '{مهلت}' ) ),
		'deadline'      => array( 'مهلت پرداخت سفارش {0} شما در کلاسیک ناو {1} است.', array( '{شماره}', '{مهلت}' ) ),
		'prep'          => array( 'سفارش {0} شما در کلاسیک ناو در حال آماده‌سازی و بسته‌بندی است.', array( '{شماره}' ) ),
		'ready'         => array( 'سفارش {0} شما در کلاسیک ناو بسته‌بندی شد و آماده ارسال است.', array( '{شماره}' ) ),
		'shipped'       => array( 'سفارش {0} شما از کلاسیک ناو ارسال شد. کد رهگیری را به‌زودی می‌فرستیم.', array( '{شماره}' ) ),
		'tracking'      => array( 'سفارش {0} شما از کلاسیک ناو ارسال شد. کد رهگیری مرسوله: {1}', array( '{شماره}', '{رهگیری}' ) ),
		'delivered'     => array( 'سفارش {0} کلاسیک ناو به دست شما رسید. امیدواریم از داشتن آن لذت ببرید.', array( '{شماره}' ) ),
		'expired'       => array( 'مهلت پرداخت سفارش {0} در کلاسیک ناو تمام شد و سفارش لغو شد. لطفاً برای آن واریزی انجام ندهید.', array( '{شماره}' ) ),
		'late'          => array( 'پرداخت سفارش {0} پس از لغو سفارش رسید و سفارش ثبت نهایی نشد. لطفاً دوباره پرداخت نکنید و برای پیگیری وجه با کلاسیک ناو تماس بگیرید.', array( '{شماره}' ) ),
		'cancelled'     => array( 'سفارش {0} شما در کلاسیک ناو لغو شد. اگر پرسشی دارید، با کمال میل پاسخگوی شما هستیم.', array( '{شماره}' ) ),
		'refunded'      => array( 'بازپرداخت سفارش {0} شما در کلاسیک ناو به مبلغ {1} ثبت شد.', array( '{شماره}', '{بازپرداخت}' ) ),
	);
}

/** @return string[] مقدار متغیرها به ترتیب پترن. */
function cns_mp_vars( WC_Order $order, string $key ): array {
	$words = cns_sms_words( $order );
	return array_map( fn( $w ) => $words[ $w ], cns_mp_patterns()[ $key ][1] );
}

/* ---- ردیف‌های صفحه‌ی «پیامک ملی‌پیامک» ---- */

add_filter( 'cnl_mp_events', function ( array $list ): array {
	$sample = array( '{شماره}' => '۱۲۳۴', '{رهگیری}' => '123456789012345678901234', '{مبلغ}' => '۱٬۵۰۰٬۰۰۰ تومان', '{مهلت}' => 'تا ۵ دی ساعت ۱۴:۳۰', '{دلیل}' => 'تصویر خوانا نیست', '{بازپرداخت}' => '۱٬۵۰۰٬۰۰۰ تومان' );
	$help   = array(
		'placed'   => 'بلافاصله بعد از ثبت سفارش کارت به کارت، برای مشتری عضو و مهمان. متن این پترن عوض شده و سه متغیر دارد؛ اگر پترن قبلی را در ملی‌پیامک ثبت کرده‌اید، پترن تازه بسازید.',
		'paid'     => 'بعد از تأیید خودکار درگاه یا تأیید رسید.',
		'tracking' => 'وقتی سفارش «ارسال شده» باشد و کد رهگیری هم ثبت شده باشد. اگر کد را بعداً اصلاح کنید، کد تازه یک بار دیگر فرستاده می‌شود.',
	);
	$out    = array();
	foreach ( cns_mp_patterns() as $key => [ $body, $words ] ) {
		$event       = cns_sms_event( $key );
		$out[ $key ] = array(
			'label'   => $event['label'],
			'on'      => $event['on'],
			'pattern' => (string) ( cns_options()['sms'][ $key ]['pattern'] ?? '' ),
			'body'    => $body,
			'sample'  => array_map( fn( $w ) => $sample[ $w ], $words ),
			'main'    => isset( $help[ $key ] ),
			'help'    => $help[ $key ] ?? '',
		);
	}
	return $list + $out;
} );

add_action( 'cnl_mp_save_events', function ( array $rows ): void {
	$options = cns_options();
	foreach ( array_intersect_key( $rows, cns_mp_patterns() ) as $key => $row ) {
		$options['sms'][ $key ] = array( 'on' => $row['on'], 'text' => cns_sms_event( $key )['text'], 'pattern' => $row['pattern'] );
	}
	// صفحه‌ی خود فروشگاه همه‌ی خبرها را لازم دارد؛ آن‌هایی که پترن ندارند همان‌طور که بودند می‌مانند.
	foreach ( array_diff_key( cns_sms_events(), $options['sms'] ) as $key => $event ) {
		$options['sms'][ $key ] = array( 'on' => cns_sms_event( $key )['on'], 'text' => $event['text'] );
	}
	update_option( CNS_OPTION, $options );
} );

/* ---- ارسال ---- */

/** کلید یکتا: ثبت سفارش یک بار برای همیشه، مرسوله یک بار برای هر کد رهگیری، بقیه یک بار در هر ورود به وضعیت. */
function cns_mp_once( WC_Order $order, string $key ): string {
	$part = match ( $key ) {
		'placed', 'placed_online' => '',
		'tracking' => (string) $order->get_meta( '_cn_tracking' ),
		default    => $order->get_meta( CNS_SINCE ) . '|' . cns_due( $order ) . '|' . $order->get_meta( '_cns_reject_reason' ) . '|' . $order->get_total_refunded(),
	};
	return "order|{$order->get_id()}|{$order->get_order_key()}|$key|$part";
}

function cns_mp_phone( WC_Order $order ): string {
	$phone = function_exists( 'cnl_phone' ) ? cnl_phone( (string) $order->get_billing_phone() ) : '';
	return $phone ? cnl_local( $phone ) : '';
}

function cns_mp_queue( WC_Order $order, string $key ): void {
	$event = cnl_mp_events()[ $key ] ?? null;
	$phone = cns_mp_phone( $order );
	if ( ! $event || 'yes' !== $event['on'] || ! $phone || 'off' === cnl_mp_mode() ) {
		return;
	}
	if ( ! cnl_mp_allowed( $phone ) ) {
		$text = $event['body'];
		foreach ( cns_mp_vars( $order, $key ) as $i => $value ) {
			$text = str_replace( '{' . $i . '}', cnl_mp_clean_var( $value ), $text );
		}
		$order->add_order_note( "پیامک آزمایشی «{$event['label']}» (فرستاده نشد):\n$text" );
		return;
	}
	if ( '' === $event['pattern'] ) {
		return; // هنوز راه نیفتاده؛ صفحه‌ی تنظیمات همین را می‌گوید.
	}
	$args = array( $order->get_id(), $key, cns_mp_once( $order, $key ), 1 );
	as_schedule_single_action( time() + CNS_MP_RETRY[1], 'cns_mp_deliver', $args, 'classicnav' );
	cns_mp_at_end( $args );
}

/** پیامک‌های همین درخواست را جمع می‌کند و بعد از بسته شدن جواب می‌فرستد. */
function cns_mp_at_end( array $args ): void {
	static $list = array();
	if ( ! $list ) {
		add_action( 'shutdown', function () use ( &$list ) {
			ignore_user_abort( true );
			$fast = false;
			foreach ( array( 'fastcgi_finish_request', 'litespeed_finish_request' ) as $finish ) {
				if ( function_exists( $finish ) && ! wp_doing_cron() ) {
					$finish();
					$fast = true;
				}
			}
			// قفل‌های سقف سفارش تا پایان درخواست می‌مانند؛ مشتری نباید برای سفارش بعدی منتظر پیامک بماند.
			global $wpdb;
			$quiet = $wpdb->suppress_errors();
			$wpdb->query( 'SELECT RELEASE_ALL_LOCKS()' ); // phpcs:ignore WordPress.DB
			$wpdb->suppress_errors( $quiet );
			foreach ( $list as $job ) {
				cns_mp_deliver( ...array_merge( $job, array( $fast ? 15 : 6 ) ) );
			}
		}, 100 );
	}
	$list[] = $args;
}

/** @param int $try شماره‌ی تلاش؛ در کار زمان‌دار، یعنی تلاش‌های قبلی به جایی نرسیده. */
function cns_mp_deliver( int $order_id, string $key, string $once, int $try, int $timeout = 0 ): void {
	$order = wc_get_order( $order_id );
	$now   = $timeout > 0; // همان لحظه، نه از کار زمان‌دار.
	if ( ! $order || ! cns_mp() ) {
		return;
	}
	// تلاش دیرتر فقط وقتی معنی دارد که خبر هنوز درست باشد؛ مثلاً سفارش در این فاصله لغو نشده باشد.
	if ( ! $now && ( cns_mp_once( $order, $key ) !== $once || ( in_array( $key, array( 'placed', 'placed_online' ), true ) && $order->has_status( array( 'cancelled', 'refunded', 'failed', 'trash' ) ) ) ) ) {
		return;
	}
	$sent  = cnl_mp_send( $key, cns_mp_phone( $order ), cns_mp_vars( $order, $key ), array( 'order' => $order_id, 'once' => $once, 'timeout' => $now ? $timeout : 15 ) );
	$label = cnl_mp_events()[ $key ]['label'] ?? $key;
	$args  = array( $order_id, $key, $once, $try );
	if ( ! is_wp_error( $sent ) ) {
		$order->add_order_note( "پیامک «{$label}» به ملی‌پیامک داده شد." );
	} elseif ( 'duplicate' !== $sent->get_error_code() ) {
		$again = $sent->get_error_data()['retry'] && ( $now || isset( CNS_MP_RETRY[ $try + 1 ] ) );
		$order->add_order_note( "پیامک «{$label}» فرستاده نشد: " . $sent->get_error_message() . ( $again ? ' کمی بعد خودکار دوباره امتحان می‌شود.' : '' ) );
		if ( $again ) {
			if ( ! $now ) {
				as_schedule_single_action( time() + CNS_MP_RETRY[ $try + 1 ], 'cns_mp_deliver', array( $order_id, $key, $once, $try + 1 ), 'classicnav' );
			}
			return; // تلاش اول در کار زمان‌داری است که از قبل گذاشته شده.
		}
		if ( 'tracking' === $key && $sent->get_error_data()['sure'] ) {
			// با ذخیره‌ی دوباره‌ی سفارش، مدیر می‌تواند همین کد را دوباره بفرستد.
			$order->delete_meta_data( '_cns_tracking_sent' );
			$order->save_meta_data();
		}
	}
	if ( $now ) {
		as_unschedule_action( 'cns_mp_deliver', $args, 'classicnav' );
	}
}
add_action( 'cns_mp_deliver', 'cns_mp_deliver', 10, 4 );
