<?php
/**
 * ابزارهای گوگل: تأیید مالکیت Search Console، و Google Analytics 4 یا Tag Manager برای چهار رویداد خرید.
 *
 * تا مدیر شناسه‌ای ننویسد و حالت را «واقعی» نگذارد، هیچ درخواستی به گوگل نمی‌رود. روی نسخه‌ی آزمایشی حتی با شناسه هم چیزی
 * فرستاده نمی‌شود. نام، موبایل، ایمیل، نشانی، کد پستی و جست‌وجوی بازدیدکننده هیچ‌وقت در رویدادها نمی‌آید.
 */

defined( 'ABSPATH' ) || exit;

function cns_google(): array {
	return (array) cns_seo_options()['google'] + array( 'verify' => '', 'ga' => '', 'gtm' => '', 'mode' => 'off' );
}

/** off خاموش | test فقط در کنسول همین مرورگر | live به گوگل می‌رود */
function cns_google_mode(): string {
	$g = cns_google();
	if ( 'off' === $g['mode'] || ( current_user_can( 'edit_posts' ) && 'live' === $g['mode'] ) ) {
		return 'off'; // بازدید کارکنان شمرده نمی‌شود.
	}
	if ( 'live' === $g['mode'] && cns_is_live() && ( $g['ga'] || $g['gtm'] ) ) {
		return 'live';
	}
	return 'test' === $g['mode'] && current_user_can( 'manage_woocommerce' ) ? 'test' : 'off';
}

function cns_google_clean( $in ): array {
	$in   = is_array( $in ) ? $in : array();
	$text = fn( $key ) => strtoupper( trim( (string) ( is_string( $in[ $key ] ?? null ) ? $in[ $key ] : '' ) ) );
	$code = is_string( $in['verify'] ?? null ) ? wp_unslash( $in['verify'] ) : '';
	$code = preg_match( '/content=["\']([^"\']+)["\']/', $code, $m ) ? $m[1] : trim( $code );
	return array(
		'verify' => preg_match( '/^[A-Za-z0-9_\-]{20,100}$/', $code ) ? $code : '',
		'ga'     => preg_match( '/^G-[A-Z0-9]{6,14}$/', $text( 'ga' ) ) ? $text( 'ga' ) : '',
		'gtm'    => preg_match( '/^GTM-[A-Z0-9]{5,10}$/', $text( 'gtm' ) ) ? $text( 'gtm' ) : '',
		'mode'   => in_array( $in['mode'] ?? '', array( 'test', 'live' ), true ) ? $in['mode'] : 'off',
	);
}

add_action( 'wp_head', function () {
	$code = cns_google()['verify'];
	if ( $code && is_front_page() ) {
		printf( "<meta name=\"google-site-verification\" content=\"%s\">\n", esc_attr( $code ) );
	}
}, 2 );

/* ---- رویدادها ---- */

/** یک کالا به شکلی که گوگل می‌خواهد. مبلغ به ریال است، چون «تومان» کد استاندارد ندارد. */
function cns_google_item( WC_Product $product, int $count = 1, ?float $price = null ): array {
	$term = cns_product_categories( $product )[0] ?? null;
	return array_filter( array(
		'item_id'       => $product->get_sku() ? $product->get_sku() : 'CN-' . $product->get_id(),
		'item_name'     => $product->get_name(),
		'item_category' => $term ? $term->name : '',
		'price'         => cns_google_rial( $price ?? (float) $product->get_price() ),
		'quantity'      => $count,
	) );
}
function cns_google_rial( float $price ): int {
	return (int) round( $price * ( array( 'IRT' => 10, 'IRHT' => 10000, 'IRHR' => 1000, 'IRR' => 1 )[ get_woocommerce_currency() ] ?? 10 ) );
}
function cns_google_event( string $name, array $items, float $total, array $more = array() ): array {
	// value_toman برای گزارش خود شماست: فهرست واحدهای پول گوگل آنالیتیکس ریال ایران را ندارد.
	return array( 'event' => $name, 'ecommerce' => $more + array( 'currency' => 'IRR', 'value' => cns_google_rial( $total ), 'value_toman' => (int) round( cns_google_rial( $total ) / 10 ), 'items' => $items ) );
}

