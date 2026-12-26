<?php
/**
 * مسیر خرید: سبد، مشخصات گیرنده، مرور، پرداخت و صفحه‌ی سفارش؛ و صفحه‌ی پیگیری.
 * خانه‌های فرم، قیمت، موجودی، مهلت، پرداخت و مسیر سفارش همه در افزونه‌ی «هسته‌ی فروشگاه» و در سرور تصمیم گرفته می‌شود؛ اینجا فقط ظاهر است.
 */

defined( 'ABSPATH' ) || exit;

/** این قالب با هسته‌ی فروشگاه نسخه‌ی ۲ به بعد کار می‌کند. */
function classicnav_shop_ready(): bool {
	return function_exists( 'cns_path' ) && function_exists( 'cns_once_field' ) && function_exists( 'cns_parcel' );
}
add_action( 'admin_notices', function () {
	if ( ! classicnav_shop_ready() && class_exists( 'WooCommerce' ) && current_user_can( 'activate_plugins' ) ) {
		echo '<div class="notice notice-error"><p>قالب کلاسیک ناو به افزونه‌ی «هسته‌ی فروشگاه» نسخه‌ی ۲ یا بالاتر نیاز دارد. تا به‌روزرسانی آن، سبد و پرداخت بسته است.</p></div>';
	}
} );

function classicnav_is_track(): bool {
	return function_exists( 'cns_is_track' ) && cns_is_track();
}
/** صفحه‌هایی که سبک و کد مسیر خرید را لازم دارند. */
function classicnav_is_flow(): bool {
	return classicnav_is_track() || ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || ( is_account_page() && ( is_wc_endpoint_url( 'view-order' ) || is_wc_endpoint_url( 'edit-address' ) ) ) ) );
}

// این صفحه‌ها همیشه با طرح سایت دیده می‌شوند؛ فرقی ندارد برگه بلوک داشته باشد یا کد کوتاه.
add_filter( 'template_include', function ( $template ) {
	if ( ! function_exists( 'is_woocommerce' ) ) {
		return $template;
	}
	if ( classicnav_is_track() ) {
		return get_theme_file_path( 'templates/track.php' );
	}
	if ( classicnav_is_sold_page() && ! is_404() ) {
		return get_theme_file_path( 'templates/sold.php' );
	}
	if ( classicnav_is_journal() && ! is_404() ) {
		return get_theme_file_path( 'templates/journal.php' );
	}
	if ( is_cart() || is_checkout() ) {
		return get_theme_file_path( 'templates/cart.php' );
	}
	if ( is_account_page() && ! is_user_logged_in() ) {
		return get_theme_file_path( 'templates/login.php' );
	}
	return $template;
}, 99 );

// سبد خالی در صفحه‌ی پرداخت، همان سبد خالی سایت است و به جای دیگری نمی‌پرد.
add_filter( 'woocommerce_checkout_redirect_empty_cart', '__return_false' );
add_filter( 'woocommerce_checkout_update_order_review_expired', '__return_false' );

add_filter( 'woocommerce_order_button_text', fn() => 'ثبت سفارش' );
/** نوشته‌ی دکمه با روش پرداخت می‌خواند. */
function classicnav_pay_button( string $method ): string {
	return array( 'cnzb' => 'ثبت سفارش و پرداخت', 'cncr' => 'ثبت سفارش و دریافت شماره کارت' )[ $method ] ?? 'ثبت سفارش';
}

/* ---- نشانگر مراحل ---- */

/** @param int $now مرحله‌ی فعلی، ۱ تا ۵. @param bool $all آخرین مرحله هم تمام شده است. */
function classicnav_steps( int $now, bool $all = false ): string {
	$html = '';
	foreach ( array( 'سبد خرید', 'مشخصات گیرنده', 'بررسی سفارش', 'پرداخت', 'تکمیل سفارش' ) as $i => $label ) {
		$n     = $i + 1;
		$state = $n < $now || ( $all && $n === $now ) ? 'is-done' : ( $n === $now ? 'is-now' : '' );
		$html .= sprintf( '<li class="%s" data-step="%d"%s><i>%s%s</i><span>%s</span></li>', $state, $n, 'is-now' === $state ? ' aria-current="step"' : '', classicnav_icon( 'check' ), esc_html( classicnav_number( $n ) ), esc_html( $label ) );
	}
	return '<ol class="flow-steps" aria-label="مراحل خرید">' . $html . '</ol>';
}

