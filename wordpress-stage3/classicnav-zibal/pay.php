<?php
/**
 * رفتن به درگاه، بازگشت، تأیید و بررسی دوباره.
 *
 * قانون‌ها: ۱) نتیجه فقط از خود زیبال و از سمت سرور پذیرفته می‌شود، نه از نشانی بازگشت. ۲) همه‌ی کارهای یک سفارش زیر یک قفل است.
 * ۳) تا نتیجه‌ی تراکنش قبلی معلوم نشده، تراکنش تازه ساخته نمی‌شود و کالا آزاد نمی‌شود. ۴) اگر کالا دیگر موجود نباشد یا سفارش قبلاً
 * پرداخت شده باشد، تراکنش «تأیید» نمی‌شود.
 */

defined( 'ABSPATH' ) || exit;

const CNZB_OPEN_MIN = 15; // پرداختی که زیبال می‌گوید انجام نشده، بعد از این مدت رهاشده حساب می‌شود.

/**
 * نشانی درگاه برای این سفارش. اگر تراکنش بازی باشد که هنوز پرداخت نشده، همان ادامه پیدا می‌کند.
 *
 * @return string|WP_Error کد خطا: closed قابل پرداخت نیست، wait تراکنش قبلی بی‌نتیجه است، net ارتباط نشد، no درگاه نپذیرفت
 */
function cnzb_start( WC_Order $given ) {
	$id    = $given->get_id();
	$order = cns_lock_order( $id );
	if ( ! $order ) {
		return new WP_Error( 'wait', 'سفارش در حال بررسی است.' );
	}
	$done = cnzb_start_locked( $order );
	cns_unlock_order( $id );
	return $done;
}
function cnzb_start_locked( WC_Order $order ) {
	if ( CNZB_ID !== $order->get_payment_method() || ! cns_payable( $order ) || cns_has_receipt( $order ) || $order->get_date_paid() ) {
		return new WP_Error( 'closed', 'این سفارش الان قابل پرداخت نیست.' );
	}
	$live = cnzb_live();
	$last = cnzb_of( $order->get_id() )[0] ?? null;
	$tx   = cnzb_busy_tx( $order->get_id() ) ?? ( $last && 'failed' === $last->state && -1 === (int) $last->status ? $last : null ); // رهاشده هم شاید این فاصله پرداخت شده باشد.
	if ( $tx ) {
		$tx = cnzb_settle( $tx );
		if ( 'paid' === $tx->state ) {
			return $order->get_checkout_order_received_url();
		}
		if ( in_array( $tx->state, CNZB_BUSY, true ) ) {
			return 'open' === $tx->state && -1 === (int) $tx->status && (bool) $tx->live === $live ? cnzb_start_url( $tx->track ) : new WP_Error( 'wait', 'نتیجه‌ی پرداخت قبلی هنوز معلوم نیست.' );
		}
	}
	$rials = cnzb_rials( $order->get_total(), $order->get_currency() );
	if ( $rials < 1000 ) {
		return new WP_Error( 'no', 'مبلغ سفارش برای درگاه مجاز نیست.' );
	}
	$token = bin2hex( random_bytes( 16 ) );
	$track = cnzb_request( $live, $rials, add_query_arg( 't', $token, WC()->api_request_url( CNZB_ID ) ), (string) $order->get_id(), 'سفارش ' . $order->get_order_number(), (string) $order->get_billing_phone() );
	if ( is_wp_error( $track ) ) {
		$order->add_order_note( 'زیبال: رفتن به درگاه انجام نشد. ' . $track->get_error_message() . '.' );
		wc_get_logger()->error( "Order {$order->get_id()}: " . $track->get_error_message(), array( 'source' => 'classicnav-zibal' ) );
		return new WP_Error( 'cnzb_net' === $track->get_error_code() ? 'net' : 'no', $track->get_error_message() );
	}
	$tx = cnzb_add( $order->get_id(), $track, $live, $rials, $token );
	if ( ! $tx ) {
		return new WP_Error( 'no', 'تراکنش در سایت ثبت نشد.' ); // خریدار به درگاه نمی‌رود، پس پولی هم داده نمی‌شود.
	}
	$order->add_order_note( ( $live ? '' : 'آزمایشی: ' ) . 'خریدار به درگاه زیبال رفت. شناسه‌ی تراکنش: ' . $track . '، مبلغ ' . number_format( $rials ) . ' ریال.' );
	return cnzb_start_url( $track );
}

