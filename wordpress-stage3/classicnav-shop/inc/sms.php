<?php
/**
 * پیامک‌های سفارش. متن و روشن‌بودن هر کدام از «ووکامرس › فروشگاه کلاسیک ناو» عوض می‌شود.
 * اگر پنل سایت ملی‌پیامک باشد، ارسال با پترن و از melipayamak.php است. برای پنل‌های دیگر:
 * پیش‌فرض «آزمایشی» است: متن فقط در یادداشت خصوصی سفارش نوشته می‌شود و هیچ درخواستی به پنل نمی‌رود.
 */

defined( 'ABSPATH' ) || exit;

function cns_sms_events(): array {
	return array(
		'placed'        => array( 'label' => 'ثبت سفارش، کارت به کارت', 'text' => '{نام} عزیز، از انتخاب شما سپاسگزاریم. سفارش {شماره} در کلاسیک ناو ثبت شد. مبلغ: {مبلغ}. مهلت واریز و ارسال رسید {مهلت} است: {پیوند}' ),
		'placed_online' => array( 'label' => 'ثبت سفارش، پرداخت آنلاین', 'text' => '{نام} عزیز، از انتخاب شما سپاسگزاریم. سفارش {شماره} در کلاسیک ناو ثبت شد و پس از پرداخت نهایی می‌شود. جزئیات سفارش: {پیوند}' ),
		'deadline'      => array( 'label' => 'مهلت تازه‌ی پرداخت', 'text' => 'مهلت پرداخت سفارش {شماره} شما در کلاسیک ناو {مهلت} است. مبلغ: {مبلغ}. ادامه‌ی پرداخت: {پیوند}' ),
		'remind'        => array( 'label' => 'یادآوری پایان مهلت پرداخت', 'text' => '{نام} عزیز، کالای سفارش {شماره} هنوز برای شما نگه داشته شده است. مهلت پرداخت {مهلت} است. اگر واریز کرده‌اید، لطفاً رسید را بفرستید: {پیوند}' ),
		'receipt'       => array( 'label' => 'دریافت رسید', 'text' => 'رسید سفارش {شماره} به دست ما رسید و در حال بررسی است. نتیجه را پیامک می‌کنیم. لطفاً دوباره واریز نکنید. کلاسیک ناو' ),
		'approved'      => array( 'label' => 'تأیید رسید', 'text' => 'رسید سفارش {شماره} تأیید شد. سپاس از همراهی شما. کلاسیک ناو', 'on' => 'no' ), // هم‌زمان با «تأیید پرداخت» است.
		'rejected'      => array( 'label' => 'رد رسید', 'text' => '{نام} عزیز، رسید سفارش {شماره} تأیید نشد. {دلیل} لطفاً رسید درست را از این صفحه بفرستید و دوباره واریز نکنید: {پیوند}' ),
		'paid'          => array( 'label' => 'تأیید پرداخت', 'text' => '{نام} عزیز، پرداخت سفارش {شماره} تأیید شد. از اعتماد شما به کلاسیک ناو سپاسگزاریم. فاکتور و مراحل سفارش: {پیوند}' ),
		'prep'          => array( 'label' => 'آماده‌سازی سفارش', 'text' => 'سفارش {شماره} شما در کلاسیک ناو در حال آماده‌سازی و بسته‌بندی است.' ),
		'ready'         => array( 'label' => 'بسته‌بندی شد', 'text' => 'سفارش {شماره} شما بسته‌بندی شد و آماده‌ی ارسال است. کلاسیک ناو', 'on' => 'no' ),
		'shipped'       => array( 'label' => 'ارسال سفارش، وقتی کد رهگیری هنوز ثبت نشده', 'text' => 'سفارش {شماره} شما به {شرکت} سپرده شد. کد رهگیری را به‌زودی می‌فرستیم. کلاسیک ناو' ),
		'tracking'      => array( 'label' => 'ارسال سفارش و کد رهگیری', 'text' => '{نام} عزیز، سفارش {شماره} شما به {شرکت} سپرده شد. کد رهگیری: {رهگیری}. پیگیری سفارش: {پیوند}' ),
		'delivered'     => array( 'label' => 'تحویل مشتری', 'text' => '{نام} عزیز، سفارش {شماره} به دست شما رسید. امیدواریم از داشتن آن لذت ببرید. کلاسیک ناو', 'on' => 'no' ),
		'expired'       => array( 'label' => 'پایان مهلت پرداخت', 'text' => 'مهلت پرداخت سفارش {شماره} تمام شد و سفارش لغو شد. لطفاً برای آن واریزی انجام ندهید. اگر پیش از این واریز کرده‌اید، رسید را از این صفحه بفرستید: {پیوند}' ),
		'late'          => array( 'label' => 'پرداخت دیرهنگام', 'text' => 'پرداخت سفارش {شماره} پس از لغو سفارش رسید و سفارش ثبت نهایی نشد. لطفاً دوباره پرداخت نکنید و برای پیگیری وجه با کلاسیک ناو تماس بگیرید.' ),
		'cancelled'     => array( 'label' => 'لغو سفارش', 'text' => 'سفارش {شماره} شما در کلاسیک ناو لغو شد. اگر پرسشی دارید، با کمال میل پاسخگوی شما هستیم.' ),
		'refunded'      => array( 'label' => 'بازپرداخت وجه', 'text' => '{نام} عزیز، بازپرداخت سفارش {شماره} به مبلغ {بازپرداخت} در کلاسیک ناو ثبت شد.' ),
	);
}

