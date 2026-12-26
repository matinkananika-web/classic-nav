<?php
/**
 * مسیر سفارش: هر اتفاق با زمان واقعی خودش ثبت می‌شود و مسیر تصویری صفحه‌ی سفارش فقط از همین ثبت‌ها ساخته می‌شود.
 * مرحله‌ای که اتفاق نیفتاده، انجام‌شده نشان داده نمی‌شود.
 */

defined( 'ABSPATH' ) || exit;

const CNS_HISTORY = '_cns_history'; // [ [k کلید، t زمان، by شناسه‌ی کاربر، who نقش، note توضیح داخلی] ]

/** نام هر اتفاق، همان‌طور که خریدار و کارمند می‌بینند. */
function cns_step_names(): array {
	return array(
		'placed'    => 'سفارش ثبت شد',
		'stock'     => 'در انتظار تأیید موجودی',
		'pay'       => 'در انتظار پرداخت',
		'payfail'   => 'پرداخت ناموفق',
		'receipt'   => 'رسید دریافت شد',
		'review'    => 'در حال بررسی پرداخت',
		'rejected'  => 'رسید پذیرفته نشد',
		'paid'      => 'پرداخت تأیید شد',
		'revoked'   => 'تأیید پرداخت پس گرفته شد',
		'prep'      => 'در حال آماده‌سازی',
		'ready'     => 'بسته‌بندی شد',
		'shipped'   => 'تحویل پست شد',
		'parcel'    => 'اطلاعات مرسوله ثبت شد',
		'delivered' => 'تحویل مشتری شد',
		'completed' => 'سفارش تکمیل شد',
		'expired'   => 'مهلت پرداخت تمام شد و سفارش لغو شد',
		'cancelled' => 'سفارش لغو شد',
		'late'      => 'رسید بعد از پایان مهلت رسید',
		'returned'  => 'کالا مرجوع شد',
		'refunded'  => 'وجه بازگردانده شد',
	);
}

/** @return array[] */
function cns_history( WC_Order $order ): array {
	$list = $order->get_meta( CNS_HISTORY );
	return is_array( $list ) ? $list : array();
}

/** $who: buyer خریدار، staff کارمند، gateway درگاه، system سیستم. خالی یعنی خودش تشخیص بدهد. */
function cns_log_step( WC_Order $order, string $key, string $note = '', string $who = '', int $time = 0 ): void {
	if ( '' === $who ) {
		$who = is_user_logged_in() && current_user_can( 'edit_shop_orders' ) ? 'staff' : ( wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ? 'system' : 'buyer' );
	}
	$list   = cns_history( $order );
	$list[] = array( 'k' => $key, 't' => $time ? $time : time(), 'by' => 'staff' === $who ? get_current_user_id() : 0, 'who' => $who, 'note' => mb_substr( $note, 0, 200 ) );
	$order->update_meta_data( CNS_HISTORY, array_slice( $list, -80 ) );
	$order->save_meta_data();
}

add_action( 'woocommerce_checkout_order_created', fn( WC_Order $order ) => cns_history( $order ) || cns_log_step( $order, 'placed', '', 'buyer' ), 5 );
add_action( 'woocommerce_store_api_checkout_order_processed', fn( WC_Order $order ) => cns_history( $order ) || cns_log_step( $order, 'placed', '', 'buyer' ), 5 );

add_action( 'woocommerce_order_status_changed', function ( $id, $from, $to, WC_Order $order ) {
	if ( $from === $to ) {
		return;
	}
	$paid = wc_get_is_paid_statuses();
	if ( ! cns_history( $order ) && $order->get_date_created() ) {
		cns_log_step( $order, 'placed', '', 'system', $order->get_date_created()->getTimestamp() ); // سفارش پیش از این نسخه یا سفارش دستی.
	}
	if ( in_array( $to, $paid, true ) && ! in_array( $from, $paid, true ) && CNS_O_RETURNED !== $from ) {
		$info = cns_paid_info( $order );
		cns_log_step( $order, 'paid', '', 'gateway' === ( $info['how'] ?? '' ) ? 'gateway' : '' );
		if ( 'processing' === $to ) {
			return;
		}
	}
	if ( in_array( $from, $paid, true ) && in_array( $to, CNS_OPEN_PAY, true ) ) {
		cns_log_step( $order, 'revoked' );
	}
	$steps = array(
		CNS_O_STOCK    => 'stock',
		CNS_O_PAY      => 'pay',
		CNS_O_REVIEW   => 'review',
		CNS_O_PREP     => 'prep',
		CNS_O_READY    => 'ready',
		CNS_O_SHIPPED  => 'shipped',
		'completed'    => 'completed',
		'cancelled'    => $order->get_meta( '_cns_expired' ) ? 'expired' : 'cancelled',
		CNS_O_RETURNED => 'returned',
		'refunded'     => 'refunded',
	);
	if ( CNS_O_REVIEW === $to ) {
		cns_log_step( $order, 'receipt', '', 'buyer' );
	}
	if ( CNS_O_PAY === $to && CNS_O_REVIEW === $from ) {
		return; // «رسید پذیرفته نشد» جدا ثبت می‌شود.
	}
	if ( isset( $steps[ $to ] ) ) {
		cns_log_step( $order, $steps[ $to ], '', 'cancelled' === $to && $order->get_meta( '_cns_expired' ) ? 'system' : ( $order->get_meta( '_cns_own_cancel' ) ? 'buyer' : '' ) );
	}
}, 6, 4 );
add_action( 'cncr_receipt_rejected', fn( WC_Order $order, $reason = '' ) => cns_log_step( $order, 'rejected', (string) $reason ), 5, 2 );
add_action( 'cncr_receipt_late', fn( WC_Order $order ) => cns_log_step( $order, 'late', '', 'buyer' ), 5 );

