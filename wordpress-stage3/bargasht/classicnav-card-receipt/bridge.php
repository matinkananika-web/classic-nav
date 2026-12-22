<?php
/**
 * پل برگشت از نسخه‌ی تازه به نسخه‌ی قبل، بدون برگرداندن رسیدها به پوشه‌ی عمومی.
 *
 * با این نسخه: رسیدهای پوشه‌ی خصوصی دیده می‌شوند، رسید تازه هم فقط در پوشه‌ی خصوصی می‌نشیند، سفارش‌هایی که در نسخه‌ی تازه
 * وضعیت جدید گرفته‌اند در پنل می‌مانند، و پرداخت و بازپرداخت همچنان فقط با مدیر کل و مسئول مالی است.
 */

defined( 'ABSPATH' ) || exit;

function cncr_can_view_receipts(): bool {
	return current_user_can( 'cn_view_receipts' ) || current_user_can( 'manage_options' );
}
function cncr_can_money(): bool {
	return current_user_can( 'cn_confirm_payments' ) || current_user_can( 'manage_options' );
}

/** وضعیت‌های نسخه‌ی تازه؛ اگر ثبت نباشند سفارش‌هایشان از فهرست پنل ناپدید می‌شوند. */
function cncr_bridge_statuses(): array {
	return defined( 'CNS_O_STOCK' ) ? array() : array(
		'wc-cn-stock'    => 'در انتظار تأیید موجودی',
		'wc-cn-pay'      => 'موجودی تأیید شده و در انتظار پرداخت',
		'wc-cn-review'   => 'در انتظار بررسی رسید',
		'wc-cn-ready'    => 'آماده ارسال',
		'wc-cn-shipped'  => 'ارسال شده',
		'wc-cn-returned' => 'مرجوع شده',
	);
}
add_filter( 'wc_order_statuses', fn( $all ) => $all + cncr_bridge_statuses() );
add_filter( 'woocommerce_register_shop_order_post_statuses', function ( $list ) {
	foreach ( cncr_bridge_statuses() as $key => $label ) {
		$text         = $label . ' <span class="count">(%s)</span>';
		$list[ $key ] = array(
			'label'                     => $label,
			'public'                    => false,
			'exclude_from_search'       => false,
			'show_in_admin_all_list'    => true,
			'show_in_admin_status_list' => true,
			'label_count'               => array( $text, $text, 'singular' => $text, 'plural' => $text, 'context' => null, 'domain' => null ),
		);
	}
	return $list;
} );
add_filter( 'woocommerce_order_is_paid_statuses', fn( $s ) => cncr_bridge_statuses() ? array_merge( $s, array( 'cn-ready', 'cn-shipped' ) ) : $s );

/** سفارش نیمه‌کاره‌ی نسخه‌ی تازه با همین نسخه هم رسید می‌گیرد. */
function cncr_open_list(): array {
	return array( 'on-hold', 'pending', 'cn-stock', 'cn-pay', 'cn-review' );
}

/** پرداخت‌شده کردن و بازپرداخت فقط با مسئول مالی و مدیر کل. */
add_action( 'woocommerce_before_order_object_save', function ( $order ) {
	if ( ! $order instanceof WC_Order || ! current_user_can( 'edit_shop_orders' ) || cncr_can_money() || ( $order->get_id() && empty( $order->get_changes()['status'] ) ) ) {
		return;
	}
	$old  = $order->get_data();
	$from = $order->get_id() ? $old['status'] : '';
	$paid = array_merge( wc_get_is_paid_statuses(), array( 'refunded' ) );
	if ( in_array( $order->get_status(), $paid, true ) && ! in_array( $from, $paid, true ) ) {
		$order->set_status( in_array( $from, array( '', 'auto-draft', 'draft', 'checkout-draft' ), true ) ? 'pending' : $from );
		$order->set_date_paid( $old['date_paid'] );
		$order->get_id() && $order->add_order_note( 'وضعیت عوض نشد: تأیید پرداخت و بازپرداخت فقط با «مسئول مالی» یا مدیر کل است.' );
	}
}, 4 );
add_action( 'woocommerce_create_refund', function () {
	if ( ! cncr_can_money() ) {
		throw new Exception( 'بازپرداخت فقط با مدیر کل یا مسئول مالی است.' );
	}
}, 1 );

/**
 * اگر هنگام برگرداندن پشتیبانِ uploads، رسیدی دوباره به پوشه‌ی عمومی آمد: نسخه‌ای که عین آن در پوشه‌ی خصوصی هست از پوشه‌ی عمومی برداشته می‌شود.
 * رسیدی که در پوشه‌ی خصوصی نیست، اول آن‌جا کپی و با اثر انگشت فایل مقایسه می‌شود؛ پس هیچ رسیدی از بین نمی‌رود.
 */
function cncr_bridge_guard(): void {
	$dir = cncr_dir();
	foreach ( $dir ? glob( cncr_old_dir() . '/*' ) : array() as $from ) {
		if ( ! is_file( $from ) || 'index.php' === basename( $from ) ) {
			continue;
		}
		$to = $dir . '/' . basename( $from );
		if ( ! file_exists( $to ) && copy( $from, $to ) ) {
			chmod( $to, 0600 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		if ( is_file( $to ) && hash_file( 'sha256', $from ) === hash_file( 'sha256', $to ) ) {
			unlink( $from ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
	}
}
add_action( 'init', 'cncr_bridge_guard' );