/* ---- تازه شدن مبلغ و فهرست با تغییر فرم ---- */

add_filter( 'woocommerce_update_order_review_fragments', function ( $parts ) {
	$parts['.flow-totals'] = classicnav_totals();
	$parts['.review-list'] = classicnav_review_list();
	$parts['.review-ship'] = classicnav_review_ship();
	$parts['.sum-list']    = classicnav_sum_list();
	return $parts;
} );

/** [عکس، نام، تعداد، جمع] ردیف‌های سبد */
function classicnav_cart_rows(): array {
	$out = array();
	foreach ( WC()->cart->get_cart() as $row ) {
		$item  = classicnav_item( 'pid', $row['product_id'] );
		$out[] = array( (string) ( $item['thumb'] ?? '' ), $row['data']->get_name(), (int) $row['quantity'], (float) $row['data']->get_price() * $row['quantity'], strtoupper( (string) ( $item['id'] ?? '' ) ) );
	}
	return $out;
}
function classicnav_rows_html( array $rows, string $class ): string {
	$html = '';
	foreach ( $rows as [ $photo, $name, $qty, $sum, $code ] ) {
		$html .= sprintf( '<li>%s<div><strong>%s</strong><span>%s%s</span></div><b>%s</b></li>', classicnav_small_photo( $photo ), esc_html( $name ), $code ? '<bdi>' . esc_html( $code ) . '</bdi>، ' : '', esc_html( classicnav_number( $qty ) . ' عدد' ), esc_html( classicnav_money( $sum ) ) );
	}
	return '<ul class="mini-list ' . esc_attr( $class ) . '">' . $html . '</ul>';
}
function classicnav_review_list(): string {
	return classicnav_rows_html( classicnav_cart_rows(), 'review-list' );
}
function classicnav_sum_list(): string {
	return classicnav_rows_html( classicnav_cart_rows(), 'sum-list' );
}
function classicnav_review_ship(): string {
	[ $name, $text, $cost ] = cns_cart_shipping();
	return sprintf( '<p class="review-ship">%s، %s</p>', esc_html( $name ), esc_html( $cost > 0 ? classicnav_money( $cost ) : 'هزینه: ' . $text ) );
}

/* ---- صفحه‌ی سفارش ---- */

/** [تیتر، متن] بالای صفحه‌ی سفارش. ثبت سفارش هیچ‌جا به جای تأیید پرداخت گفته نمی‌شود. */
function classicnav_order_hello( WC_Order $order ): array {
	$paid = $order->has_status( wc_get_is_paid_statuses() );
	if ( $order->has_status( 'cancelled' ) ) {
		return array( 'این سفارش لغو شده است', $order->get_meta( '_cns_expired' ) ? 'پرداختی تا پایان مهلت ثبت نشد و کالا آزاد شد. اگر هنوز آن را می‌خواهید، دوباره سفارش دهید.' : 'کالاهای این سفارش آزاد شده‌اند.' );
	}
	if ( $order->has_status( 'refunded' ) ) {
		return array( 'بازپرداخت این سفارش ثبت شد', 'مبلغ ' . classicnav_money( $order->get_total_refunded() ? $order->get_total_refunded() : $order->get_total() ) . ' به‌عنوان بازپرداخت ثبت شده است.' . ( function_exists( 'cns_refund_line' ) && cns_refund_line( $order ) ? ' ' . cns_refund_line( $order ) : '' ) );
	}
	if ( $order->has_status( 'cn-returned' ) ) {
		return array( 'کالای این سفارش مرجوع شده است', 'مراحل بعدی را از همین صفحه می‌توانید دنبال کنید.' );
	}
	if ( cns_delivered( $order ) ) {
		return array( 'سفارش به دست شما رسید', 'امیدواریم از داشتن آن لذت ببرید. جزئیات سفارش همیشه در همین صفحه می‌ماند.' );
	}
	return array( 'از انتخاب شما سپاسگزاریم', 'سفارش شما با موفقیت در کلاسیک ناو ثبت شد. جزئیات سفارش و مراحل بعدی را از همین صفحه می‌توانید دنبال کنید.' );
}