/** متن‌های پیش‌فرض نسخه‌های پیش. اگر مدیر دست نزده باشد، متن تازه جایشان می‌نشیند؛ چون از «تأیید موجودی» حرف می‌زدند. */
const CNS_SMS_OLD = array(
	'{نام} عزیز، سفارش {شماره} در کلاسیک ناو ثبت شد. تا تأیید موجودی مبلغی واریز نکنید.',
	'مهلت پرداخت سفارش {شماره} {مهلت} است.',
	'مهلت پرداخت سفارش {شماره} رو به پایان است: {مهلت}. اگر پرداخت کرده‌اید، رسید را بفرستید: {پیوند}',
	'رسید سفارش {شماره} رسید و در حال بررسی است. دوباره واریز نکنید.',
	'رسید سفارش {شماره} تأیید شد.',
	'رسید سفارش {شماره} تأیید نشد. {دلیل} رسید درست را دوباره بفرستید: {پیوند}',
	'پرداخت سفارش {شماره} تأیید شد. سفارش در حال آماده‌سازی است.',
	'سفارش {شماره} با پست فرستاده شد.',
	'کد رهگیری پست سفارش {شماره}: {رهگیری}',
	'سفارش {شماره} لغو شد. اگر سؤالی دارید با ما تماس بگیرید.',
	'وجه سفارش {شماره} بازگردانده شد. مبلغ: {بازپرداخت}',
);

function cns_sms_event( string $key ): array {
	$event = cns_sms_events()[ $key ];
	$saved = cns_options()['sms'][ $key ] ?? array();
	$text  = (string) ( $saved['text'] ?? '' );
	return array(
		'label' => $event['label'],
		'on'    => $saved['on'] ?? ( $event['on'] ?? 'yes' ),
		'text'  => '' === $text || in_array( $text, CNS_SMS_OLD, true ) ? $event['text'] : $text,
	);
}

/** جای‌نشین‌های متن؛ بدون سفارش فقط نام‌ها برمی‌گردد. */
function cns_sms_words( ?WC_Order $order = null ): array {
	$fa    = fn( $n ) => strtr( (string) $n, array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ) );
	$money = fn( $n ) => $fa( number_format( (float) $n, 0, '.', '٬' ) ) . ' تومان';
	return array(
		'{نام}'        => $order ? trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) : '',
		'{شماره}'      => $order ? $fa( $order->get_order_number() ) : '',
		'{مبلغ}'       => $order ? $money( $order->get_total() ) : '',
		'{مهلت}'       => $order ? cns_date( cns_due( $order ) ) : '',
		'{شرکت}'       => $order ? ( $order->get_meta( CNS_CARRIER ) ? (string) $order->get_meta( CNS_CARRIER ) : cns_order_shipping( $order )[0] ) : '',
		'{رهگیری}'     => $order ? (string) $order->get_meta( '_cn_tracking' ) : '',
		'{دلیل}'       => $order ? (string) $order->get_meta( '_cns_reject_reason' ) : '',
		'{بازپرداخت}'  => $order ? $money( $order->get_total_refunded() ? $order->get_total_refunded() : $order->get_total() ) : '',
		'{پیوند}'      => $order ? $order->get_checkout_order_received_url() : '',
	);
}