/** زمان آخرین باری که این اتفاق افتاده؛ صفر یعنی نیفتاده یا زمانش معلوم نیست. */
function cns_step_time( WC_Order $order, string $key ): int {
	$found = 0;
	foreach ( cns_history( $order ) as $one ) {
		$found = $one['k'] === $key ? (int) $one['t'] : $found;
	}
	return $found;
}

/** فاصله‌ی زمانی به فارسی، بی‌نیاز از بسته‌ی زبان: «۲۳ ساعت». */
function cns_span( int $seconds ): string {
	$n = max( 1, (int) round( $seconds / 60 ) );
	return cns_fa_digits( (string) ( $n < 90 ? $n : ( $n < 48 * 60 ? round( $n / 60 ) : round( $n / 1440 ) ) ) ) . ( $n < 90 ? ' دقیقه' : ( $n < 48 * 60 ? ' ساعت' : ' روز' ) );
}

/** ۵ دی ۱۴۰۵، ساعت ۱۴:۳۰ */
function cns_jalali( int $time, bool $clock = true ): string {
	if ( ! $time ) {
		return '';
	}
	if ( class_exists( 'IntlDateFormatter' ) ) {
		$f    = new IntlDateFormatter( 'fa_IR@calendar=persian', IntlDateFormatter::NONE, IntlDateFormatter::NONE, wp_timezone(), IntlDateFormatter::TRADITIONAL, $clock ? "d MMMM y، 'ساعت' HH:mm" : 'd MMMM y' );
		$text = $f->format( $time );
		if ( $text ) {
			return cns_fa_digits( $text );
		}
	}
	[ $y, $m, $d ] = cns_jalali_parts( $time );
	$names         = array( 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند' );
	return cns_fa_digits( "$d {$names[ $m - 1 ]} $y" . ( $clock ? '، ساعت ' . wp_date( 'H:i', $time ) : '' ) );
}

/** سال، ماه و روز شمسی؛ بدون نیاز به افزونه‌ی intl هاست. @return int[] */
function cns_jalali_parts( int $time ): array {
	[ $gy, $gm, $gd ] = array_map( 'intval', explode( '-', wp_date( 'Y-n-j', $time ) ) );
	$sum  = array( 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 );
	$gy2  = $gm > 2 ? $gy + 1 : $gy;
	$days = 355666 + 365 * $gy + intdiv( $gy2 + 3, 4 ) - intdiv( $gy2 + 99, 100 ) + intdiv( $gy2 + 399, 400 ) + $gd + $sum[ $gm - 1 ];
	$jy   = -1595 + 33 * intdiv( $days, 12053 );
	$days = $days % 12053;
	$jy  += 4 * intdiv( $days, 1461 );
	$days = $days % 1461;
	if ( $days > 365 ) {
		$jy  += intdiv( $days - 1, 365 );
		$days = ( $days - 1 ) % 365;
	}
	return $days < 186 ? array( $jy, 1 + intdiv( $days, 31 ), 1 + $days % 31 ) : array( $jy, 7 + intdiv( $days - 186, 30 ), 1 + ( $days - 186 ) % 30 );
}

/**
 * مسیر یک سفارش برای نمایش: [ [key, label, time, state] ] با state یکی از done، now، next یا bad.
 * راه عادی از روش پرداخت معلوم می‌شود؛ مرحله‌ی ثبت‌نشده‌ای که سفارش از آن گذشته، نشان داده نمی‌شود.
 */
function cns_path( WC_Order $order ): array {
	$names  = cns_step_names();
	$status = $order->get_status();
	$has    = array();
	foreach ( cns_history( $order ) as $one ) {
		$has[ $one['k'] ] = (int) $one['t'];
	}
	// سفارش‌های پیش از این نسخه: فقط زمان‌هایی که خود ووکامرس دارد.
	$has += array_filter( array(
		'placed'    => $order->get_date_created() ? $order->get_date_created()->getTimestamp() : 0,
		'paid'      => $order->get_date_paid() ? $order->get_date_paid()->getTimestamp() : 0,
		'completed' => 'completed' === $status && $order->get_date_completed() ? $order->get_date_completed()->getTimestamp() : 0,
	) );
	$card  = 'cncr' === $order->get_payment_method();
	$plan  = array_merge( array( 'placed' ), isset( $has['stock'] ) || CNS_O_STOCK === $status ? array( 'stock' ) : array(), array( 'pay' ), $card ? array( 'receipt', 'review' ) : array(), array( 'paid', 'prep', 'ready', 'shipped', 'delivered' ) );
	$now   = array(
		'pending'     => 'pay',
		'failed'      => 'pay',
		'on-hold'     => 'pay',
		CNS_O_STOCK   => 'stock',
		CNS_O_PAY     => 'pay',
		CNS_O_REVIEW  => 'review',
		'processing'  => 'paid',
		CNS_O_PREP    => 'prep',
		CNS_O_READY   => 'ready',
		CNS_O_SHIPPED => 'shipped',
		'completed'   => 'delivered',
	)[ $status ] ?? '';
	if ( 'completed' === $status && ! isset( $has['delivered'] ) ) {
		$plan[ array_search( 'delivered', $plan, true ) ] = 'completed'; // تحویل ثبت نشده؛ پس ادعایش هم نمی‌شود.
		$now = 'completed';
	}
	$ended = '' === $now;
	$at    = $ended ? count( $plan ) : (int) array_search( $now, $plan, true );
	$out   = array();
	foreach ( $plan as $i => $key ) {
		$time = $has[ $key ] ?? 0;
		if ( $ended || $i < $at ) {
			// چیزی که پس گرفته شده یا بعد از آن سفارش به عقب برگشته، «انجام‌شده» نیست.
			if ( ! $time || ( 'paid' === $key && ( $has['revoked'] ?? 0 ) > $time ) ) {
				continue;
			}
			$state = 'done';
		} elseif ( $i === $at ) {
			$state = in_array( $now, array( 'delivered', 'completed', 'paid' ), true ) ? 'done' : 'now';
		} else {
			$state = 'next';
			$time  = 0;
		}
		$out[] = array( 'key' => $key, 'label' => $names[ $key ], 'time' => $time, 'state' => $state );
	}
	if ( isset( $has['rejected'] ) && CNS_O_PAY === $status ) {
		$out = cns_path_add( $out, 'pay', array( 'key' => 'rejected', 'label' => $names['rejected'], 'time' => $has['rejected'], 'state' => 'bad' ) );
	}
	if ( isset( $has['payfail'] ) && CNS_O_PAY === $status && $has['payfail'] > ( $has['rejected'] ?? 0 ) ) {
		$out = cns_path_add( $out, 'pay', array( 'key' => 'payfail', 'label' => $names['payfail'], 'time' => $has['payfail'], 'state' => 'bad' ) );
	}
	if ( $ended ) {
		$key = array( 'cancelled' => isset( $has['expired'] ) ? 'expired' : 'cancelled', CNS_O_RETURNED => 'returned', 'refunded' => 'refunded' )[ $status ] ?? '';
		foreach ( 'refunded' === $status ? array( 'returned', 'refunded' ) : array( $key ) as $end ) {
			if ( $end && ( $end === $key || isset( $has[ $end ] ) ) ) {
				$out[] = array( 'key' => $end, 'label' => $names[ $end ], 'time' => $has[ $end ] ?? 0, 'state' => 'bad' );
			}
		}
		if ( 'cancelled' === $status && isset( $has['late'] ) ) {
			$out[] = array( 'key' => 'late', 'label' => $names['late'], 'time' => $has['late'], 'state' => 'now' );
		}
	}
	return $out;
}
function cns_path_add( array $path, string $before, array $step ): array {
	foreach ( $path as $i => $one ) {
		if ( $one['key'] === $before ) {
			array_splice( $path, $i, 0, array( $step ) );
			break;
		}
	}
	return $path;
}

/** سوابق کامل با نام کاربر، در صفحه‌ی سفارش پیشخوان. */
cns_order_box( 'cns-history', 'سوابق سفارش', function ( WC_Order $order ) {
	$who  = array( 'buyer' => 'خریدار', 'gateway' => 'درگاه پرداخت', 'system' => 'سیستم', 'staff' => 'کارمند' );
	$name = cns_step_names();
	$list = array_reverse( cns_history( $order ) );
	if ( ! $list ) {
		echo '<p>سوابق از این نسخه به بعد ثبت می‌شود.</p>';
		return;
	}
	echo '<ol style="margin:0;list-style:none">';
	foreach ( $list as $one ) {
		$user = $one['by'] ? get_userdata( $one['by'] ) : null;
		printf( '<li style="padding:6px 0;border-bottom:1px solid #f0f0f1"><strong>%s</strong><br><span class="description">%s · %s</span>%s</li>', esc_html( $name[ $one['k'] ] ?? $one['k'] ), esc_html( cns_jalali( (int) $one['t'] ) ), esc_html( $user ? $user->display_name : $who[ $one['who'] ] ?? '' ), $one['note'] ? '<br>' . esc_html( $one['note'] ) : '' );
	}
	echo '</ol><p class="description">یادداشت داخلی کارکنان را در کادر «یادداشت‌های سفارش» با نوع «یادداشت خصوصی» بنویسید؛ خریدار آن را نمی‌بیند.</p>';
} );
