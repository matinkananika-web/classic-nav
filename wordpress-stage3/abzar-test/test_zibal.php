<?php
/** موتور پرداخت زیبال و رزرو کالا، با زیبال ساختگی: wp eval-file test_zibal.php */
$GLOBALS['ok'] = $GLOBALS['bad'] = 0;
function t( $name, $is, $more = '' ) {
	$is ? ++$GLOBALS['ok'] : ++$GLOBALS['bad'];
	echo ( $is ? '  ok  ' : 'FAIL  ' ) . $name . ( $is ? '' : '  → ' . ( is_string( $more ) ? $more : wp_json_encode( $more, JSON_UNESCAPED_UNICODE ) ) ) . "\n";
}
function mode( array $m = array() ) { zbm_put( '_mode', $m ); }
if ( '127.0.0.1' !== wp_parse_url( home_url(), PHP_URL_HOST ) || ! defined( 'ZBM_DIR' ) ) { exit( "فقط روی نسخه‌ی آزمایشی این دستگاه.\n" ); }
wc_load_cart();
update_option( 'blog_public', '0' );
update_option( 'woocommerce_cnzb_settings', array( 'enabled' => 'yes', 'mode' => 'test' ) );
mode();
$made = array();
function item( int $stock = 1, string $price = '1500000' ): WC_Product {
	$p = new WC_Product_Simple();
	$p->set_props( array( 'name' => 'کالای آزمون پرداخت', 'regular_price' => $price, 'manage_stock' => true, 'stock_quantity' => $stock, 'status' => 'publish' ) );
	$p->save();
	$GLOBALS['made'][] = $p->get_id();
	return wc_get_product( $p->get_id() );
}
function buy( WC_Product $p, string $method = 'cnzb', int $qty = 1 ): array {
	$o = wc_create_order();
	$o->add_product( $p, $qty );
	$o->set_address( array( 'first_name' => 'آزمون', 'last_name' => 'پرداخت', 'phone' => '09120000000' ), 'billing' );
	$o->set_payment_method( WC()->payment_gateways()->payment_gateways()[ $method ] );
	$o->calculate_totals();
	$o->save();
	do_action( 'woocommerce_checkout_order_created', $o );
	$r = WC()->payment_gateways()->payment_gateways()[ $method ]->process_payment( $o->get_id() );
	return array( $o->get_id(), $r['redirect'] );
}
function o( $id ): WC_Order { clean_post_cache( $id ); WC_Cache_Helper::invalidate_cache_group( 'orders' ); return wc_get_order( $id ); }
function left( WC_Product $p ) { wp_cache_flush(); return (int) wc_get_product( $p->get_id() )->get_stock_quantity(); }
function tx( $id ) { return cnzb_of( $id )[0] ?? null; }
function bank( $id, int $status ) { $x = tx( $id )->track; $d = zbm_get( $x ); $d['status'] = $status; $d['ref'] = '55' . $id; zbm_put( $x, $d ); return $x; }
function past( $id, int $sec = 3600 ) { // زمان این سفارش را عقب می‌برد.
	global $wpdb; $o = o( $id ); $o->update_meta_data( CNS_HOLD, time() - 5 ); $o->save_meta_data();
	$wpdb->query( "UPDATE {$wpdb->prefix}cnzb_tx SET created = created - $sec, checked = 0 WHERE order_id = $id" );
}
function verified( $track ) { return (int) ( zbm_get( $track )['verified'] ?? 0 ); }
function notes( $id ) { return implode( "\n", array_map( fn( $n ) => $n->content, wc_get_order_notes( array( 'order_id' => $id ) ) ) ); }

echo "— رفتن به درگاه\n";
$p = item(); [ $id, $url ] = buy( $p ); $x = tx( $id );
t( 'نشانی رسمی درگاه', "https://gateway.zibal.ir/start/{$x->track}" === $url, $url );
$sent = zbm_get( $x->track );
t( 'تومان به ریال: ۱٬۵۰۰٬۰۰۰ تومان = ۱۵٬۰۰۰٬۰۰۰ ریال', 15000000 === $sent['amount'], $sent );
t( 'شماره‌ی سفارش فرستاده شد', (string) $id === $sent['orderId'] );
t( 'مرچنت آزمایشی', 'zibal' === $sent['merchant'] );
t( 'سفارش در انتظار پرداخت و کالا رزرو', o( $id )->has_status( 'cn-pay' ) && 0 === left( $p ) );
t( 'مهلت ۱۵ دقیقه', abs( cns_due( o( $id ) ) - time() - 900 ) < 10, cns_due( o( $id ) ) - time() );
t( 'رفتن دوباره همان تراکنش است، نه تراکنش تازه', cnzb_start( o( $id ) ) === $url && 1 === count( cnzb_of( $id ) ) );

