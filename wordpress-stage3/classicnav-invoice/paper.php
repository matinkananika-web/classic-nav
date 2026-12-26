<?php
/**
 * خود برگه. یک HTML برای چاپ مرورگر و PDF؛ چیدمان جدولی است چون سازنده‌ی PDF فقط همان را درست می‌فهمد.
 */

defined( 'ABSPATH' ) || exit;

function cnf_fa( $n ): string {
	return cns_fa_digits( (string) $n );
}
function cnf_money( $n ): string {
	return cnf_fa( number_format( (float) $n, 0, '.', '٬' ) );
}

/** عکس کوچک کالا از فایل روی هاست؛ هیچ نشانی بیرونی خوانده نمی‌شود. */
function cnf_photo( ?WC_Product $product, bool $pdf ): string {
	$id = $product ? (int) $product->get_image_id() : 0;
	if ( ! $id ) {
		return '';
	}
	if ( ! $pdf ) {
		return (string) wp_get_attachment_image_url( $id, 'woocommerce_gallery_thumbnail' );
	}
	$full = (string) get_attached_file( $id );
	// قالب اندازه‌ی ووکامرس را نمی‌سازد؛ اولین اندازه‌ی کوچکی که هست کافی است تا عکس بزرگ وارد فاکتور نشود.
	$size = image_get_intermediate_size( $id, 'woocommerce_gallery_thumbnail' ) ?: image_get_intermediate_size( $id, 'classicnav-small' ) ?: image_get_intermediate_size( $id, 'medium' );
	$file = $size && $full ? path_join( dirname( $full ), $size['file'] ) : $full;
	return is_file( $file ) ? cnf_flat( $file ) : '';
}

