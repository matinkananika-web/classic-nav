<?php
/**
 * «حساب من»: فهرست سفارش‌ها و صفحه‌ی جزئیات سفارش، با عدد، تاریخ و رنگ خود سایت.
 */

defined( 'ABSPATH' ) || exit;

function classicnav_in_account(): bool {
	return ! is_admin() && did_action( 'wp' ) && function_exists( 'is_account_page' ) && is_account_page();
}

/** ۳ دی ۱۴۰۵ */
function classicnav_date( ?WC_DateTime $date, bool $time = false ): string {
	if ( ! $date ) {
		return '';
	}
	if ( class_exists( 'IntlDateFormatter' ) ) {
		$format = new IntlDateFormatter( 'fa_IR@calendar=persian', IntlDateFormatter::NONE, IntlDateFormatter::NONE, wp_timezone(), IntlDateFormatter::TRADITIONAL, $time ? "d MMMM y، 'ساعت' HH:mm" : 'd MMMM y' );
		$text   = $format->format( $date->getTimestamp() );
		if ( $text ) {
			return classicnav_fa_digits( $text );
		}
	}
	return classicnav_fa_digits( wc_format_datetime( $date ) );
}

// قیمت‌ها با رقم فارسی و جداکننده: ۱٬۲۰۰٬۰۰۰ تومان
add_filter( 'wc_price', function ( $html, $price, $args, $raw ) {
	return classicnav_in_account() ? '<span class="woocommerce-Price-amount amount">' . ( (float) $raw < 0 ? '−' : '' ) . esc_html( classicnav_money( abs( (float) $raw ) ) ) . '</span>' : $html;
}, 10, 4 );

/* ---- فهرست سفارش‌ها ---- */

add_action( 'woocommerce_my_account_my_orders_column_order-number', function ( WC_Order $order ) {
	$number = classicnav_fa_digits( $order->get_order_number() );
	printf( '<a href="%s" aria-label="%s">%s</a>', esc_url( $order->get_view_order_url() ), esc_attr( 'دیدن سفارش ' . $number ), esc_html( $number ) );
} );
add_action( 'woocommerce_my_account_my_orders_column_order-date', function ( WC_Order $order ) {
	printf( '<time datetime="%s">%s</time>', esc_attr( $order->get_date_created()->date( 'c' ) ), esc_html( classicnav_date( $order->get_date_created() ) ) );
} );
add_action( 'woocommerce_my_account_my_orders_column_order-total', function ( WC_Order $order ) {
	printf( '<span>%s <small>%s کالا</small></span>', wp_kses_post( $order->get_formatted_order_total() ), esc_html( classicnav_number( $order->get_item_count() - $order->get_item_count_refunded() ) ) );
} );

/* ---- جزئیات سفارش ---- */

add_filter( 'woocommerce_endpoint_view-order_title', function ( $title ) {
	$order = wc_get_order( absint( get_query_var( 'view-order' ) ) );
	return $order ? 'سفارش ' . classicnav_fa_digits( $order->get_order_number() ) : $title;
} );
add_filter( 'woocommerce_order_details_status', function ( $text, $order ) {
	return sprintf( 'این سفارش %s ثبت شده و وضعیتش <strong>%s</strong> است.', esc_html( classicnav_date( $order->get_date_created() ) ), esc_html( wc_get_order_status_name( $order->get_status() ) ) );
}, 10, 2 );
add_filter( 'woocommerce_order_item_quantity_html', fn( $html ) => classicnav_in_account() ? classicnav_fa_digits( $html ) : $html );
add_filter( 'woocommerce_order_get_formatted_billing_address', fn( $address ) => classicnav_in_account() ? classicnav_fa_digits( $address ) : $address );
add_filter( 'woocommerce_order_get_formatted_shipping_address', fn( $address ) => classicnav_in_account() ? classicnav_fa_digits( $address ) : $address );
add_filter( 'woocommerce_order_get_shipping_phone', fn( $phone ) => classicnav_in_account() && did_action( 'woocommerce_order_details_after_order_table' ) ? classicnav_fa_digits( $phone ) : $phone, 99 );
// شماره‌ی تماس گیرنده فقط هنگام نوشته شدن در همین کادر با رقم فارسی می‌آید؛ خود سفارش عوض نمی‌شود.
add_action( 'woocommerce_after_order_details', fn() => classicnav_in_account() && add_filter( 'woocommerce_order_get_billing_phone', 'classicnav_fa_digits', 99 ), 99 );
add_action( 'woocommerce_order_details_after_customer_address', fn() => remove_filter( 'woocommerce_order_get_billing_phone', 'classicnav_fa_digits', 99 ), 1 );
add_filter( 'date_i18n', function ( $date, $format, $time ) {
	return classicnav_in_account() && __( 'l jS \o\f F Y, h:ia', 'woocommerce' ) === $format ? classicnav_date( new WC_DateTime( '@' . ( $time - wp_timezone()->getOffset( new DateTime() ) ) ), true ) : $date;
}, 10, 3 );