echo "— پرداخت موفق\n";
$track = bank( $id, 2 );
cnzb_settle( tx( $id ), 'paid' ); $o = o( $id );
t( 'پرداخت‌شده، خودکار', $o->has_status( 'processing' ) && $o->get_date_paid(), $o->get_status() . notes( $id ) );
t( 'شماره پیگیری و شناسه ثبت شد', "55$id" === $o->get_transaction_id() && $track === $o->get_meta( '_cnzb_track' ) );
t( 'تأیید با امضا و از درگاه', 'gateway' === cns_paid_info( $o )['how'] );
cnzb_settle( tx( $id ), 'paid' ); cnzb_settle( tx( $id ) );
t( 'بازگشت تکراری: فقط یک verify', 1 === verified( $track ) );
t( 'پرداخت دوباره‌ی سفارش پرداخت‌شده ممکن نیست', is_wp_error( cnzb_start( o( $id ) ) ) );
t( 'شماره‌ی کارت در هیچ جای سایت نیست', ! $GLOBALS['wpdb']->get_var( "SELECT 1 FROM {$GLOBALS['wpdb']->prefix}wc_orders_meta WHERE meta_value LIKE '%62741%' LIMIT 1" ) );

echo "— انصراف و تلاش دوباره\n";
$p = item(); [ $id, $url ] = buy( $p ); $a = bank( $id, 3 );
cnzb_settle( tx( $id ), 'back' );
t( 'انصراف: پرداخت‌نشده، رزرو تا پایان مهلت مانده', 'failed' === tx( $id )->state && o( $id )->has_status( 'cn-pay' ) && 0 === left( $p ) );
$url2 = cnzb_start( o( $id ) );
t( 'تلاش دوباره تراکنش تازه می‌سازد', is_string( $url2 ) && $url2 !== $url && 2 === count( cnzb_of( $id ) ) );
$b = bank( $id, 2 ); cnzb_settle( tx( $id ), 'paid' );
t( 'تلاش دوم موفق شد', o( $id )->has_status( 'processing' ) && 1 === verified( $b ) && 0 === verified( $a ) );

echo "— رمز غلط و موجودی ناکافی\n";
foreach ( array( 5, 6 ) as $s ) { $p = item(); [ $id ] = buy( $p ); bank( $id, $s ); cnzb_settle( tx( $id ), 'back' ); t( "وضعیت $s ناموفق ثبت شد", 'failed' === tx( $id )->state && ! o( $id )->get_date_paid() ); }

echo "— نشانی بازگشت جعلی\n";
$p = item(); [ $id ] = buy( $p );
cnzb_settle( tx( $id ), 'paid' );
t( 'success=1 بدون پول، پرداخت حساب نمی‌شود', o( $id )->has_status( 'cn-pay' ) && 'open' === tx( $id )->state, tx( $id ) );

echo "— مبلغ یا سفارش ناهمخوان\n";
bank( $id, 2 ); mode( array( 'amount' => 10000 ) ); cnzb_settle( tx( $id ), 'paid' );
t( 'مبلغ کمتر پذیرفته نشد و verify نرفت', 'wrong' === tx( $id )->state && 0 === verified( tx( $id )->track ) && ! o( $id )->is_paid(), tx( $id ) );
mode();
$p = item(); [ $id ] = buy( $p ); $x = bank( $id, 2 ); $d = zbm_get( $x ); $d['orderId'] = '1'; zbm_put( $x, $d ); cnzb_settle( tx( $id ), 'paid' );
t( 'تراکنش سفارش دیگر پذیرفته نشد', 'wrong' === tx( $id )->state && ! o( $id )->is_paid() );