/** عکس‌های دورِ شفاف (سکه‌ها) روی سفید می‌نشینند؛ سازنده‌ی PDF شفافیت WebP را سیاه نشان می‌دهد. */
function cnf_flat( string $file ): string {
	$raw = function_exists( 'imagecreatefromstring' ) && filesize( $file ) < 8 * MB_IN_BYTES ? imagecreatefromstring( (string) file_get_contents( $file ) ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions -- فایل روی همین هاست است.
	if ( ! $raw ) {
		return $file;
	}
	$w    = imagesx( $raw );
	$h    = imagesy( $raw );
	$fit  = min( 1, 320 / max( $w, $h ) ); // در فاکتور حدود ۱٫۴ سانتی‌متر چاپ می‌شود.
	$page = imagecreatetruecolor( max( 1, (int) round( $w * $fit ) ), max( 1, (int) round( $h * $fit ) ) );
	imagefill( $page, 0, 0, imagecolorallocate( $page, 255, 255, 255 ) );
	imagecopyresampled( $page, $raw, 0, 0, 0, 0, imagesx( $page ), imagesy( $page ), $w, $h );
	ob_start();
	imagejpeg( $page, null, 90 );
	return 'data:image/jpeg;base64,' . base64_encode( (string) ob_get_clean() ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
}

/** [عنوان، وضعیت، رنگ، شماره یا خالی، تاریخ] */
function cnf_state( WC_Order $order, ?array $data ): array {
	$when = fn( $t ) => cns_jalali( (int) $t, false );
	$made = $order->get_date_created() ? $order->get_date_created()->getTimestamp() : time();
	if ( $data && $order->has_status( 'refunded' ) ) {
		return array( 'فاکتور فروش', 'وجه این فاکتور بازگردانده شده است', '#7a1f1f', $data['no'], $when( $data['t'] ) );
	}
	if ( $data && $order->has_status( 'cn-returned' ) ) {
		return array( 'فاکتور فروش', 'کالای این فاکتور مرجوع شده است', '#7a1f1f', $data['no'], $when( $data['t'] ) );
	}
	if ( $data && cnf_paid( $order ) ) {
		return array( 'فاکتور فروش', 'پرداخت‌شده', '#2d5433', $data['no'], $when( $data['t'] ) );
	}
	if ( $order->has_status( 'cancelled' ) ) {
		return array( 'پیش‌فاکتور', 'سفارش لغو شده است', '#7a1f1f', '', $when( $made ) );
	}
	return array( 'پیش‌فاکتور', 'پرداخت‌نشده', '#8a5a12', '', $when( $made ) );
}

function cnf_person( string $title, array $rows ): string {
	$html = '';
	foreach ( array_filter( $rows, fn( $v ) => '' !== trim( (string) $v ) ) as $label => $value ) {
		$html .= is_int( $label ) ? '<div class="who">' . esc_html( $value ) . '</div>' : '<div><span class="label">' . esc_html( $label ) . ':</span> ' . esc_html( cnf_fa( $value ) ) . '</div>';
	}
	return '<div class="kicker">' . esc_html( $title ) . '</div>' . $html;
}

/** @return array{0:string,1:string} [سبک، بدنه] */
function cnf_paper( WC_Order $order, bool $pdf = false ): array {
	$data   = cnf_issue( $order );
	$seller = $data['seller'] ?? cnf_options();
	$codes  = $data['codes'] ?? cnf_codes( $order );
	[ $title, $state, $color, $no, $date ] = cnf_state( $order, $data );
	$logo   = $pdf ? __DIR__ . '/assets/logo.png' : plugins_url( 'assets/logo.png', __FILE__ );
	$css    = '
	.cni,.cni td,.cni th{line-height:1.9}
	.cni{direction:rtl;font-family:vazirmatn,Vazirmatn,sans-serif;color:#1e1718;font-size:9.5pt}
	.cni table{width:100%;border-collapse:collapse}
	.cni td,.cni th{vertical-align:top;text-align:right;padding:0}
	.cni .label,.cni .soft{color:#665c5e}
	.cni .top td{vertical-align:middle;padding-bottom:12pt}
	.cni .title{text-align:left;font-size:17pt;font-weight:bold;color:#6b1a2c;line-height:1.5}
	.cni .rule{height:2pt;background:#6b1a2c;font-size:1pt;line-height:2pt}
	.cni .rule-gold{height:1pt;background:#c9a86a;font-size:1pt;line-height:1pt}
	.cni .facts td{padding:10pt 0;width:25%}
	.cni .facts .label{display:block;font-size:8.5pt}
	.cni .facts b{font-size:10.5pt}
	.cni .people td{width:50%;padding:12pt 14pt;background:#f6f5f4}
	.cni .people td.gap{width:10pt;background:none;padding:0}
	.cni .kicker{color:#96702f;font-weight:bold;font-size:9pt}
	.cni .who{font-weight:bold;font-size:11pt}
	.cni .items{margin-top:16pt}
	.cni .items th{padding:7pt 5pt;background:#6b1a2c;color:#fff;font-size:8.5pt;font-weight:bold}
	.cni .items td{padding:8pt 5pt;border-bottom:.6pt solid #dcd6d4;vertical-align:middle}
	.cni .items tr{page-break-inside:avoid}
	.cni .items .num{text-align:left;white-space:nowrap}
	.cni .items .mid{text-align:center}
	.cni .items .name{font-weight:bold;font-size:10pt}
	.cni .items .soft{font-size:8.5pt}
	.cni .sums{margin-top:14pt;page-break-inside:avoid}
	.cni .sums .totals td{padding:5pt 12pt;background:#f6f5f4}
	.cni .sums .totals .num{text-align:left;font-weight:bold}
	.cni .sums .totals .final td{background:#6b1a2c;color:#fff;font-size:11.5pt;font-weight:bold;padding:9pt 12pt}
	.cni .stamp{font-size:13pt;font-weight:bold}
	.cni .note{margin-top:16pt;color:#665c5e;font-size:8.5pt}
	.cni .is-test{margin-bottom:10pt;padding:6pt 12pt;background:#fbeeee;color:#7a1f1f;font-weight:bold;text-align:center}
	';
	$html   = '<div class="cni">';
	if ( cnf_test( $order ) ) {
		$html .= '<div class="is-test">نمونه‌ی آزمایشی؛ پرداخت واقعی انجام نشده و این برگه اعتبار مالی ندارد.</div>';
	}
	$html .= '<table class="top"><tr><td style="width:55%"><img src="' . esc_attr( $logo ) . '" style="width:150pt" alt="کلاسیک ناو"></td><td class="title">' . esc_html( $title ) . '</td></tr></table><div class="rule">&nbsp;</div><div class="rule-gold" style="margin-top:1.5pt">&nbsp;</div>';

	$facts = array_filter( array( 'شماره فاکتور' => $no ? '<bdi dir="ltr">' . esc_html( preg_match( '/[A-Z]/i', $no ) ? $no : cnf_fa( $no ) ) . '</bdi>' : '', 'شماره سفارش' => esc_html( cnf_fa( $order->get_order_number() ) ), ( $no ? 'تاریخ صدور' : 'تاریخ سفارش' ) => esc_html( $date ), 'وضعیت پرداخت' => '<span style="color:' . $color . '">' . esc_html( $state ) . '</span>' ) );
	$html .= '<table class="facts"><tr>';
	foreach ( $facts as $label => $value ) {
		$html .= '<td><span class="label">' . esc_html( $label ) . '</span><br><b>' . $value . '</b></td>';
	}
	$html .= '</tr></table>';

	$buyer = trim( $order->get_formatted_billing_full_name() );
	$to    = trim( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() );
	$place = cns_order_address( $order );
	$html .= '<table class="people"><tr><td>' . cnf_person( 'فروشنده', array( $seller['name'], 'کد ملی یا شناسه‌ی ملی' => $seller['national'], 'شماره‌ی اقتصادی' => $seller['economic'], 'تلفن' => $seller['phone'], 'نشانی' => $seller['address'], 'کد پستی' => $seller['postcode'] ) ) . '</td><td class="gap"></td><td>'
		. cnf_person( 'خریدار', array( $buyer, 'موبایل' => $order->get_billing_phone(), 'تحویل‌گیرنده' => $to !== $buyer ? trim( $to . '، ' . $order->get_shipping_phone(), '، ' ) : '', 'نشانی' => '' !== $place ? $place : $order->get_billing_address_1(), 'کد پستی' => $order->get_shipping_postcode() ? $order->get_shipping_postcode() : $order->get_billing_postcode() ) ) . '</td></tr></table>';

	$cut   = (float) $order->get_total_discount() > 0;
	$html .= '<table class="items"><thead><tr><th class="mid" style="width:5%">#</th><th style="width:11%"></th><th>کالا</th><th class="mid" style="width:9%">تعداد</th><th class="num" style="width:' . ( $cut ? 14 : 18 ) . '%">قیمت واحد</th>' . ( $cut ? '<th class="num" style="width:12%">تخفیف</th>' : '' ) . '<th class="num" style="width:' . ( $cut ? 15 : 19 ) . '%">جمع</th></tr></thead><tbody>';
	$i     = 0;
	foreach ( $order->get_items() as $id => $line ) {
		$product          = $line->get_product();
		$qty              = max( 1, (int) $line->get_quantity() );
		[ $code, $serial ] = $codes[ $id ] ?? array( '', '' );
		$photo            = cnf_photo( $product ? $product : null, $pdf );
		$under            = implode( '<br>', array_filter( array( $code ? 'کد کالا: <bdi dir="ltr">' . esc_html( $code ) . '</bdi>' : '', $serial ? 'شماره سریال: <bdi dir="ltr">' . esc_html( $serial ) . '</bdi>' : '' ) ) );
		$html            .= '<tr><td class="mid soft">' . cnf_fa( ++$i ) . '</td><td class="mid">' . ( $photo ? '<img src="' . esc_attr( $photo ) . '" alt="" style="width:40pt">' : '' ) . '</td><td><span class="name">' . esc_html( cnf_fa( $line->get_name() ) ) . '</span>' . ( $under ? '<br><span class="soft">' . $under . '</span>' : '' ) . '</td><td class="mid">' . cnf_fa( $qty ) . '</td><td class="num">' . cnf_money( $line->get_subtotal() / $qty ) . '</td>' . ( $cut ? '<td class="num">' . ( $line->get_subtotal() > $line->get_total() ? cnf_money( $line->get_subtotal() - $line->get_total() ) : '' ) . '</td>' : '' ) . '<td class="num"><b>' . cnf_money( $line->get_total() ) . '</b></td></tr>';
	}
	$html .= '</tbody></table>';

	[ $way, $free, $cost ] = cns_order_shipping( $order );
	$sums = array( 'جمع کالاها' => cnf_money( $order->get_subtotal() ) );
	if ( $cut ) {
		$sums['تخفیف'] = cnf_money( $order->get_total_discount() );
	}
	foreach ( $order->get_fees() as $fee ) {
		$sums[ $fee->get_name() ] = cnf_money( $fee->get_total() );
	}
	if ( '' !== $way ) {
		$sums[ 'ارسال با ' . $way ] = $cost > 0 ? cnf_money( $cost ) : $free;
	}
	$rows = '';
	foreach ( $sums as $label => $value ) {
		$rows .= '<tr><td>' . esc_html( $label ) . '</td><td class="num">' . esc_html( $value ) . '</td></tr>';
	}
	$back = (float) $order->get_total_refunded();
	$ref  = cnf_paid( $order ) || $data ? $order->get_transaction_id() : '';
	$html .= '<table class="sums"><tr><td style="width:46%;padding-top:6pt"><span class="stamp" style="color:' . $color . '">' . esc_html( $state ) . '</span>' . ( $order->get_payment_method_title() ? '<br><span class="label">روش پرداخت:</span> ' . esc_html( $order->get_payment_method_title() ) : '' ) . ( $ref ? '<br><span class="label">شماره پیگیری:</span> <bdi dir="ltr">' . esc_html( cnf_fa( $ref ) ) . '</bdi>' : '' ) . ( $data && $order->get_date_paid() ? '<br><span class="label">زمان تأیید پرداخت:</span> ' . esc_html( cns_jalali( $order->get_date_paid()->getTimestamp() ) ) : '' ) . ( $back > 0 ? '<br><span class="label">بازپرداخت‌شده:</span> ' . esc_html( cnf_money( $back ) ) . ' تومان' : '' ) . '</td><td style="width:54%"><table class="totals">' . $rows . '<tr class="final"><td>مبلغ نهایی</td><td class="num">' . esc_html( cnf_money( $order->get_total() ) ) . ' تومان</td></tr></table></td></tr></table>';
	$html .= '<div class="note">همه‌ی مبلغ‌ها به تومان است.' . ( $data ? '' : ' این برگه پیش‌فاکتور است و به معنی پرداخت یا فروش قطعی نیست.' ) . ( '' !== $seller['note'] ? '<br>' . nl2br( esc_html( $seller['note'] ) ) : '' ) . '</div></div>';
	return array( $css, $html );
}

/** فایل PDF، یا WP_Error اگر هاست چیزی کم داشته باشد. @return string|WP_Error */
function cnf_pdf( WC_Order $order ) {
	if ( ! extension_loaded( 'mbstring' ) || ! extension_loaded( 'gd' ) ) {
		return new WP_Error( 'cnf', 'افزونه‌ی mbstring یا gd در PHP هاست روشن نیست.' );
	}
	$temp = get_temp_dir() . 'cnf-' . substr( wp_hash( 'cnf' ), 0, 12 );
	if ( ! wp_mkdir_p( $temp ) ) {
		return new WP_Error( 'cnf', 'پوشه‌ی موقت هاست قابل نوشتن نیست.' );
	}
	require_once __DIR__ . '/lib/autoload.php';
	wp_raise_memory_limit( 'admin' );
	ini_set( 'pcre.backtrack_limit', (string) max( 10000000, (int) ini_get( 'pcre.backtrack_limit' ) ) ); // phpcs:ignore WordPress.PHP.IniSet -- فاکتور چندصفحه‌ای با عکس از سقف پیش‌فرض mPDF بزرگ‌تر می‌شود.
	[ $css, $html ] = cnf_paper( $order, true );
	$title          = cnf_state( $order, cnf_issue( $order ) );
	try {
		$pdf = new \Mpdf\Mpdf( array(
			'mode'             => 'utf-8',
			'format'           => 'A4',
			'margin_left'      => 14,
			'margin_right'     => 14,
			'margin_top'       => 14,
			'margin_bottom'    => 18,
			'margin_footer'    => 8,
			'tempDir'          => $temp,
			'fontDir'          => array( __DIR__ . '/assets' ),
			'fontdata'         => array( 'vazirmatn' => array( 'R' => 'Vazirmatn-Regular.ttf', 'B' => 'Vazirmatn-Bold.ttf', 'useOTL' => 0xFF, 'useKashida' => 0 ) ),
			'default_font'     => 'vazirmatn',
			'backupSubsFont'   => array( 'vazirmatn' ),
			'autoScriptToLang' => false,
			'autoLangToFont'   => false,
		) );
		$pdf->SetDirectionality( 'rtl' );
		$pdf->SetTitle( $title[0] . ' ' . $order->get_order_number() );
		$pdf->SetAuthor( cnf_options()['name'] );
		$pdf->SetHTMLFooter( '<table style="width:100%;font-family:vazirmatn;font-size:8pt;color:#665c5e;border-top:.6pt solid #c9a86a" dir="rtl"><tr><td style="text-align:right;padding-top:4pt">' . esc_html( $title[0] . '، سفارش ' . cnf_fa( $order->get_order_number() ) ) . '</td><td style="text-align:left;padding-top:4pt">صفحه‌ی {PAGENO} از {nbpg}</td></tr></table>' );
		$pdf->defaultPageNumStyle = 'persian';
		$pdf->WriteHTML( $css, \Mpdf\HTMLParserMode::HEADER_CSS );
		$pdf->WriteHTML( $html, \Mpdf\HTMLParserMode::HTML_BODY );
		return $pdf->Output( '', \Mpdf\Output\Destination::STRING_RETURN );
	} catch ( \Throwable $e ) {
		wc_get_logger()->error( 'PDF: ' . $e->getMessage(), array( 'source' => 'classicnav-invoice' ) );
		return new WP_Error( 'cnf', 'ساخت PDF انجام نشد.' );
	}
}