/** یادداشت سفارش و ایمیل به مدیر برای چیزی که آدم باید ببیند. */
function cnzb_alert( WC_Order $order, string $text ): void {
	$order->add_order_note( 'زیبال، نیاز به بررسی: ' . $text );
	wc_get_logger()->warning( "Order {$order->get_id()}: $text", array( 'source' => 'classicnav-zibal' ) );
	wp_mail( get_option( 'admin_email' ), 'بررسی پرداخت سفارش #' . $order->get_order_number(), $text . "\n" . $order->get_edit_order_url() );
}

/** آیا کالاهای این سفارش هنوز برای همین خریدار کنار گذاشته شده‌اند، یا اگر آزاد شده‌اند، هنوز موجودند؟ */
function cnzb_can_take( WC_Order $order ): bool {
	if ( $order->has_status( array( 'cn-pay', 'pending', 'failed', 'on-hold' ) ) ) {
		return true;
	}
	if ( ! $order->has_status( 'cancelled' ) || ! $order->get_meta( '_cns_expired' ) ) {
		return false; // لغو به خواست خریدار یا فروشگاه، پرداخت‌شده، مرجوع یا بازپرداخت‌شده؛ پول دوم گرفته نمی‌شود.
	}
	// اول کالا دوباره کنار گذاشته می‌شود و بعد پول تأیید می‌شود، نه برعکس.
	$order->update_status( 'cn-pay', 'پرداخت بعد از پایان مهلت رسید و کالا هنوز موجود بود.' );
	return $order->has_status( 'cn-pay' );
}

/**
 * نتیجه‌ی یک تراکنش را از زیبال می‌پرسد و سفارش را به همان برمی‌رساند. چند بار صدا زدنش بی‌خطر است.
 *
 * @param string $hint paid بازگشت با ادعای موفقیت، back بازگشت ناموفق یا انصراف، drop خریدار می‌خواهد روش یا سفارش را عوض کند.
 */
function cnzb_settle( object $tx, string $hint = '', int $timeout = 10 ): object {
	$order = cns_lock_order( (int) $tx->order_id );
	if ( ! $order ) {
		return $tx;
	}
	$tx = cnzb_tx( (int) $tx->id );
	if ( $tx && ! in_array( $tx->state, array( 'paid', 'closed' ), true ) ) {
		if ( 'paid' === $hint && 'open' === $tx->state ) {
			$tx = cnzb_set( $tx, array( 'state' => 'unknown' ) ); // اگر همین‌جا برق برود هم فراموش نمی‌شود.
		}
		$tx = cnzb_settle_locked( $order, $tx, $hint, $timeout );
	}
	cns_unlock_order( (int) $order->get_id() );
	return $tx;
}