// نوشته‌هایی که ترجمه‌ی فارسی ووکامرس هنوز ندارد. اگر ترجمه باشد، همان می‌ماند.
add_filter( 'gettext_woocommerce', function ( $translated, $text ) {
	static $words = array(
		'Orders'                     => 'سفارش‌های من',
		'Order'                      => 'سفارش',
		'Date'                       => 'تاریخ',
		'Status'                     => 'وضعیت',
		'Total'                      => 'مبلغ',
		'Total:'                     => 'جمع کل:',
		'Subtotal:'                  => 'جمع کالاها:',
		'Discount:'                  => 'تخفیف:',
		'Shipping:'                  => 'ارسال:',
		'Payment method:'            => 'روش پرداخت:',
		'Refund'                     => 'بازپرداخت',
		'Note:'                      => 'یادداشت:',
		'Actions'                    => 'کارها',
		'View'                       => 'دیدن',
		'Pay'                        => 'پرداخت',
		'Cancel'                     => 'لغو',
		'Product'                    => 'کالا',
		'Order details'              => 'جزئیات سفارش',
		'Order updates'              => 'پیام‌های این سفارش',
		'Billing address'            => 'گیرنده',
		'Shipping address'           => 'تحویل‌گیرنده و نشانی',
		'Addresses'                  => 'آدرس‌ها',
		'Add %s'                     => 'افزودن %s',
		'Edit %s'                    => 'ویرایش %s',
		'You have not set up this type of address yet.' => 'هنوز ثبت نشده است.',
		'The following addresses will be used on the checkout page by default.' => 'این نشانی‌ها اگر پر باشند، در فرم سفارش از پیش نوشته می‌شوند.',
		'N/A'                        => 'ثبت نشده',
		'Previous'                   => 'قبلی',
		'Next'                       => 'بعدی',
		'No order has been made yet.' => 'هنوز سفارشی ثبت نکرده‌اید.',
		'Browse products'            => 'تماشای ویترین',
		'Confirm email address'      => 'تأیید ایمیل',
		'Confirm your email address to check for past orders and link them to your account.' => 'اگر قبلاً با همین ایمیل سفارش داده‌اید، ایمیل را تأیید کنید تا آن سفارش‌ها هم اینجا بیایند.',
	);
	return $translated === $text && isset( $words[ $text ] ) && classicnav_in_account() ? $words[ $text ] : $translated;
}, 10, 2 );
add_filter( 'gettext_with_context_woocommerce', function ( $translated, $text, $context ) {
	static $words = array(
		'Pending payment' => 'در انتظار پرداخت',
		'Processing'      => 'پرداخت تأیید شده',
		'On hold'         => 'در انتظار بررسی',
		'Completed'       => 'تکمیل شده',
		'Cancelled'       => 'لغو شده',
		'Refunded'        => 'بازپرداخت شده',
		'Failed'          => 'پرداخت ناموفق',
	);
	return $translated === $text && 'Order status' === $context && isset( $words[ $text ] ) && ! is_admin() ? $words[ $text ] : $translated;
}, 10, 3 );