/** یک خط روشن درباره‌ی الان. [متن، حالت: wait|ok|bad|''] */
function classicnav_order_now( WC_Order $order ): array {
	$card = 'cncr' === $order->get_payment_method();
	switch ( $order->get_status() ) {
		case 'cn-stock':
			return array( 'در انتظار تأیید موجودی. فعلاً واریز نکنید.', 'wait' );
		case 'cn-review':
			return array( 'رسید شما دریافت شد و در حال بررسی است. لطفاً دوباره واریز نکنید.', 'wait' );
		case 'processing':
			return array( 'پرداخت تأیید شد. سفارش به‌زودی آماده‌سازی می‌شود.', 'ok' );
		case 'cn-prep':
			return array( 'پرداخت تأیید شده و سفارش در حال آماده‌سازی است.', 'ok' );
		case 'cn-ready':
			return array( 'سفارش بسته‌بندی شده و آماده‌ی ارسال است.', 'ok' );
		case 'cn-shipped':
			return array( 'سفارش ارسال شده است.', 'ok' );
		case 'completed':
			return array( cns_delivered( $order ) ? 'سفارش تحویل شده است.' : 'سفارش تکمیل شده است.', 'ok' );
		case 'cancelled':
		case 'refunded':
		case 'cn-returned':
			return array( '', 'bad' );
	}
	if ( apply_filters( 'cns_order_unknown', false, $order ) ) {
		return array( 'نتیجه‌ی پرداخت شما هنوز از بانک نرسیده است. خودکار بررسی می‌کنیم؛ لطفاً دوباره پرداخت نکنید.', 'wait' );
	}
	return array( $card ? 'پرداخت هنوز انجام نشده است. مبلغ را فقط یک بار به کارت زیر واریز کنید و رسید را بفرستید.' : 'پرداخت هنوز انجام نشده است.', 'wait' );
}

/** پیام بعد از یک کار: پارامتر cn در نشانی. */
function classicnav_order_say( WC_Order $order ): string {
	$say = isset( $_GET['cn'] ) ? sanitize_key( $_GET['cn'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $_GET['cncr'] ) && 'ok' === $_GET['cncr'] ) { // phpcs:ignore WordPress.Security.NonceVerification
		return $order->has_status( 'cn-review' ) ? '<div class="cn-alert is-ok" role="status"><p><strong>رسید شما ثبت شد.</strong> بعد از بررسی، نتیجه را پیامک می‌کنیم.</p></div>' : '<div class="cn-alert is-ok" role="status"><p>رسید شما ثبت شد.</p></div>';
	}
	$text = array(
		'payfail'  => $order->has_status( 'cn-pay' ) ? 'پرداخت انجام نشد یا از آن انصراف دادید. کالا تا پایان مهلت برای شما نگه داشته شده است.' : '',
		'paywait'  => $order->has_status( 'cn-pay' ) ? 'نتیجه‌ی پرداخت قبلی هنوز روشن نیست. اگر مبلغی از حساب شما کم شده، دوباره پرداخت نکنید؛ خودکار بررسی می‌کنیم.' : '',
		'paylate'  => 'پرداخت شما بعد از لغو این سفارش رسید و سفارش ثبت نهایی نشد. لطفاً دوباره پرداخت نکنید. برای پیگیری وجه، شماره‌ی سفارش را به ما بدهید.',
		'paywrong' => 'اطلاعات پرداخت با این سفارش نمی‌خواند و باید بررسی شود. لطفاً دوباره پرداخت نکنید و با ما تماس بگیرید.',
		'gate'     => $order->has_status( 'cn-pay' ) ? 'درگاه بانکی همین حالا پاسخ نداد. سفارش شما ثبت است؛ چند لحظه بعد دوباره پرداخت را بزنید یا روش دیگری انتخاب کنید.' : '',
		'wait'     => 'وضعیت پرداخت قبلی هنوز روشن نیست. تا روشن شدن آن، این کار ممکن نیست.',
		'busy'     => 'سفارش همین حالا در حال به‌روزرسانی است. چند لحظه بعد دوباره امتحان کنید.',
		'auth'     => 'این صفحه منقضی شده بود. دوباره امتحان کنید.',
		'gone'     => 'کالاهای این سفارش دیگر موجود نیستند.',
	)[ $say ] ?? '';
	return $text ? classicnav_alerts_html( array( $text ), true ) : '';
}