function cnzb_settle_locked( WC_Order $order, object $tx, string $hint, int $timeout ): object {
	$who = array( 'merchant' => cnzb_merchant( (bool) $tx->live ), 'trackId' => ctype_digit( $tx->track ) && strlen( $tx->track ) < 16 ? (int) $tx->track : $tx->track );
	$ask = cnzb_call( 'inquiry', $who, $timeout );
	if ( is_wp_error( $ask ) || ! isset( $ask['status'] ) || ! is_numeric( $ask['status'] ) ) {
		$bad = is_wp_error( $ask ) ? 0 : (int) $ask['result'];
		if ( 203 === $bad && 'unknown' !== $tx->state ) {
			return cnzb_fail( $order, $tx, $bad, 0 );
		}
		return cnzb_set( $tx, array( 'tries' => min( 60000, $tx->tries + 1 ), 'result' => $bad ) ); // جواب نداد؛ وضعیت همان است و بعداً دوباره پرسیده می‌شود.
	}
	$status = (int) $ask['status'];
	$result = (int) $ask['result'];
	if ( -1 === $status ) {
		$old = time() - (int) $tx->created >= CNZB_OPEN_MIN * MINUTE_IN_SECONDS;
		if ( 'late' === $tx->state || 'wrong' === $tx->state ) {
			return $tx;
		}
		return $old || in_array( $hint, array( 'back', 'drop' ), true ) ? cnzb_fail( $order, $tx, $result, $status ) : cnzb_set( $tx, array( 'state' => 'open', 'status' => $status, 'result' => $result ) );
	}
	if ( ! in_array( $status, array( 1, 2 ), true ) ) {
		return cnzb_fail( $order, $tx, $result, $status );
	}

	// پول داده شده است. مبلغ و سفارش باید همان باشد که ما فرستاده‌ایم.
	if ( ! cnzb_same( $order, $tx, $ask, 2 === $status ) ) {
		if ( 'wrong' !== $tx->state ) {
			cnzb_alert( $order, 'مبلغ یا شماره‌ی سفارش در تراکنش ' . $tx->track . ' با این سفارش نمی‌خواند. پرداخت تأیید نشد.' );
		}
		return cnzb_set( $tx, array( 'state' => 'wrong', 'status' => $status, 'result' => $result ) );
	}
	if ( 1 === $status ) {
		return cnzb_paid( $order, $tx, $ask ); // تأیید قبلاً انجام شده و جوابش به ما نرسیده بود.
	}
	if ( ! cnzb_can_take( $order ) ) {
		if ( 'late' !== $tx->state ) {
			$twice = ! $order->has_status( 'cancelled' );
			cnzb_alert( $order, $twice ? 'برای این سفارش پرداخت یا رسید دیگری هم هست و این تراکنش (' . $tx->track . ') اضافه است. پرداخت دوم تأیید نشد؛ برگشت پول را در پنل زیبال پیگیری کنید.' : 'پرداخت بعد از لغو سفارش و آزاد شدن کالا رسید (تراکنش ' . $tx->track . ') و سفارش دیگر قابل ادامه نبود. پرداخت تأیید نشد؛ برگشت پول را در پنل زیبال پیگیری کنید.' );
			if ( ! $twice ) {
				do_action( 'cnzb_late', $order );
			}
		}
		return cnzb_set( $tx, array( 'state' => 'late', 'status' => $status, 'result' => $result ) );
	}
	$tx = cnzb_set( $tx, array( 'state' => 'unknown', 'status' => $status, 'result' => $result ) );
	$ok = cnzb_call( 'verify', $who, $timeout + 5 );
	if ( ! is_wp_error( $ok ) && 201 === (int) $ok['result'] ) {
		$ok = cnzb_call( 'inquiry', $who, $timeout ); // «قبلاً تأیید شده» به‌تنهایی پذیرفته نمی‌شود.
	}
	if ( is_wp_error( $ok ) ) {
		return cnzb_set( $tx, array( 'tries' => $tx->tries + 1 ) );
	}
	if ( 100 === (int) $ok['result'] && 1 === (int) ( $ok['status'] ?? 1 ) ) {
		if ( cnzb_same( $order, $tx, $ok ) ) {
			return cnzb_paid( $order, $tx, $ok + array( 'refNumber' => $ask['refNumber'] ?? '' ) );
		}
		cnzb_alert( $order, 'پاسخ تأیید تراکنش ' . $tx->track . ' با مبلغ سفارش نمی‌خواند.' );
		return cnzb_set( $tx, array( 'state' => 'wrong', 'result' => (int) $ok['result'] ) );
	}
	if ( 202 === (int) $ok['result'] ) {
		return cnzb_fail( $order, $tx, 202, (int) ( $ok['status'] ?? 0 ) );
	}
	// مشکل حساب یا تنظیمات درگاه؛ پول داده شده ولی تأیید نشده است.
	if ( 0 === (int) $tx->tries ) {
		cnzb_alert( $order, 'پرداخت انجام شده ولی زیبال آن را تأیید نکرد: ' . cnzb_result_text( (int) $ok['result'] ) . '. خودکار دوباره امتحان می‌شود.' );
	}
	return cnzb_set( $tx, array( 'tries' => $tx->tries + 1, 'result' => (int) $ok['result'] ) );
}

/** مبلغ و شماره‌ی سفارشی که زیبال می‌گوید، همان است که فرستاده بودیم؟ */
function cnzb_same( WC_Order $order, object $tx, array $r, bool $early = false ): bool {
	// پیش از تأیید، اگر استعلام مبلغ نداشته باشد، پاسخ خود «تأیید» ملاک است.
	return ( isset( $r['amount'] ) ? (int) $r['amount'] === (int) $tx->rials : $early )
		&& ( ! isset( $r['orderId'] ) || '' === (string) $r['orderId'] || (string) $r['orderId'] === (string) $order->get_id() )
		&& (int) $tx->rials === cnzb_rials( $order->get_total(), $order->get_currency() );
}