echo "— قطع اینترنت\n";
$p = item(); [ $id ] = buy( $p ); $x = bank( $id, 2 );
mode( array( 'inquiry' => 'down', 'verify' => 'down' ) ); cnzb_settle( tx( $id ), 'paid' );
t( 'جواب نیامد: نامعلوم', 'unknown' === tx( $id )->state && o( $id )->has_status( 'cn-pay' ) );
$e = cnzb_start( o( $id ) );
t( 'تا روشن نشدن وضعیت، پول تازه گرفته نمی‌شود', is_wp_error( $e ) && 'wait' === $e->get_error_code() );
past( $id ); cns_holds_run( true );
t( 'با پایان مهلت هم کالا آزاد نمی‌شود', o( $id )->has_status( 'cn-pay' ) && 0 === left( $p ) );
t( 'خریدار نمی‌تواند روش را عوض کند یا لغو کند', ! cns_droppable( o( $id ) ) && ! cns_other_ways( o( $id ) ) );
mode(); $GLOBALS['wpdb']->query( "UPDATE {$GLOBALS['wpdb']->prefix}cnzb_tx SET checked = 0 WHERE order_id = $id" ); cnzb_recheck();
t( 'بررسی خودکار بعدی پرداخت را ثبت کرد', o( $id )->has_status( 'processing' ) && 1 === verified( $x ), tx( $id ) );
$p = item(); [ $id ] = buy( $p ); $x = bank( $id, 2 );
mode( array( 'verify' => 'after' ) ); cnzb_settle( tx( $id ), 'paid' );
t( 'verify انجام شد ولی جواب گم شد: نامعلوم', 'unknown' === tx( $id )->state );
mode(); cnzb_settle( tx( $id ) );
t( 'دفعه‌ی بعد از استعلام فهمید و دوباره verify نکرد', o( $id )->has_status( 'processing' ) && 1 === verified( $x ) );
$p = item(); [ $id ] = buy( $p ); $x = bank( $id, 2 ); mode( array( 'inquiry' => 'bad' ) ); cnzb_settle( tx( $id ), 'paid' );
t( 'پاسخ خراب (502) هم نامعلوم است', 'unknown' === tx( $id )->state ); mode();
$p = item(); mode( array( 'request' => 'down' ) ); [ $id, $url ] = buy( $p ); mode();
t( 'درگاه جواب نداد: سفارش می‌ماند و به صفحه‌ی سفارش می‌رود', str_contains( $url, 'cn=gate' ) && o( $id )->has_status( 'cn-pay' ) && ! tx( $id ) );
t( 'و از همان صفحه می‌شود پرداخت کرد', is_string( cnzb_start( o( $id ) ) ) );
$p = item(); mode( array( 'request' => 115 ) ); [ $id ] = buy( $p ); mode();
t( 'خطای IP ثبت‌نشده به مدیر گفته می‌شود', str_contains( notes( $id ), 'IP' ) );

echo "— خریدار صفحه‌ی بانک را بست (بازگشت ناقص)\n";
$p = item(); [ $id ] = buy( $p ); $x = bank( $id, 2 ); past( $id, 180 ); cnzb_recheck();
t( 'بدون بازگشت هم خودکار تأیید شد', o( $id )->has_status( 'processing' ), tx( $id ) );
$p = item(); [ $id ] = buy( $p ); past( $id, 1200 ); cns_holds_run( true );
t( 'پرداخت‌نکرده: سفارش لغو و کالا آزاد', o( $id )->has_status( 'cancelled' ) && 1 === left( $p ), o( $id )->get_status() . wp_json_encode( tx( $id ) ) );
$p = item(); [ $id ] = buy( $p ); past( $id, 60 ); cns_holds_run( true );
t( 'اگر همین الان در صفحه‌ی بانک است، چند دقیقه صبر می‌شود', o( $id )->has_status( 'cn-pay' ) && 0 === left( $p ) );

echo "— بازگشت دیرهنگام\n";
$p = item(); [ $id ] = buy( $p ); past( $id, 1200 ); cns_holds_run( true ); $x = bank( $id, 2 );
cnzb_settle( tx( $id ), 'paid' );
t( 'کالا هنوز موجود: سفارش زنده و پرداخت تأیید شد', o( $id )->has_status( 'processing' ) && 0 === left( $p ) && 1 === verified( $x ), o( $id )->get_status() . tx( $id )->state );
$p = item(); [ $id ] = buy( $p ); past( $id, 1200 ); cns_holds_run( true ); [ $id2 ] = buy( $p ); $x = bank( $id, 2 );
cnzb_settle( tx( $id ), 'paid' );
t( 'کالا به نفر بعد رسیده: پول تأیید نشد', 'late' === tx( $id )->state && 0 === verified( $x ) && o( $id )->has_status( 'cancelled' ) && 0 === left( $p ), array( tx( $id ), left( $p ) ) );
t( 'سفارش نفر دوم دست‌نخورده', o( $id2 )->has_status( 'cn-pay' ) );
t( 'در میز سفارش‌ها دیده می‌شود', in_array( $id, cnzb_open_cases(), true ) );
t( 'پیامک پرداخت دیرهنگام', str_contains( notes( $id ), 'پرداخت دیرهنگام' ), notes( $id ) );
$p = item(); [ $id ] = buy( $p ); past( $id, 1200 ); cns_holds_run( true ); $x = bank( $id, 2 ); $GLOBALS['wpdb']->query( "UPDATE {$GLOBALS['wpdb']->prefix}cnzb_tx SET checked = 0, created = created - 9000 WHERE order_id = $id" ); cnzb_recheck();
t( 'پرداخت دیرهنگام بی‌بازگشت هم پیدا شد', o( $id )->has_status( 'processing' ) );

