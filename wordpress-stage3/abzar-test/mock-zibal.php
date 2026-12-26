<?php
/**
 * زیبال ساختگی، فقط برای سایت‌های آزمایشی روی همین دستگاه. در mu-plugins گذاشته می‌شود. هیچ درخواستی به زیبال واقعی نمی‌رود.
 * /tmp/zb-<نام دیتابیس>/<شناسه>.json وضعیت هر تراکنش و /tmp/zb-<نام دیتابیس>/_mode.json خرابی‌های خواسته‌شده را نگه می‌دارد:
 * {"request":"down|IP|…کد","inquiry":"down|bad","verify":"down|after|کد","amount":1} — after یعنی تأیید انجام شد ولی جواب نرسید.
 */
define( 'ZBM_DIR', '/tmp/zb-' . DB_NAME );
is_dir( ZBM_DIR ) || mkdir( ZBM_DIR, 0777, true ) && chmod( ZBM_DIR, 0777 );
function zbm_get( $id ) {
	return json_decode( (string) @file_get_contents( ZBM_DIR . '/' . basename( $id ) . '.json' ), true ) ?: array();
}
function zbm_put( $id, $d ) {
	file_put_contents( ZBM_DIR . '/' . basename( $id ) . '.json', json_encode( $d ), LOCK_EX );
	@chmod( ZBM_DIR . '/' . basename( $id ) . '.json', 0666 );
}
add_filter( 'pre_http_request', function ( $p, $a, $u ) {
	if ( ! str_contains( $u, 'zibal.ir' ) ) {
		return $p;
	}
	$b    = json_decode( $a['body'], true );
	$what = basename( $u );
	$mode = zbm_get( '_mode' );
	file_put_contents( ZBM_DIR . '/log.jsonl', json_encode( array( 'what' => $what, 'body' => $b, 't' => microtime( true ), 'ssl' => $a['sslverify'] ) ) . "\n", FILE_APPEND | LOCK_EX );
	$r = fn( $x ) => array( 'response' => array( 'code' => 200, 'message' => '' ), 'body' => json_encode( $x ), 'headers' => array(), 'cookies' => array() );
	$m = $mode[ $what ] ?? '';
	if ( ! empty( $mode['sleep'] ) ) {
		usleep( (int) ( $mode['sleep'] * 1e6 ) );
	}
	if ( 'down' === $m ) {
		return new WP_Error( 'http_request_failed', 'cURL error 28: timed out' );
	}
	if ( 'bad' === $m ) {
		return array( 'response' => array( 'code' => 502, 'message' => '' ), 'body' => '<html>Bad gateway</html>', 'headers' => array(), 'cookies' => array() );
	}
	if ( is_int( $m ) ) {
		return $r( array( 'result' => $m, 'message' => 'error' ) );
	}
	if ( 'request' === $what ) {
		if ( 'zibal' !== $b['merchant'] && ! preg_match( '/^[A-Za-z0-9_-]{6,}$/', $b['merchant'] ) ) {
			return $r( array( 'result' => 102, 'message' => 'merchant not found' ) );
		}
		$id = (string) random_int( 1000000000, 9999999999 );
		zbm_put( $id, $b + array( 'status' => -1 ) );
		return $r( array( 'result' => 100, 'message' => 'success', 'trackId' => (int) $id ) );
	}
	$d = zbm_get( (string) $b['trackId'] );
	if ( ! $d || $d['merchant'] !== $b['merchant'] ) {
		return $r( array( 'result' => 203, 'message' => 'invalid trackId' ) );
	}
	$say = fn( $d, $result ) => array( 'result' => $result, 'message' => 'x', 'status' => $d['status'], 'amount' => $mode['amount'] ?? $d['amount'], 'orderId' => $d['orderId'], 'refNumber' => 1 === $d['status'] || 2 === $d['status'] ? ( $d['ref'] ?? null ) : null, 'cardNumber' => '62741****44', 'paidAt' => gmdate( 'c' ) );
	if ( 'inquiry' === $what ) {
		return $r( $say( $d, 100 ) );
	}
	if ( 1 === $d['status'] ) {
		return $r( array( 'result' => 201, 'message' => 'already verified' ) );
	}
	if ( 2 !== $d['status'] ) {
		return $r( array( 'result' => 202, 'message' => 'not paid', 'status' => $d['status'] ) );
	}
	$d['status']   = 1;
	$d['verified'] = ( $d['verified'] ?? 0 ) + 1;
	zbm_put( (string) $b['trackId'], $d );
	return 'after' === $m ? new WP_Error( 'http_request_failed', 'cURL error 56: reset' ) : $r( $say( $d, 100 ) );
}, 9, 3 );

/** صفحه‌ی بانک ساختگی: /?zbm=شناسه */
add_action( 'init', function () {
	$id = preg_replace( '/\D/', '', $_GET['zbm'] ?? '' );
	$d  = $id ? zbm_get( $id ) : array();
	if ( ! $d ) {
		return;
	}
	$do = $_GET['do'] ?? '';
	if ( '' === $do ) {
		$fa = fn( $n ) => strtr( number_format( $n ), array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ) );
		echo '<!doctype html><html lang="fa" dir="rtl"><meta name="viewport" content="width=device-width"><title>درگاه آزمایشی</title><style>body{font:16px/1.9 Vazirmatn,Tahoma,sans-serif;background:#eef1f4;margin:0;display:grid;place-items:center;min-height:100vh}main{background:#fff;padding:28px;border-radius:12px;width:min(320px,80vw);text-align:center}a{display:block;margin-top:10px;padding:12px;border-radius:8px;background:#1f5fa8;color:#fff;text-decoration:none}a+a{background:#e6e9ed;color:#333}</style><main><b>درگاه آزمایشی (ساختگی)</b><p>هیچ پول واقعی جابه‌جا نمی‌شود.</p><p>' . $fa( $d['amount'] ) . ' ریال</p><a id="ok" href="/?zbm=' . $id . '&do=2">پرداخت موفق</a><a id="no" href="/?zbm=' . $id . '&do=3">انصراف</a></main>';
		exit;
	}
	$d['status'] = (int) $do;
	if ( 2 === (int) $do ) {
		$d['ref'] = (string) random_int( 100000000, 999999999 );
	}
	zbm_put( $id, $d );
	if ( empty( $_GET['stay'] ) ) {
		wp_redirect( add_query_arg( array( 'success' => 2 === (int) $do ? 1 : 0, 'trackId' => $id, 'orderId' => $d['orderId'], 'status' => $do ), $d['callbackUrl'] ) );
	}
	exit;
}, 1 );
// مرورگر آزمون هرگز سراغ درگاه واقعی نمی‌رود.
add_filter( 'wp_redirect', fn( $to ) => preg_match( '#^https://gateway\.zibal\.ir/start/(\d+)$#', $to, $m ) ? home_url( '/?zbm=' . $m[1] ) : $to );