function cnzb_paid( WC_Order $order, object $tx, array $r ): object {
	$ref = isset( $r['refNumber'] ) && is_scalar( $r['refNumber'] ) ? mb_substr( preg_replace( '/[^0-9A-Za-z-]/', '', (string) $r['refNumber'] ), 0, 40 ) : '';
	if ( $order->has_status( wc_get_is_paid_statuses() ) || ( $order->has_status( 'cancelled' ) && ! cnzb_can_take( $order ) ) || ! $order->has_status( array( 'cn-pay', 'pending', 'failed', 'on-hold' ) ) ) {
		$tx = cnzb_set( $tx, array( 'state' => 'late', 'status' => 1, 'ref' => $ref ) );
		cnzb_alert( $order, 'پول این تراکنش (' . $tx->track . ') گرفته شده ولی سفارش دیگر آن را نمی‌پذیرد. پول را از پنل زیبال برگردانید.' );
		return $tx;
	}
	$tx = cnzb_set( $tx, array( 'state' => 'paid', 'status' => 1, 'result' => 100, 'ref' => $ref ) );
	$order->update_meta_data( '_cnzb_track', $tx->track );
	$order->update_meta_data( '_cnzb_ref', $ref );
	if ( ! $tx->live ) {
		$order->update_meta_data( '_cnzb_test', 1 );
	}
	$order->add_order_note( ( $tx->live ? '' : 'آزمایشی: ' ) . 'زیبال پرداخت را تأیید کرد. شناسه‌ی تراکنش: ' . $tx->track . ( $ref ? '، شماره پیگیری: ' . $ref : '' ) . '، مبلغ ' . number_format( (int) $tx->rials ) . ' ریال.' );
	if ( CNZB_ID !== $order->get_payment_method() ) {
		$order->set_payment_method( CNZB_ID ); // روش را عوض کرده بود ولی در همان درگاه پرداخت کرد.
		$order->set_payment_method_title( cnzb_options()['title'] );
	}
	// تأیید از بانک است، نه از کسی که صفحه را باز کرده؛ دسترسی کاربر فعلی نه لازم است و نه مانع.
	$user = get_current_user_id();
	wp_set_current_user( 0 );
	$order->payment_complete( $ref ? $ref : $tx->track );
	wp_set_current_user( $user );
	if ( ! $order->has_status( wc_get_is_paid_statuses() ) ) {
		cnzb_alert( $order, 'پول گرفته شد ولی وضعیت سفارش عوض نشد. پرداخت را از کادر «پرداخت» تأیید کنید.' );
	}
	return $tx;
}

function cnzb_fail( WC_Order $order, object $tx, int $result, int $status ): object {
	if ( 'failed' !== $tx->state ) {
		$text = -1 === $status || 0 === $status ? 'خریدار پرداخت را کامل نکرد' : cnzb_status_text( $status );
		$order->add_order_note( 'زیبال: پرداخت انجام نشد (' . $text . '). شناسه‌ی تراکنش: ' . $tx->track . '.' );
		if ( $order->has_status( 'cn-pay' ) ) {
			cns_log_step( $order, 'payfail', $text, 'gateway' );
		}
	}
	return cnzb_set( $tx, array( 'state' => 'failed', 'status' => $status, 'result' => $result, 'tries' => min( 60000, $tx->tries + 1 ) ) );
}

add_filter( 'woocommerce_valid_order_statuses_for_payment_complete', fn( $list ) => array_merge( $list, array( 'cn-pay' ) ) );

/* ---- بازگشت از بانک ---- */