/** زمان به تاریخ شمسی، مثل «۲ دی ساعت ۱۴:۳۰». */
function cns_date( int $time ): string {
	if ( ! $time ) {
		return '';
	}
	if ( class_exists( 'IntlDateFormatter' ) ) {
		$f    = new IntlDateFormatter( 'fa_IR@calendar=persian', IntlDateFormatter::NONE, IntlDateFormatter::NONE, wp_timezone(), IntlDateFormatter::TRADITIONAL, "d MMMM 'ساعت' HH:mm" );
		$text = $f->format( $time );
		if ( $text ) {
			return 'تا ' . $text;
		}
	}
	return 'تا ' . human_time_diff( time(), $time ) . ' دیگر';
}

/* ---- چه وقت؟ ---- */

add_action( 'woocommerce_order_status_changed', function ( $id, $from, $to, WC_Order $order ) {
	$first = in_array( $from, array( 'pending', 'failed', 'checkout-draft' ), true );
	$paid  = wc_get_is_paid_statuses();
	if ( $first && in_array( $to, array( CNS_O_PAY, 'on-hold' ), true ) ) {
		cns_sms( $order, 'cncr' === $order->get_payment_method() ? 'placed' : 'placed_online' );
	} elseif ( CNS_O_STOCK === $from && CNS_O_PAY === $to ) {
		cns_sms_deadline( $order ); // سفارش‌های پیش از این نسخه
	} elseif ( CNS_O_REVIEW === $to ) {
		cns_sms( $order, 'receipt' );
	} elseif ( in_array( $to, $paid, true ) && ! in_array( $from, $paid, true ) && CNS_O_RETURNED !== $from ) {
		if ( CNS_O_REVIEW === $from ) {
			cns_sms( $order, 'approved' );
		}
		cns_sms( $order, 'paid' );
	} elseif ( 'cancelled' === $to && 'pending' !== $from ) {
		cns_sms( $order, $order->get_meta( '_cns_expired' ) ? 'expired' : 'cancelled' );
	} elseif ( 'refunded' === $to ) {
		cns_sms( $order, 'refunded' );
	}
	if ( CNS_O_PREP === $to ) {
		cns_sms( $order, 'prep' );
	} elseif ( CNS_O_READY === $to ) {
		cns_sms( $order, 'ready' );
	} elseif ( CNS_O_SHIPPED === $to ) {
		(string) $order->get_meta( '_cn_tracking' ) ? cns_sms_tracking( $order ) : cns_sms( $order, 'shipped' ); // یک پیامک، نه دو تا.
	} elseif ( 'completed' === $to && ( cns_delivered( $order )['who'] ?? '' ) === 'staff' ) {
		cns_sms( $order, 'delivered' );
	}
}, 20, 4 );
add_action( 'cnzb_late', fn( WC_Order $order ) => cns_sms( $order, 'late' ) );

/** کارمند می‌تواند بخواهد برای همین یک کار پیامکی نرود. */
function cns_sms_quiet( ?bool $set = null ): bool {
	static $on = false;
	return $on = $set ?? $on;
}

/** مهلت پرداخت: وقتی مدیر مهلت را تمدید می‌کند. */
function cns_sms_deadline( WC_Order $order ): void {
	if ( $order->has_status( CNS_O_PAY ) && cns_due( $order ) ) {
		cns_sms( $order, 'deadline' );
	}
}
add_action( 'cns_deadline_extended', 'cns_sms_deadline' );
add_action( 'cns_pay_reminder', fn( $order ) => cns_sms( $order, 'remind' ) );
add_action( 'cncr_receipt_rejected', function ( WC_Order $order, $reason = '' ) {
	$order->update_meta_data( '_cns_reject_reason', sanitize_text_field( (string) $reason ) );
	$order->save_meta_data();
	cns_sms( $order, 'rejected' );
}, 20, 2 );

/** کد رهگیری یک بار، و دوباره فقط اگر عوض شود. */
function cns_sms_tracking( WC_Order $order ): void {
	$code = (string) $order->get_meta( '_cn_tracking' );
	if ( '' !== $code && $order->has_status( array( CNS_O_SHIPPED, 'completed' ) ) && $code !== $order->get_meta( '_cns_tracking_sent' ) ) {
		$order->update_meta_data( '_cns_tracking_sent', $code );
		$order->save_meta_data();
		cns_sms( $order, 'tracking' );
	}
}

/* ---- ارسال ---- */

/** پیامک واقعی فقط با سه شرط: حالت «واقعی»، پنل واردشده، و خاموش بودن حالت آزمایشی فروشگاه. */
function cns_sms_live(): bool {
	return ! cns_mp() && 'live' === cns_options()['sms_mode'] && ! cns_trial() && function_exists( 'cnl_settings' ) && ! empty( cnl_settings()['provider'] );
}

