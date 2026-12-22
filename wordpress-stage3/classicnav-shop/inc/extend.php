<?php
/**
 * تمدید مهلت یک سفارش، با مدیر.
 */

defined( 'ABSPATH' ) || exit;

function cns_can_extend(): bool {
	return current_user_can( 'manage_woocommerce' ) || current_user_can( 'manage_options' );
}

/** @return true|WP_Error */
function cns_extend( WC_Order $order, int $hours, string $reason ) {
	$reason = cns_reason( $reason );
	if ( ! cns_can_extend() ) {
		return new WP_Error( 'cns_extend', 'تمدید مهلت با مدیر است.' );
	}
	if ( $hours < 1 || $hours > 720 || mb_strlen( $reason ) < 3 ) {
		return new WP_Error( 'cns_extend', 'مهلت تمدید نشد. ساعت (۱ تا ۷۲۰) و دلیل را بنویسید.' );
	}
	$order = cns_lock_order( $order->get_id() );
	$due   = $order ? cns_due( $order ) : 0;
	if ( ! $due ) {
		return new WP_Error( 'cns_extend', 'این سفارش الان مهلتی ندارد.' );
	}
	$until = max( time(), $due ) + $hours * HOUR_IN_SECONDS;
	$order->update_meta_data( CNS_EXTRA, $until );
	$order->delete_meta_data( CNS_OVERDUE );
	$order->delete_meta_data( CNS_REMINDED );
	$order->save_meta_data();
	$order->add_order_note( "مهلت $hours ساعت تمدید شد: " . cns_date( $until ) . '. دلیل: ' . $reason, 0, true );
	do_action( 'classicnav_audit', 'deadline_extended', array( 'note' => "سفارش {$order->get_id()} | $hours ساعت | دلیل: $reason" ) );
	do_action( 'cns_deadline_extended', $order );
	return true;
}

cns_order_box( 'cns-deadline', 'مهلت سفارش', function ( WC_Order $order ) {
	$due = cns_due( $order );
	if ( ! $due ) {
		echo '<p>این وضعیت مهلت ندارد.</p>';
		return;
	}
	echo '<p>' . esc_html( cns_date( $due ) ) . ( $due < time() ? ' <strong>(گذشته)</strong>' : '' ) . '</p>';
	if ( $order->has_status( CNS_O_STOCK ) && ! cns_maybe_paid( $order ) ) {
		echo '<p class="description">اگر تا این زمان موجودی تأیید نشود، سفارش خودکار لغو و کالا آزاد می‌شود.</p>';
	}
	if ( cns_can_extend() ) {
		echo '<p><label>چند ساعت بیشتر؟ <input type="number" name="cns_hours" min="1" max="720" value="24" class="small-text" onkeydown="return event.key!==\'Enter\'"></label></p>';
		cns_box_field( 'cns_extend', 'دلیل:', 'تمدید مهلت' );
	}
} );
add_action( 'woocommerce_process_shop_order_meta', function ( $order_id ) {
	// phpcs:disable WordPress.Security -- ووکامرس nonce را بررسی کرده است.
	$order = empty( $_POST['cns_extend_go'] ) ? null : wc_get_order( $order_id );
	if ( $order instanceof WC_Order ) {
		$done = cns_extend( $order, absint( cns_en_digits( $_POST['cns_hours'] ?? 0 ) ), wp_unslash( $_POST['cns_extend'] ?? '' ) );
		is_wp_error( $done ) && cns_admin_error( $done->get_error_message() );
	}
	// phpcs:enable
}, 55 );
// ذخیره‌ی فرم سفارش و لغو خودکار روی هم نمی‌افتند.
add_action( 'woocommerce_process_shop_order_meta', function ( $order_id ) {
	cns_lock_order( (int) $order_id );
}, 1 );