echo "— عوض کردن روش و پرداخت دوباره\n";
$p = item(); [ $id ] = buy( $p ); $o = o( $id ); do_action( 'cns_ask_gateway', $o, 'drop' ); $o = o( $id );
t( 'تراکنش باز، با خواست خریدار بسته می‌شود', 'failed' === tx( $id )->state && isset( cns_other_ways( $o )['cncr'] ), array_keys( cns_other_ways( $o ) ) );
$o->set_payment_method( 'cncr' ); $o->save(); $o->update_meta_data( '_cncr_receipt', 'x' ); $o->update_status( 'cn-review' );
$x = bank( $id, 2 ); cnzb_settle( tx( $id ), 'paid' );
t( 'رسید رسیده و پول درگاه هم آمد: پول دوم گرفته نمی‌شود', 'late' === tx( $id )->state && 0 === verified( $x ) && o( $id )->has_status( 'cn-review' ) );
past( $id ); cns_holds_run( true );
t( 'سفارش رسیددار آزاد نمی‌شود', o( $id )->has_status( 'cn-review' ) && 0 === left( $p ) );

echo "— کارت به کارت بی‌رسید\n";
update_option( 'woocommerce_cncr_settings', array_merge( (array) get_option( 'woocommerce_cncr_settings', array() ), array( 'enabled' => 'yes' ) ) );
$p = item(); [ $id ] = buy( $p, 'cncr' );
t( 'مهلت ۳۰ دقیقه', abs( cns_due( o( $id ) ) - time() - 1800 ) < 10 );
$o = o( $id ); $o->update_meta_data( CNS_HOLD, time() - 5 ); $o->save_meta_data(); cns_holds_run( true );
t( 'بی‌رسید: لغو و آزاد', o( $id )->has_status( 'cancelled' ) && 1 === left( $p ) );
cns_holds_run( true ); cns_restock_once( $id );
t( 'موجودی دو بار برنمی‌گردد', 1 === left( $p ) );

echo "— اجازه‌ها و تنظیمات\n";
t( 'کد مرچنت «zibal» در حالت واقعی پذیرفته نیست', ! cnzb_merchant_ok( 'zibal' ) && ! cnzb_merchant_ok( '' ) && cnzb_merchant_ok( '5f1a2b3c4d5e6f7a8b9c0d1e' ) );
$g = fn() => ( new CNZB_Gateway() )->is_available();
wp_set_current_user( 0 ); update_option( 'blog_public', '1' );
t( 'حالت آزمایشی در سایت باز به مشتری نشان داده نمی‌شود', ! $g() ); update_option( 'blog_public', '0' ); t( 'در سایت بسته نشان داده می‌شود', $g() );
update_option( 'woocommerce_cnzb_settings', array( 'enabled' => 'yes', 'mode' => 'live', 'merchant' => '' ) ); t( 'حالت واقعی بدون مرچنت خاموش است', ! $g() );
update_option( 'woocommerce_cnzb_settings', array( 'enabled' => 'no', 'mode' => 'test' ) ); t( 'از پیشخوان خاموش می‌شود', ! $g() );
update_option( 'woocommerce_cnzb_settings', array( 'enabled' => 'yes', 'mode' => 'test' ) );
t( 'واحدها', 10 === cnzb_rials( 1, 'IRT' ) && 1 === cnzb_rials( 1, 'IRR' ) && 0 === cnzb_rials( 1, 'USD' ) );
$log = array_map( fn( $l ) => json_decode( $l, true ), file( ZBM_DIR . '/log.jsonl' ) );
t( 'TLS همیشه بررسی می‌شود', ! array_filter( $log, fn( $l ) => ! $l['ssl'] ) );

foreach ( $made as $x ) { wp_delete_post( $x, true ); }
echo "\n{$GLOBALS['ok']} درست، {$GLOBALS['bad']} خطا\n";
exit( $GLOBALS["bad"] ? 1 : 0 );
