<?php
/**
 * دیدن، چاپ و دریافت: /?cnf=شماره‌ی سفارش و &pdf=1. اجازه همان قانون صفحه‌ی سفارش است.
 */

defined( 'ABSPATH' ) || exit;

function cnf_url( WC_Order $order, bool $pdf = false ): string {
	return add_query_arg( array( 'cnf' => $order->get_id() ) + ( $pdf ? array( 'pdf' => 1 ) : array() ), home_url( '/' ) );
}
function cnf_can( WC_Order $order ): bool {
	return cns_is_order_buyer( $order ) || current_user_can( 'edit_shop_orders' );
}

add_action( 'template_redirect', function () {
	// phpcs:disable WordPress.Security.NonceVerification -- فقط خواندن؛ اجازه با حساب یا کوکی امضاشده‌ی همان سفارش است.
	if ( ! isset( $_GET['cnf'] ) || ! is_string( $_GET['cnf'] ) ) {
		return;
	}
	$order = wc_get_order( absint( $_GET['cnf'] ) );
	$pdf   = ! empty( $_GET['pdf'] );
	// phpcs:enable
	nocache_headers();
	header( 'Cache-Control: no-store, private, max-age=0' );
	header( 'X-Robots-Tag: noindex, nofollow' );
	header( 'Referrer-Policy: no-referrer' );
	if ( ! $order instanceof WC_Order || 'shop_order' !== $order->get_type() || ! cnf_can( $order ) ) {
		wp_die( 'این فاکتور پیدا نشد. اگر با حساب خرید کرده‌اید وارد شوید؛ وگرنه از لینک پیامک سفارش بازش کنید.', 'فاکتور', array( 'response' => 404 ) ); // وجود داشتن سفارش هم گفته نمی‌شود.
	}
	$file = $pdf ? cnf_pdf( $order ) : null;
	if ( is_string( $file ) ) {
		header( 'Content-Type: application/pdf' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Length: ' . strlen( $file ) );
		header( 'Content-Disposition: attachment; filename="classicnav-' . ( cnf_paid( $order ) ? 'invoice' : 'proforma' ) . '-' . $order->get_id() . '.pdf"' );
		echo $file; // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}
	[ $css, $html ] = cnf_paper( $order );
	[ $title ]      = cnf_state( $order, $order->get_meta( CNF_DATA ) ?: null );
	$font           = esc_url( plugins_url( 'assets/', __FILE__ ) );
	?>
<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=840"><meta name="robots" content="noindex"><title><?php echo esc_html( $title . ' سفارش ' . cnf_fa( $order->get_order_number() ) ); ?></title><style>
@font-face{font-family:Vazirmatn;src:url(<?php echo $font; // phpcs:ignore ?>Vazirmatn-Regular.ttf);font-weight:400}
@font-face{font-family:Vazirmatn;src:url(<?php echo $font; // phpcs:ignore ?>Vazirmatn-Bold.ttf);font-weight:700}
@page{size:A4;margin:14mm}
body{margin:0;background:#e9e5e3;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.bar{position:sticky;top:0;z-index:1;display:flex;flex-wrap:wrap;justify-content:center;gap:10px;padding:12px;background:#fff;font:15px/1.8 Vazirmatn,sans-serif;border-bottom:1px solid #e8e4e3}
.bar :is(a,button){display:inline-flex;align-items:center;min-height:44px;padding:0 22px;border:0;border-radius:24px;background:#f6f5f4;color:#1e1718;font:inherit;font-weight:700;text-decoration:none;cursor:pointer}
.bar :is(a,button):first-child{background:#6b1a2c;color:#fff}
.bar :is(a,button):focus-visible{outline:3px solid #b98a3e;outline-offset:3px}
.scroll{overflow-x:auto}
.sheet{box-sizing:border-box;width:210mm;min-height:297mm;margin:20px auto;padding:14mm;background:#fff;box-shadow:0 18px 50px -20px #1e171855}
.error{max-width:600px;margin:14px auto 0;padding:10px 18px;border-radius:12px;background:#fbeeee;color:#7a1f1f;font:15px/1.9 Vazirmatn,sans-serif}
@media(pointer:coarse) and (max-width:900px){.bar{gap:18px;padding:22px;font-size:28px}.bar :is(a,button){min-height:88px;padding:0 44px;border-radius:44px}}
@media print{body{background:none}.bar,.error{display:none}.scroll{overflow:visible}.sheet{width:auto;min-height:0;margin:0;padding:0;box-shadow:none}.cni thead{display:table-header-group}}
<?php echo $css; // phpcs:ignore WordPress.Security.EscapeOutput ?>
</style></head><body><div class="bar"><a href="<?php echo esc_url( cnf_url( $order, true ) ); ?>">دریافت PDF</a><button type="button" onclick="print()">چاپ</button><a href="<?php echo esc_url( cns_is_order_buyer( $order ) ? cns_order_page( $order ) : $order->get_edit_order_url() ); ?>">بازگشت به سفارش</a></div><?php echo is_wp_error( $file ) ? '<p class="error">' . esc_html( $file->get_error_message() ) . ' همین برگه را با «چاپ» و انتخاب «ذخیره به PDF» بگیرید.</p>' : ''; ?><div class="scroll"><div class="sheet"><?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput ?></div></div></body></html>
	<?php
	exit;
}, 0 );

/** دکمه‌ها در صفحه‌ی سفارش و حساب مشتری. */
add_action( 'cns_order_papers', function ( WC_Order $order ) {
	if ( ! cnf_can( $order ) ) {
		return;
	}
	$name = cnf_state( $order, $order->get_meta( CNF_DATA ) ?: null )[0];
	printf( '<div class="order-papers"><a class="button" href="%s" target="_blank" rel="noopener">دیدن و چاپ %s</a><a class="text-link" href="%s">دریافت PDF</a></div>', esc_url( cnf_url( $order ) ), esc_html( 'فاکتور فروش' === $name ? 'فاکتور' : $name ), esc_url( cnf_url( $order, true ) ) );
} );

cns_order_box( 'cnf', 'فاکتور', function ( WC_Order $order ) {
	$data = $order->get_meta( CNF_DATA );
	echo '<p>' . ( is_array( $data ) ? 'شماره: <strong dir="ltr">' . esc_html( $data['no'] ) . '</strong>، ' . esc_html( cns_jalali( (int) $data['t'], false ) ) : 'هنوز پرداختی تأیید نشده؛ فقط پیش‌فاکتور دارد.' ) . '</p>';
	printf( '<p><a class="button" target="_blank" href="%s">دیدن و چاپ</a> <a class="button" href="%s">PDF</a></p>', esc_url( cnf_url( $order ) ), esc_url( cnf_url( $order, true ) ) );
} );