function cns_sms_text( WC_Order $order, string $key ): string {
	return trim( preg_replace( '/[ \t]+/u', ' ', strtr( cns_sms_event( $key )['text'], cns_sms_words( $order ) ) ) );
}

function cns_sms( WC_Order $order, string $key ): void {
	if ( cns_sms_quiet() ) {
		$order->add_order_note( 'به خواست کارمند، پیامک «' . cns_sms_event( $key )['label'] . '» فرستاده نشد.' );
		return;
	}
	if ( cns_mp() ) {
		cns_mp_queue( $order, $key );
		return;
	}
	$event = cns_sms_event( $key );
	$phone = preg_replace( '/[\s-]/', '', cns_en_digits( $order->get_billing_phone() ) );
	if ( 'yes' !== $event['on'] || 'off' === cns_options()['sms_mode'] || ! preg_match( '/^09\d{9}$/', $phone ) ) {
		return;
	}
	// همان خبر برای همان اتفاق دوباره فرستاده نمی‌شود، حتی اگر دو درخواست هم‌زمان برسد.
	$sent = $order->get_meta( '_cns_sms_sent' );
	$sent = is_array( $sent ) ? $sent : array();
	$once = md5( cns_mp_once( $order, $key ) );
	if ( ( $sent[ $key ] ?? '' ) === $once ) {
		return;
	}
	$order->update_meta_data( '_cns_sms_sent', array( $key => $once ) + $sent );
	$order->save_meta_data();
	if ( ! cns_sms_live() ) {
		$order->add_order_note( "پیامک آزمایشی «{$event['label']}» (فرستاده نشد):\n" . preg_replace( '/([?&]key=)[^&\s]+/', '$1…', cns_sms_text( $order, $key ) ) ); // کلید لینک امن در یادداشت نمی‌ماند.
		return;
	}
	// بیرون از درخواست خریدار فرستاده می‌شود تا کندی پنل پیامک، سفارش را معطل نکند.
	as_enqueue_async_action( 'cns_sms_deliver', array( $order->get_id(), $key ), 'classicnav' );
}

add_action( 'cns_sms_deliver', function ( $order_id, $key ) {
	$order = wc_get_order( $order_id );
	if ( ! $order || ! cns_sms_live() ) {
		return;
	}
	$text   = cns_sms_text( $order, $key );
	$phone  = preg_replace( '/[\s-]/', '', cns_en_digits( $order->get_billing_phone() ) );
	$result = apply_filters( 'cns_sms_send', null, $phone, $text, $key, $order );
	$result = null === $result ? cns_sms_provider( $phone, $text ) : $result;
	$label  = cns_sms_event( $key )['label'];
	$order->add_order_note( is_wp_error( $result ) ? "پیامک «{$label}» فرستاده نشد: " . $result->get_error_message() : "پیامک «{$label}» به پنل پیامک داده شد." );
}, 10, 2 );

/** @return true|WP_Error */
function cns_sms_provider( string $phone, string $text ) {
	$s    = cnl_settings();
	$args = array( 'timeout' => 15 );
	switch ( $s['provider'] ) {
		case 'kavenegar':
			$r    = wp_remote_post( 'https://api.kavenegar.com/v1/' . rawurlencode( $s['api_key'] ) . '/sms/send.json', $args + array( 'body' => array_filter( array( 'receptor' => $phone, 'sender' => $s['sender'], 'message' => $text ) ) ) );
			$data = json_decode( wp_remote_retrieve_body( $r ), true );
			$ok   = 200 === (int) ( $data['return']['status'] ?? 0 );
			break;
		case 'ippanel':
			$r    = wp_remote_post( 'https://edge.ippanel.com/v1/api/send', $args + array(
				'headers' => array( 'Authorization' => $s['api_key'], 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( array(
					'sending_type' => 'webservice',
					'from_number'  => cnl_ippanel_number( $s['sender'] ),
					'message'      => $text,
					'params'       => array( 'recipients' => array( '+98' . substr( $phone, 1 ) ) ),
				) ),
			) );
			$data = json_decode( wp_remote_retrieve_body( $r ), true );
			$ok   = true === ( $data['meta']['status'] ?? false );
			break;
		default:
			return new WP_Error( 'sms', 'پنل پیامک انتخاب نشده است.' );
	}
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	return $ok ? true : new WP_Error( 'sms', 'HTTP ' . wp_remote_retrieve_response_code( $r ) );
}