/** رویداد همین صفحه، یا null. */
function cns_google_page_event(): ?array {
	if ( is_product() ) {
		$product = wc_get_product( get_queried_object_id() );
		return $product && 'publish' === $product->get_status() ? cns_google_event( 'view_item', array( cns_google_item( $product ) ), (float) $product->get_price() ) : null;
	}
	if ( is_order_received_page() ) {
		return cns_google_purchase();
	}
	if ( is_checkout() && ! is_wc_endpoint_url() && WC()->cart && ! WC()->cart->is_empty() ) {
		$items = array();
		foreach ( WC()->cart->get_cart() as $row ) {
			$items[] = cns_google_item( $row['data'], (int) $row['quantity'] );
		}
		return cns_google_event( 'begin_checkout', $items, (float) WC()->cart->get_total( 'edit' ) );
	}
	return null;
}

/** خرید موفق: فقط خود خریدار، فقط بعد از تأیید پرداخت و فقط یک بار. */
function cns_google_purchase(): ?array {
	$order = wc_get_order( absint( get_query_var( 'order-received' ) ) );
	if ( ! $order instanceof WC_Order || ! cns_is_order_buyer( $order ) || ! $order->has_status( wc_get_is_paid_statuses() ) || $order->get_meta( '_cns_ga_sent' ) ) {
		return null;
	}
	$items = array();
	foreach ( $order->get_items() as $row ) {
		$product = $row->get_product();
		$product && $items[] = cns_google_item( $product, (int) $row->get_quantity(), (float) $order->get_item_total( $row ) );
	}
	return cns_google_event( 'purchase', $items, (float) $order->get_total(), array( 'transaction_id' => (string) $order->get_order_number(), 'shipping' => cns_google_rial( (float) $order->get_shipping_total() ), 'tax' => cns_google_rial( (float) $order->get_total_tax() ) ) );
}
// مرورگر خبر می‌دهد که رویداد را فرستاده؛ پس با تازه کردن صفحه یا باز شدن در گوشی دیگر، خرید دوباره شمرده نمی‌شود.
add_action( 'wc_ajax_cns_ga_sent', function () {
	$order = wc_get_order( absint( $_POST['order'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification -- دسترسی خریدار همان مجوز است و فقط یک نشانه گذاشته می‌شود.
	if ( $order instanceof WC_Order && cns_is_order_buyer( $order ) && $order->has_status( wc_get_is_paid_statuses() ) ) {
		$order->update_meta_data( '_cns_ga_sent', time() );
		$order->save_meta_data();
	}
	wp_send_json( array( 'ok' => 1 ) );
} );

add_action( 'wp_footer', function () {
	$mode = function_exists( 'WC' ) ? cns_google_mode() : 'off';
	if ( 'off' === $mode ) {
		return;
	}
	$g     = cns_google();
	$event = cns_google_page_event();
	// نشانی صفحه بدون پرسش (جست‌وجو، فیلتر) و برای صفحه‌های خصوصی بدون شماره‌ی سفارش فرستاده می‌شود.
	$private = is_checkout() || is_account_page() || is_cart() || cns_is_track();
	$data    = array(
		'mode'  => $mode,
		'ga'    => $g['ga'],
		'gtm'   => $g['gtm'],
		'event' => $event,
		'order' => $event && 'purchase' === $event['event'] ? absint( get_query_var( 'order-received' ) ) : 0,
		'done'  => WC_AJAX::get_endpoint( 'cns_ga_sent' ),
		'page'  => $private ? home_url( is_order_received_page() ? '/order/' : ( is_checkout() ? '/checkout/' : ( is_cart() ? '/cart/' : '/account/' ) ) ) : '',
		'title' => $private ? 'خرید و حساب' : '',
	);
	wp_print_inline_script_tag( 'window.CNS_GA=' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . ';' );
	wp_print_script_tag( array( 'src' => plugins_url( 'assets/google.js', CNS_FILE ) . '?ver=' . CNS_VERSION, 'defer' => true ) );
}, 99 );

// اطلاعات کالایی که دکمه‌ی «افزودن به سبد» دارد، فقط وقتی رویدادها روشن‌اند.
add_action( 'wc_ajax_cns_ga_item', function () {
	$code    = sanitize_text_field( wp_unslash( is_string( $_GET['id'] ?? null ) ? $_GET['id'] : '' ) ); // phpcs:ignore WordPress.Security
	$id      = preg_match( '/^cn-(\d+)$/i', $code, $m ) ? (int) $m[1] : wc_get_product_id_by_sku( $code );
	$product = $id ? wc_get_product( $id ) : null;
	wp_send_json( $product && 'publish' === $product->get_status() ? cns_google_item( $product ) : null );
} );

function cns_google_tab(): void {
	$g = cns_google();
	// phpcs:disable WordPress.Security.EscapeOutput -- فقط متن ثابت و مقدار امن‌شده.
	$field = fn( $key, $label, $hint, $help ) => printf( '<tr><th scope="row"><label for="cns-g-%1$s">%2$s</label></th><td><input type="text" dir="ltr" class="regular-text" id="cns-g-%1$s" name="cns_seo[google][%1$s]" value="%3$s" placeholder="%4$s"><p class="description">%5$s</p></td></tr>', $key, $label, esc_attr( $g[ $key ] ), $hint, $help );
	echo '<h2>Google Search Console</h2><table class="form-table" role="presentation">';
	$field( 'verify', 'کد تأیید مالکیت', 'کد یا کل برچسب meta', 'در Search Console راه «برچسب HTML» را بزنید و همان را این‌جا بگذارید. فقط در صفحه‌ی اصلی نوشته می‌شود و چیزی به گوگل نمی‌فرستد. بعد از تأیید، نقشه‌ی سایت را ثبت کنید: <code dir="ltr">wp-sitemap.xml</code>' );
	echo '</table><h2>آمار بازدید و خرید</h2><p>یکی از این دو کافی است. اگر هر دو نوشته شود، فقط Tag Manager بارگذاری می‌شود تا بازدیدها دو بار شمرده نشوند.</p><table class="form-table" role="presentation">';
	$field( 'ga', 'Google Analytics 4', 'G-XXXXXXXXXX', 'شناسه‌ی اندازه‌گیری (Measurement ID).' );
	$field( 'gtm', 'Google Tag Manager', 'GTM-XXXXXXX', 'شناسه‌ی ظرف.' );
	echo '<tr><th scope="row"><label for="cns-g-mode">حالت</label></th><td><select id="cns-g-mode" name="cns_seo[google][mode]">';
	foreach ( array( 'off' => 'خاموش', 'test' => 'آزمایشی: فقط در کنسول مرورگر خود مدیر', 'live' => 'واقعی: به گوگل فرستاده شود' ) as $key => $label ) {
		printf( '<option value="%s"%s>%s</option>', $key, selected( $g['mode'], $key, false ), $label );
	}
	echo '</select><p class="description">' . ( 'live' === $g['mode'] && ! cns_is_live() ? '<strong style="color:#b32d2e">این نشانی نسخه‌ی آزمایشی است؛ چیزی فرستاده نمی‌شود.</strong> ' : '' ) . 'رویدادها: مشاهده‌ی کالا، افزودن به سبد، شروع پرداخت و خرید موفق. نام، موبایل، نشانی و ایمیل خریدار هیچ‌وقت فرستاده نمی‌شود و بازدید کارکنان شمرده نمی‌شود.</p></td></tr></table>';
	// phpcs:enable
}