/** مهلت پرداخت با ساعت سرور؛ شمارش معکوس از همین دو عدد ساخته می‌شود. */
function classicnav_order_clock( WC_Order $order ): string {
	$due = cns_payable( $order ) ? cns_due( $order ) : 0;
	return $due ? sprintf( '<p class="flow-clock" data-due="%d" data-now="%d"><span>مهلت پرداخت</span><strong data-left role="timer">%s</strong><small>%s</small></p>', $due, time(), esc_html( cns_jalali( $due ) ), esc_html( cns_jalali( $due ) ) ) : '';
}

/** پرداخت آنلاین، عوض کردن روش و لغو. کارت به کارت را افزونه‌ی خودش می‌نویسد. */
function classicnav_order_pay( WC_Order $order ): string {
	if ( ! $order->has_status( 'cn-pay' ) || ! cns_is_order_buyer( $order ) ) {
		return '';
	}
	$html = '';
	if ( cns_payable( $order ) && 'cnzb' === $order->get_payment_method() && ! apply_filters( 'cns_order_unknown', false, $order ) ) {
		$html .= '<section class="pay-box"><h2>پرداخت آنلاین</h2><p>به درگاه بانکی می‌روید و نتیجه همان لحظه در همین صفحه ثبت می‌شود.</p>' . cns_my_order_form( $order, 'cnzb_go', 'پرداخت ' . classicnav_money( $order->get_total() ), 'button button-dark' ) . '</section>';
	}
	$more = '';
	foreach ( cns_other_ways( $order ) as $id => $way ) {
		$more .= cns_my_order_form( $order, 'cns_way', 'cnzb' === $id ? 'پرداخت آنلاین به‌جای کارت‌به‌کارت' : 'پرداخت با کارت‌به‌کارت', 'text-link', '<input type="hidden" name="way" value="' . esc_attr( $id ) . '">' );
	}
	if ( cns_droppable( $order ) && $order->get_meta( CNS_HOLD ) ) {
		$more .= cns_my_order_form( $order, 'cns_drop', 'لغو سفارش', 'text-link is-quiet' );
	}
	return $html . ( $more ? '<div class="order-more">' . $more . '</div>' : '' );
}

/** مسیر تصویری سفارش، فقط از زمان‌های واقعی. */
function classicnav_order_path( WC_Order $order ): string {
	$html = '';
	foreach ( cns_path( $order ) as $step ) {
		$html .= sprintf( '<li class="is-%s"%s><i>%s</i><div><strong>%s</strong>%s</div></li>', esc_attr( $step['state'] ), 'now' === $step['state'] ? ' aria-current="step"' : '', 'done' === $step['state'] ? classicnav_icon( 'check' ) : '', esc_html( $step['label'] ), $step['time'] ? '<time datetime="' . esc_attr( wp_date( 'c', $step['time'] ) ) . '">' . esc_html( cns_jalali( $step['time'] ) ) . '</time>' : '' );
	}
	return '<section class="order-path"><h2>مسیر سفارش</h2><ol>' . $html . '</ol></section>';
}

