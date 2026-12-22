<?php
/**
 * پیامک‌های سفارش. متن و روشن‌بودن هر کدام از «ووکامرس › فروشگاه کلاسیک ناو» عوض می‌شود.
 * پیش‌فرض «آزمایشی» است: متن فقط در یادداشت خصوصی سفارش نوشته می‌شود و هیچ درخواستی به پنل نمی‌رود.
 */

defined( 'ABSPATH' ) || exit;

function cns_sms_events(): array {
	return array(
		'placed'    => array( 'label' => 'ثبت سفارش', 'text' => '{نام} عزیز، سفارش {شماره} در کلاسیک ناو ثبت شد. تا تأیید موجودی مبلغی واریز نکنید.' ),
		'stock'     => array( 'label' => 'تأیید موجودی', 'text' => 'موجودی سفارش {شماره} تأیید شد. مبلغ: {مبلغ}. پرداخت و ارسال رسید: {پیوند}' ),
		'deadline'  => array( 'label' => 'مهلت پرداخت', 'text' => 'مهلت پرداخت سفارش {شماره} {مهلت} است.' ),
		'remind'    => array( 'label' => 'یادآوری پایان مهلت پرداخت', 'text' => 'مهلت پرداخت سفارش {شماره} رو به پایان است: {مهلت}. اگر پرداخت کرده‌اید، رسید را بفرستید: {پیوند}' ),
		'receipt'   => array( 'label' => 'دریافت رسید', 'text' => 'رسید سفارش {شماره} رسید و در حال بررسی است. دوباره واریز نکنید.' ),
		'approved'  => array( 'label' => 'تأیید رسید', 'text' => 'رسید سفارش {شماره} تأیید شد.', 'on' => 'no' ), // هم‌زمان با «تأیید پرداخت» است.
		'rejected'  => array( 'label' => 'رد رسید', 'text' => 'رسید سفارش {شماره} تأیید نشد. {دلیل} رسید درست را دوباره بفرستید: {پیوند}' ),
		'paid'      => array( 'label' => 'تأیید پرداخت', 'text' => 'پرداخت سفارش {شماره} تأیید شد. سفارش در حال آماده‌سازی است.' ),
		'shipped'   => array( 'label' => 'ارسال سفارش', 'text' => 'سفارش {شماره} با پست فرستاده شد.' ),
		'tracking'  => array( 'label' => 'ارسال کد رهگیری', 'text' => 'کد رهگیری پست سفارش {شماره}: {رهگیری}' ),
		'cancelled' => array( 'label' => 'لغو سفارش', 'text' => 'سفارش {شماره} لغو شد. اگر سؤالی دارید با ما تماس بگیرید.' ),
		'refunded'  => array( 'label' => 'بازپرداخت وجه', 'text' => 'وجه سفارش {شماره} بازگردانده شد. مبلغ: {بازپرداخت}' ),
	);
}

function cns_sms_event( string $key ): array {
	$event = cns_sms_events()[ $key ];
	$saved = cns_options()['sms'][ $key ] ?? array();
	return array(
		'label' => $event['label'],
		'on'    => $saved['on'] ?? ( $event['on'] ?? 'yes' ),
		'text'  => $saved['text'] ?? $event['text'],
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
	if ( $first && in_array( $to, array( CNS_O_STOCK, CNS_O_PAY, 'on-hold', 'processing' ), true ) ) {
		cns_sms( $order, 'placed' );
	}
	$paid = array( 'processing', CNS_O_READY, CNS_O_SHIPPED, 'completed' );
	if ( CNS_O_PAY === $to && CNS_O_REVIEW !== $from ) {
		cns_sms( $order, 'stock' );
		cns_sms_deadline( $order );
	} elseif ( CNS_O_REVIEW === $to ) {
		cns_sms( $order, 'receipt' );
	} elseif ( in_array( $to, $paid, true ) && ! in_array( $from, $paid, true ) && CNS_O_RETURNED !== $from ) {
		if ( CNS_O_REVIEW === $from ) {
			cns_sms( $order, 'approved' );
		}
		cns_sms( $order, 'paid' );
	} elseif ( 'cancelled' === $to && 'pending' !== $from ) {
		cns_sms( $order, 'cancelled' );
	} elseif ( 'refunded' === $to ) {
		cns_sms( $order, 'refunded' );
	}
	if ( CNS_O_SHIPPED === $to ) {
		cns_sms( $order, 'shipped' );
		cns_sms_tracking( $order );
	}
}, 20, 4 );

/** مهلت پرداخت: وقتی پرداخت باز می‌شود و وقتی مدیر مهلت را تمدید می‌کند. */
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
	return 'live' === cns_options()['sms_mode'] && ! cns_trial() && function_exists( 'cnl_settings' ) && ! empty( cnl_settings()['provider'] );
}

function cns_sms_text( WC_Order $order, string $key ): string {
	return trim( preg_replace( '/[ \t]+/u', ' ', strtr( cns_sms_event( $key )['text'], cns_sms_words( $order ) ) ) );
}

function cns_sms( WC_Order $order, string $key ): void {
	$event = cns_sms_event( $key );
	$phone = preg_replace( '/[\s-]/', '', cns_en_digits( $order->get_billing_phone() ) );
	if ( 'yes' !== $event['on'] || 'off' === cns_options()['sms_mode'] || ! preg_match( '/^09\d{9}$/', $phone ) ) {
		return;
	}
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
		case 'melipayamak':
			$r    = wp_remote_post( 'https://rest.payamak-panel.com/api/SendSMS/SendSMS', $args + array( 'body' => array( 'username' => $s['username'], 'password' => $s['password'], 'to' => $phone, 'from' => $s['sender'], 'text' => $text, 'isFlash' => 'false' ) ) );
			$data = json_decode( wp_remote_retrieve_body( $r ), true );
			$ok   = 1 === (int) ( $data['RetStatus'] ?? 0 );
			break;
		default:
			return new WP_Error( 'sms', 'پنل پیامک انتخاب نشده است.' );
	}
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	return $ok ? true : new WP_Error( 'sms', 'HTTP ' . wp_remote_retrieve_response_code( $r ) );
}
