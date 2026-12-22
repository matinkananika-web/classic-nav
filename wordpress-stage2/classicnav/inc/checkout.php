<?php
/**
 * سبد، مشخصات گیرنده و وضعیت سفارش؛ هر سه در همان صفحه‌ی «سبد خرید» سایت.
 * خانه‌های فرم، بررسی اطلاعات گیرنده و کد رهگیری در افزونه‌ی «هسته‌ی فروشگاه» است.
 */

defined( 'ABSPATH' ) || exit;

// این صفحه‌ها همیشه با طرح سایت دیده می‌شوند؛ فرقی ندارد برگه بلوک داشته باشد یا کد کوتاه.
add_filter( 'template_include', function ( $template ) {
	if ( ! function_exists( 'is_woocommerce' ) ) {
		return $template;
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

add_filter( 'woocommerce_order_button_text', fn() => 'ادامه به پرداخت' );

/** متن وضعیت سفارش برای خریدار. */
function classicnav_order_status( WC_Order $order ) {
	$tracking = $order->get_meta( '_cn_tracking' );
	if ( $order->has_status( 'cn-shipped' ) ) {
		return trim( 'ارسال شد. ' . $tracking );
	}
	if ( $order->has_status( 'completed' ) ) {
		return trim( 'سفارش تکمیل شد. ' . $tracking );
	}
	if ( $order->has_status( 'cn-ready' ) ) {
		return 'واریز تأیید شد. سفارش آماده‌ی ارسال است.';
	}
	if ( $order->has_status( 'cn-returned' ) ) {
		return 'کالای این سفارش مرجوع شد.';
	}
	if ( $order->has_status( 'refunded' ) ) {
		return 'وجه این سفارش بازگردانده شد.';
	}
	if ( $order->has_status( 'processing' ) ) {
		return 'واریز تأیید شد. سفارش در حال آماده‌سازی است.';
	}
	if ( $order->has_status( 'cancelled' ) ) {
		return 'سفارش لغو شد.';
	}
	if ( 'cncr' === $order->get_payment_method() && function_exists( 'cncr_stage' ) ) {
		return array(
			'pending' => 'در انتظار تأیید موجودی. فعلاً واریز نکنید.',
			'pay'     => 'مبلغ زیر را فقط یک بار به کارت مقصد واریز کنید و رسید را در همین صفحه بفرستید.',
			'review'  => 'رسید دریافت شد و در انتظار بررسی است. دوباره واریز نکنید.',
		)[ cncr_stage( $order ) ] ?? '';
	}
	return $order->needs_payment() ? 'پرداخت این سفارش کامل نشده است.' : 'سفارش ثبت شد و در انتظار بررسی است.';
}

/** کادر وضعیت سفارش، در صفحه‌ی بعد از ثبت سفارش. */
function classicnav_order_view( WC_Order $order ) {
	$names = array_map( fn( $i ) => $i->get_name(), $order->get_items() );
	printf( '<h2>سفارش %s</h2><p>%s</p><p>%s</p>', esc_html( $order->get_order_number() ), esc_html( implode( '، ', $names ) ), esc_html( classicnav_order_status( $order ) ) );
	printf( '<p>%s</p>', esc_html( classicnav_money( $order->get_total() ) ) );
	if ( $order->needs_payment() ) {
		printf( '<p><a href="%s">پرداخت سفارش</a></p>', esc_url( $order->get_checkout_payment_url() ) );
	}
	do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() );
	do_action( 'woocommerce_thankyou', $order->get_id() );
	printf( '<button type="button" data-refresh data-last-order="%s">به‌روزرسانی وضعیت</button>', esc_url( $order->get_checkout_order_received_url() ) );
}
// جدول ساده‌ی ووکامرس لازم نیست؛ کادر بالا همه‌چیز را دارد.
remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', 10 );