/** مرسوله، با کپی کد و پیوند پیگیری. */
function classicnav_order_parcel( WC_Order $order ): string {
	$parcel = cns_parcel( $order );
	if ( ! $parcel ) {
		return '';
	}
	$html = sprintf( '<div><dt>شرکت حمل‌ونقل</dt><dd>%s</dd></div>', esc_html( $parcel['carrier'] ) );
	if ( $parcel['time'] ) {
		$html .= sprintf( '<div><dt>تاریخ ارسال</dt><dd>%s</dd></div>', esc_html( cns_jalali( $parcel['time'], false ) ) );
	}
	if ( '' !== $parcel['code'] ) {
		$html .= sprintf( '<div class="is-code"><dt>کد رهگیری</dt><dd><bdi dir="ltr">%1$s</bdi><button type="button" data-copy="%2$s" data-copied="کد رهگیری کپی شد">کپی کد</button></dd></div>', esc_html( $parcel['code'] ), esc_attr( $parcel['code'] ) );
	}
	$link = $parcel['url'] ? sprintf( '<a class="button" href="%s" target="_blank" rel="noopener noreferrer">پیگیری در سایت %s</a>', esc_url( $parcel['url'] ), esc_html( $parcel['carrier'] ) ) : '';
	$got  = $order->has_status( 'cn-shipped' ) && cns_is_order_buyer( $order ) ? cns_my_order_form( $order, 'cns_got', 'مرسوله را تحویل گرفتم', 'button button-dark' ) : '';
	return '<section class="order-parcel" id="parcel"><h2>مرسوله</h2><dl class="flow-facts">' . $html . '</dl><div class="order-actions">' . $link . $got . '</div></section>';
}