add_action( 'woocommerce_api_' . CNZB_ID, function () {
	nocache_headers();
	header( 'Referrer-Policy: no-referrer' );
	// phpcs:disable WordPress.Security.NonceVerification -- بازگشت از درگاه است؛ نشان تصادفی همان تراکنش جای nonce را می‌گیرد و نتیجه از خود زیبال پرسیده می‌شود.
	$get = fn( $key ) => isset( $_REQUEST[ $key ] ) && is_string( $_REQUEST[ $key ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ $key ] ) ) : '';
	$tx  = cnzb_by_token( $get( 't' ) );
	// phpcs:enable
	$order = $tx ? wc_get_order( (int) $tx->order_id ) : null;
	if ( ! $order instanceof WC_Order || ( '' !== $get( 'trackId' ) && $get( 'trackId' ) !== $tx->track ) ) {
		wp_safe_redirect( function_exists( 'cns_track_url' ) ? cns_track_url() : home_url( '/' ) );
		exit;
	}
	ignore_user_abort( true ); // اگر خریدار همین لحظه صفحه را ببندد، تأیید نیمه‌کاره نمی‌ماند.
	$tx  = cnzb_settle( $tx, '1' === $get( 'success' ) ? 'paid' : 'back' );
	$say = array( 'paid' => '', 'failed' => 'payfail', 'late' => 'paylate', 'wrong' => 'paywrong' )[ $tx->state ] ?? 'paywait';
	$to  = $order->get_checkout_order_received_url();
	wp_safe_redirect( $say ? add_query_arg( 'cn', $say, $to ) : $to );
	exit;
} );

/* ---- پیوند با رزرو کالا ---- */

add_filter( 'cns_order_unsettled', fn( $busy, WC_Order $order ) => $busy || null !== cnzb_busy_tx( $order->get_id() ), 10, 2 );
/** نتیجه واقعاً نامعلوم است، نه فقط «هنوز نپرداخته». */
add_filter( 'cns_order_unknown', function ( $busy, WC_Order $order ) {
	$tx = $busy ? null : cnzb_busy_tx( $order->get_id() );
	return $busy || ( $tx && 'unknown' === $tx->state );
}, 10, 2 );
add_action( 'cns_ask_gateway', function ( WC_Order $order, string $hint = '' ) {
	$tx = cnzb_busy_tx( $order->get_id() );
	if ( $tx ) {
		cnzb_settle( $tx, $hint );
	}
}, 10, 2 );

cns_on_my_order( 'cnzb_go', function ( WC_Order $order ) {
	$to = cnzb_start( $order );
	cns_unlock_order( $order->get_id() );
	if ( is_wp_error( $to ) ) {
		cns_my_order_back( $order, array( 'wait' => 'paywait', 'closed' => '', 'net' => 'gate', 'no' => 'gate' )[ $to->get_error_code() ] ?? 'gate' );
	}
	wp_redirect( $to ); // phpcs:ignore WordPress.Security.SafeRedirect -- نشانی رسمی درگاه.
	exit;
} );

/* ---- بررسی دوباره‌ی خودکار ---- */

add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'cnzb_tick' ) ) {
		wp_schedule_event( time() + 90, 'cns_five', 'cnzb_tick' );
	}
}, 20 );

/** تراکنش‌های باز، نامعلوم و رهاشده‌ی یک روز اخیر (شاید خریدار صفحه‌ی بانک را باز گذاشته و دیرتر پرداخته باشد)؛ فاصله‌ی بررسی‌ها کم‌کم بیشتر می‌شود: از ۲ دقیقه تا یک ساعت. */
function cnzb_recheck(): int {
	global $wpdb;
	$list = $wpdb->get_results( 'SELECT * FROM ' . cnzb_table() . " WHERE state IN ('open','unknown') OR ( state = 'failed' AND status = -1 AND created > " . ( time() - DAY_IN_SECONDS ) . ' ) ORDER BY checked LIMIT 30' ); // phpcs:ignore WordPress.DB
	$n    = 0;
	foreach ( $list as $tx ) {
		$gap = min( HOUR_IN_SECONDS, 2 * MINUTE_IN_SECONDS * 2 ** min( 6, (int) $tx->tries ) );
		if ( time() - max( (int) $tx->created, (int) $tx->checked ) < $gap ) {
			continue;
		}
		$new = cnzb_settle( $tx );
		++$n;
		if ( 'unknown' === $new->state && 12 === (int) $new->tries ) {
			$order = wc_get_order( (int) $tx->order_id );
			$order && cnzb_alert( $order, 'بعد از چند ساعت هنوز نتیجه‌ی تراکنش ' . $tx->track . ' معلوم نشده است. آن را در پنل زیبال ببینید؛ کالا تا روشن شدن وضعیت نگه داشته می‌شود.' );
		}
	}
	return $n;
}
add_action( 'cnzb_tick', 'cnzb_recheck' );
