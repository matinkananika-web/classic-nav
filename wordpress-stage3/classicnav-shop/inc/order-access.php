<?php
/**
 * چه کسی اجازه دارد یک سفارش را ببیند؛ همیشه در سرور تصمیم گرفته می‌شود.
 *
 * سفارش مشتری: فقط خودش، بعد از ورود به حساب. سفارش مهمان: کسی که لینک امن سفارش (با کلید تصادفی آن) را دارد.
 * کلید فقط یک بار از نشانی خوانده می‌شود، جایش یک کوکی امضاشده و HttpOnly می‌نشیند و نشانی صفحه تمیز می‌شود؛
 * پس کلید در تاریخچه‌ی مرورگر، حافظه‌ی صفحه و سرآیند Referer نمی‌ماند.
 */

defined( 'ABSPATH' ) || exit;

const CNS_ORDER_COOKIE = 'cns_order_';
const CNS_ORDER_DAYS   = 30;

function cns_order_sign( WC_Order $order, int $until ): string {
	return hash_hmac( 'sha256', $order->get_id() . '|' . $order->get_order_key() . '|' . $until, wp_salt( 'auth' ) );
}

function cns_cookie( string $name, string $value, int $until ): void {
	if ( ! headers_sent() ) {
		setcookie( $name, $value, array( 'expires' => $until, 'path' => COOKIEPATH ? COOKIEPATH : '/', 'domain' => (string) COOKIE_DOMAIN, 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
	}
}

/** آیا این مرورگر قبلاً با لینک امن، این سفارش مهمان را باز کرده است؟ */
function cns_has_order_cookie( WC_Order $order ): bool {
	$raw = $_COOKIE[ CNS_ORDER_COOKIE . $order->get_id() ] ?? ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( ! is_string( $raw ) || ! preg_match( '/^(\d{10})\.([0-9a-f]{64})$/', $raw, $m ) ) {
		return false;
	}
	return (int) $m[1] > time() && hash_equals( cns_order_sign( $order, (int) $m[1] ), $m[2] );
}

/** آیا بازدیدکننده‌ی فعلی، خریدار این سفارش است؟ $key کلیدی است که خودش فرستاده. */
function cns_is_order_buyer( WC_Order $order, string $key = '' ): bool {
	if ( $order->get_customer_id() ) {
		return get_current_user_id() === $order->get_customer_id();
	}
	return cns_has_order_cookie( $order ) || ( '' !== $key && hash_equals( $order->get_order_key(), $key ) );
}

/** نشانی صفحه‌ی سفارش، بدون کلید. */
function cns_order_page( WC_Order $order ): string {
	return wc_get_endpoint_url( 'order-received', (string) $order->get_id(), wc_get_checkout_url() );
}

// پیش از پردازش خود ووکامرس (اولویت ۲۰) اجرا می‌شود.
add_action( 'wp', function () {
	global $wp;
	if ( ! function_exists( 'is_checkout' ) || is_admin() ) {
		return;
	}
	$endpoint = isset( $wp->query_vars['order-received'] ) ? 'order-received' : ( isset( $wp->query_vars['order-pay'] ) ? 'order-pay' : '' );
	if ( ! $endpoint ) {
		return;
	}
	nocache_headers();
	header( 'Cache-Control: no-store, private, max-age=0' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' ); // درگاه بانکی نام سایت را می‌خواهد؛ بقیه‌ی نشانی به بیرون نمی‌رود.

	// phpcs:disable WordPress.Security.NonceVerification -- کلید سفارش خودش مجوز است و با hash_equals سنجیده می‌شود.
	$order = wc_get_order( absint( $wp->query_vars[ $endpoint ] ) );
	$given = isset( $_GET['key'] ) && is_string( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
	unset( $_GET['key'] );
	if ( ! $order instanceof WC_Order ) {
		return;
	}
	$known = '' !== $given && hash_equals( $order->get_order_key(), $given );
	$here  = remove_query_arg( 'key' );

	if ( $known && $order->get_customer_id() && ! is_user_logged_in() ) {
		// لینک درست است ولی سفارش مال یک حساب است: اول ورود، بعد همین سفارش.
		wp_safe_redirect( add_query_arg( 'redirect_to', rawurlencode( cns_order_page( $order ) ), wc_get_page_permalink( 'myaccount' ) ) );
		exit;
	}
	if ( ! cns_is_order_buyer( $order, $given ) ) {
		return; // کلید برداشته شده؛ برای سفارشی که وجود ندارد هم همین جواب «سفارش پیدا نشد» می‌آید.
	}
	if ( $known ) {
		if ( ! $order->get_customer_id() ) {
			$until = time() + CNS_ORDER_DAYS * DAY_IN_SECONDS;
			cns_cookie( CNS_ORDER_COOKIE . $order->get_id(), $until . '.' . cns_order_sign( $order, $until ), $until );
		}
		if ( 'GET' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			wp_safe_redirect( $here );
			exit;
		}
	}
	$_GET['key'] = $order->get_order_key(); // ووکامرس بقیه‌ی بررسی‌های خودش را با همین انجام می‌دهد.
	// phpcs:enable
}, 1 );

// نشانی‌ای که در خود صفحه نوشته می‌شود (دکمه‌ی «پیگیری آخرین سفارش») کلید ندارد. لینک ایمیل‌ها کلید دارد، چون مهمان راه دیگری ندارد.
add_action( 'woocommerce_before_thankyou', function () {
	add_filter( 'woocommerce_get_checkout_order_received_url', fn( $url, $order ) => cns_order_page( $order ), 99, 2 );
} );

/* ---- خروج از حساب روی دستگاه مشترک ---- */

add_action( 'wp_logout', function () {
	foreach ( array_keys( $_COOKIE ) as $name ) {
		if ( str_starts_with( (string) $name, CNS_ORDER_COOKIE ) || 'woocommerce_recently_viewed' === $name ) {
			cns_cookie( $name, '', time() - DAY_IN_SECONDS );
		}
	}
	// صفحه‌ی بعدی نشانی آخرین سفارش، کالاهای ذخیره‌شده و جست‌وجو را هم از حافظه‌ی مرورگر پاک می‌کند.
	if ( ! headers_sent() ) {
		setcookie( 'cns_out', '1', array( 'expires' => time() + HOUR_IN_SECONDS, 'path' => COOKIEPATH ? COOKIEPATH : '/', 'domain' => (string) COOKIE_DOMAIN, 'secure' => is_ssl(), 'samesite' => 'Lax' ) );
	}
} );
add_action( 'wp_head', function () {
	// همیشه نوشته می‌شود تا با صفحه‌های کش‌شده هم کار کند.
	$path = wp_json_encode( COOKIEPATH ? COOKIEPATH : '/' );
	$host = COOKIE_DOMAIN ? wp_json_encode( ';domain=' . COOKIE_DOMAIN ) : '""';
	echo "<script>if(/(^|; )cns_out=1/.test(document.cookie)){try{localStorage.removeItem('navLastOrder');localStorage.removeItem('classic-nav-saved');localStorage.removeItem('cn-wanted');localStorage.removeItem('classic-nav-seen');sessionStorage.removeItem('classic-nav-shop');sessionStorage.removeItem('cn-form')}catch(e){}document.cookie='cns_out=;max-age=0;path='+{$path}+{$host}}</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
}, 1 );

// صفحه‌های حساب در حافظه‌ی مرورگر نمی‌مانند تا دکمه‌ی «عقب» بعد از خروج چیزی نشان ندهد.
add_action( 'template_redirect', function () {
	if ( function_exists( 'is_account_page' ) && ( is_account_page() || is_checkout() || is_cart() ) && ! headers_sent() ) {
		nocache_headers();
		header( 'Cache-Control: no-store, private, max-age=0' );
	}
}, 5 );

// مهمانی که با لینک امن آمده، همین‌جا شناخته شده است؛ وگرنه ووکامرس بعد از ده دقیقه به‌جای صفحه‌ی سفارش، فرم ایمیل خودش را نشان می‌دهد.
add_filter( 'woocommerce_order_email_verification_required', function ( $required, $order, $context ) {
	return $required && ! ( 'order-received' === $context && $order instanceof WC_Order && cns_is_order_buyer( $order ) );
}, 10, 3 );