/** کادر کامل سفارش، در صفحه‌ی بعد از ثبت سفارش. */
function classicnav_order_view( WC_Order $order ) {
	[ $title, $text ] = classicnav_order_hello( $order );
	[ $now, $mood ]   = classicnav_order_now( $order );
	$method           = $order->get_payment_method();
	$paid             = $order->has_status( wc_get_is_paid_statuses() );
	if ( 'bad' !== $mood ) {
		echo classicnav_steps( $paid || $order->has_status( 'cn-review' ) ? 5 : 4, $paid ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo classicnav_order_say( $order ); // phpcs:ignore WordPress.Security.EscapeOutput
	printf( '<header class="order-hello"><h1>%s</h1><p>%s</p>%s</header>', esc_html( $title ), esc_html( $text ), $now ? '<p class="order-now is-' . esc_attr( $mood ) . '">' . esc_html( $now ) . '</p>' : '' );

	$rows = array();
	foreach ( $order->get_items() as $line ) {
		$item   = classicnav_item( 'pid', $line->get_product_id() );
		$rows[] = array( (string) ( $item['thumb'] ?? '' ), $line->get_name(), (int) $line->get_quantity(), (float) $line->get_total(), strtoupper( (string) ( $item['id'] ?? '' ) ) );
	}
	echo '<div class="flow-grid"><div class="flow-main">', classicnav_order_clock( $order ); // phpcs:ignore WordPress.Security.EscapeOutput
	do_action( 'woocommerce_thankyou_' . $method, $order->get_id() );
	echo classicnav_order_pay( $order ); // phpcs:ignore WordPress.Security.EscapeOutput
	if ( $order->has_status( 'cancelled' ) && cns_is_order_buyer( $order ) ) {
		echo '<div class="order-actions">' . cns_my_order_form( $order, 'cns_again', 'سفارش دوباره‌ی همین کالا', 'button button-dark' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo classicnav_order_parcel( $order ), classicnav_order_path( $order ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo '</div><aside class="flow-side"><section class="flow-sum"><h2>جزئیات سفارش</h2><dl class="flow-facts">';
	$facts = array(
		'شماره سفارش' => classicnav_fa_digits( $order->get_order_number() ),
		'تاریخ ثبت'   => $order->get_date_created() ? cns_jalali( $order->get_date_created()->getTimestamp() ) : '',
		'روش پرداخت'  => $order->get_payment_method_title(),
		'شماره پیگیری پرداخت' => 'cnzb' === $method && $paid ? classicnav_fa_digits( $order->get_transaction_id() ) : '',
	);
	foreach ( array_filter( $facts ) as $label => $value ) {
		printf( '<div><dt>%s</dt><dd>%s</dd></div>', esc_html( $label ), esc_html( $value ) );
	}
	echo '</dl>' . classicnav_rows_html( $rows, '' ) . classicnav_order_totals( $order ); // phpcs:ignore WordPress.Security.EscapeOutput
	do_action( 'cns_order_papers', $order ); // فاکتور و پیش‌فاکتور
	printf( '<h3>گیرنده</h3><p class="order-to">%s<br>%s<br>کد پستی %s، <bdi dir="ltr">%s</bdi></p>', esc_html( trim( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() ) ?: $order->get_formatted_billing_full_name() ), esc_html( cns_order_address( $order ) ?: $order->get_billing_address_1() ), esc_html( classicnav_fa_digits( $order->get_shipping_postcode() ?: $order->get_billing_postcode() ) ), esc_html( classicnav_fa_digits( $order->get_shipping_phone() ?: $order->get_billing_phone() ) ) );
	echo '</section>';
	do_action( 'woocommerce_thankyou', $order->get_id() );
	printf( '<button type="button" class="text-link" data-refresh data-last-order="%s"%s>به‌روزرسانی وضعیت</button></aside></div>', esc_url( $order->get_checkout_order_received_url() ), apply_filters( 'cns_order_unknown', false, $order ) ? ' data-wait' : '' );
}

function classicnav_order_totals( WC_Order $order ): string {
	[ $name, $text, $cost ] = cns_order_shipping( $order );
	$html                   = sprintf( '<div><dt>جمع خرید</dt><dd>%s</dd></div>', esc_html( classicnav_money( $order->get_subtotal() ) ) );
	if ( $order->get_total_discount() > 0 ) {
		$html .= sprintf( '<div class="is-cut"><dt>تخفیف</dt><dd>%s</dd></div>', esc_html( '−' . classicnav_money( $order->get_total_discount() ) ) );
	}
	if ( $name ) {
		$html .= sprintf( '<div><dt>ارسال با %s</dt><dd>%s</dd></div>', esc_html( $name ), esc_html( $cost > 0 ? classicnav_money( $cost ) : $text ) );
	}
	return '<dl class="flow-totals">' . $html . sprintf( '<div class="is-final"><dt>مبلغ نهایی</dt><dd>%s</dd></div></dl>', esc_html( classicnav_money( $order->get_total() ) ) );
}

// جدول ساده‌ی ووکامرس لازم نیست؛ کادر بالا همه‌چیز را دارد.
remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', 10 );

add_action( 'woocommerce_view_order', fn() => remove_action( 'woocommerce_view_order', 'cncr_box', 5 ), 1 ); // کادر کارت داخل همین کادر می‌آید.
/** «حساب من › سفارش»: همان مسیر، مرسوله و فاکتور، بالای جدول سفارش. */
add_action( 'woocommerce_view_order', function ( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order instanceof WC_Order || ! classicnav_shop_ready() ) {
		return;
	}
	echo '<div class="cn-flow in-account">', classicnav_order_clock( $order ); // phpcs:ignore WordPress.Security.EscapeOutput
	function_exists( 'cncr_box' ) && cncr_box( $order_id );
	echo classicnav_order_pay( $order ), classicnav_order_parcel( $order ), classicnav_order_path( $order ); // phpcs:ignore WordPress.Security.EscapeOutput
	do_action( 'cns_order_papers', $order );
	echo '</div>';
}, 6 );

/** پاسخ «پول سفارش را چطور بپردازم؟» در صفحه‌ی درباره‌ی ما، فقط با راه‌هایی که الان روشن‌اند. */
function classicnav_pay_answer(): string {
	$ways = function_exists( 'WC' ) && WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();
	$on   = fn( $id ) => isset( $ways[ $id ] ) && 'yes' === $ways[ $id ]->enabled;
	$card = 'بعد از ثبت سفارش، شماره‌ی کارت در صفحه‌ی سفارش نشان داده می‌شود و عکس رسید را همان‌جا می‌فرستید.';
	if ( $on( 'cnzb' ) ) {
		return 'آنلاین، از درگاه بانک؛ نتیجه‌ی پرداخت خودکار ثبت می‌شود.' . ( $on( 'cncr' ) ? ' یا با کارت به کارت: ' . $card : '' );
	}
	return 'با کارت به کارت. ' . $card;
}
