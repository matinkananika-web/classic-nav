<?php
/**
 * گفت‌وگو با زیبال، مطابق ساختار رسمی: POST v1/request، رفتن به start/{trackId}، POST v1/verify و POST v1/inquiry.
 * گواهی TLS همیشه بررسی می‌شود و هیچ اطلاعات کارتی خوانده یا نگه داشته نمی‌شود.
 */

defined( 'ABSPATH' ) || exit;

const CNZB_HOST = 'https://gateway.zibal.ir';
const CNZB_TEST = 'zibal'; // مرچنت عمومی و رسمی محیط آزمایشی زیبال.

function cnzb_options(): array {
	return array_merge( array(
		'enabled'     => 'no',
		'mode'        => 'test',
		'merchant'    => '',
		'title'       => 'پرداخت آنلاین',
		'description' => 'با همه‌ی کارت‌های بانکی، در درگاه امن زیبال. پرداخت همان لحظه تأیید می‌شود.',
	), (array) get_option( 'woocommerce_' . CNZB_ID . '_settings', array() ) );
}
function cnzb_live(): bool {
	return 'live' === cnzb_options()['mode'];
}
function cnzb_merchant( bool $live ): string {
	return $live ? trim( (string) cnzb_options()['merchant'] ) : CNZB_TEST;
}
/** مرچنت واقعی وارد شده و همان کد آزمایشی نیست. */
function cnzb_merchant_ok( string $code ): bool {
	return CNZB_TEST !== strtolower( $code ) && (bool) preg_match( '/^[A-Za-z0-9_-]{6,64}$/', $code );
}

/** تومان، ریال و هزار تومان؛ مبلغ درگاه همیشه ریال و عدد صحیح است. صفر یعنی این واحد پول پشتیبانی نمی‌شود. */
function cnzb_rials( $amount, string $currency ): int {
	$times = array( 'IRR' => 1, 'IRT' => 10, 'IRHR' => 1000, 'IRHT' => 10000 )[ strtoupper( $currency ) ] ?? 0;
	return (int) round( (float) $amount * $times );
}

/** معنی کدهای زیبال برای مدیر و یادداشت سفارش. */
function cnzb_result_text( int $code ): string {
	return array(
		100 => 'موفق',
		102 => 'مرچنت پیدا نشد؛ کد مرچنت را بررسی کنید',
		103 => 'مرچنت غیرفعال است؛ وضعیت درگاه را در پنل زیبال ببینید',
		104 => 'مرچنت نامعتبر است',
		105 => 'مبلغ کمتر از کمترین مبلغ مجاز درگاه است',
		106 => 'نشانی بازگشت نامعتبر است؛ دامنه‌ی سایت باید همان دامنه‌ی ثبت‌شده در زیبال باشد',
		112 => 'موجودی کیف کارمزد زیبال کافی نیست',
		113 => 'مبلغ بیشتر از سقف تراکنش است',
		115 => 'نشانی IP سرور سایت در پنل زیبال ثبت نشده است',
		201 => 'این تراکنش قبلاً تأیید شده است',
		202 => 'پرداخت انجام نشده یا ناموفق بوده است',
		203 => 'شناسه‌ی تراکنش نامعتبر است',
	)[ $code ] ?? 'پاسخ ' . $code;
}
function cnzb_status_text( int $code ): string {
	return array(
		-1 => 'در انتظار پرداخت',
		-2 => 'خطای داخلی درگاه',
		1  => 'پرداخت و تأیید شده',
		2  => 'پرداخت شده، تأیید نشده',
		3  => 'انصراف خریدار',
		4  => 'شماره‌ی کارت نامعتبر',
		5  => 'موجودی ناکافی',
		6  => 'رمز نادرست',
		7  => 'تعداد درخواست بیش از حد',
		8  => 'تعداد پرداخت روزانه بیش از حد',
		9  => 'مبلغ پرداخت روزانه بیش از حد',
		10 => 'بانک صادرکننده نامعتبر',
		11 => 'خطای سوییچ بانک',
		12 => 'کارت در دسترس نیست',
		15 => 'وجه برگشت داده شده',
		16 => 'وجه در حال برگشت',
		18 => 'تراکنش برگشت خورده',
		21 => 'پذیرنده نامعتبر',
	)[ $code ] ?? 'وضعیت ' . $code;
}

/**
 * یک درخواست به زیبال. خطای شبکه با پاسخ منفی درگاه فرق دارد: در خطای شبکه نتیجه «معلوم نیست».
 *
 * @return array|WP_Error
 */
function cnzb_call( string $what, array $body, int $timeout = 12 ) {
	$r    = wp_remote_post( CNZB_HOST . '/v1/' . $what, array(
		'timeout'     => $timeout,
		'redirection' => 0,
		'headers'     => array( 'Content-Type' => 'application/json', 'Accept' => 'application/json' ),
		'user-agent'  => 'WooCommerce',
		'body'        => wp_json_encode( $body ),
	) );
	$code = is_wp_error( $r ) ? 0 : (int) wp_remote_retrieve_response_code( $r );
	$data = is_wp_error( $r ) ? null : json_decode( wp_remote_retrieve_body( $r ), true );
	if ( ! is_array( $data ) || ! isset( $data['result'] ) || ! is_numeric( $data['result'] ) || $code >= 500 ) {
		return new WP_Error( 'cnzb_net', is_wp_error( $r ) ? 'ارتباط با زیبال برقرار نشد' : 'پاسخ زیبال خوانا نبود (HTTP ' . $code . ')' );
	}
	return $data;
}

/** @return string|WP_Error شناسه‌ی تراکنش */
function cnzb_request( bool $live, int $rials, string $callback, string $order_id, string $text, string $mobile = '' ) {
	$body = array( 'merchant' => cnzb_merchant( $live ), 'amount' => $rials, 'callbackUrl' => $callback, 'orderId' => $order_id, 'description' => $text );
	if ( preg_match( '/^09\d{9}$/', $mobile ) ) {
		$body['mobile'] = $mobile;
	}
	$r = cnzb_call( 'request', $body, 15 ); // تکرار خودکار ندارد تا دو تراکنش ساخته نشود.
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	$track = isset( $r['trackId'] ) && is_scalar( $r['trackId'] ) ? (string) $r['trackId'] : '';
	if ( 100 !== (int) $r['result'] || ! preg_match( '/^\d{1,20}$/', $track ) ) {
		return new WP_Error( 'cnzb_no', cnzb_result_text( (int) $r['result'] ), array( 'result' => (int) $r['result'] ) );
	}
	return $track;
}
function cnzb_start_url( string $track ): string {
	return CNZB_HOST . '/start/' . rawurlencode( $track );
}
