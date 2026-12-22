<?php
/**
 * نتیجه‌ی بررسی رسید در کادر رسید صفحه‌ی سفارش: تأیید پرداخت، یا نپذیرفتن رسید و خواستن رسید تازه.
 * پرداخت هیچ‌وقت خودکار و فقط با رسیدن عکس تأیید نمی‌شود.
 *
 * با نپذیرفتن، سفارش به مرحله‌ی «منتظر واریز و رسید» برمی‌گردد و خودکار لغو نمی‌شود. رسید قبلی پاک نمی‌شود و قانون مدت نگه‌داری شامل آن هم هست.
 */

defined( 'ABSPATH' ) || exit;

/** @return array[] رسیدهای پذیرفته‌نشده، به ترتیب زمان. */
function cncr_rejected( WC_Order $order ): array {
	$list = $order->get_meta( CNCR_REJECTED );
	return is_array( $list ) ? $list : array();
}

function cncr_rejected_list( WC_Order $order ): void {
	foreach ( cncr_rejected( $order ) as $i => $old ) {
		echo '<p>رسید پذیرفته‌نشده، ' . esc_html( wp_date( get_option( 'date_format' ), $old['time'] ) ) . ': ' . esc_html( $old['reason'] );
		if ( cncr_can_view_receipts() && cncr_path( $old['name'] ) ) {
			$url = wp_nonce_url( admin_url( 'admin-post.php?action=cncr_view&order_id=' . $order->get_id() . '&rejected=' . $i ), 'cncr_view_' . $order->get_id() );
			printf( ' <a href="%s" target="_blank" rel="noopener">دیدن</a>', esc_url( $url ) );
		}
		echo '</p>';
	}
}

/** تأیید و رد پرداخت: فقط مدیر کل و مسئول مالی. «مدیر فروشگاه» رسید را می‌بیند ولی تأیید نمی‌کند. */
function cncr_can_confirm(): bool {
	return current_user_can( 'cn_confirm_payments' ) || current_user_can( 'manage_options' );
}

/** داخل فرم خود سفارش است، پس با دکمه‌ی خودش همان فرم فرستاده می‌شود. */
function cncr_review_form( WC_Order $order ): void {
	if ( 'review' !== cncr_stage( $order ) ) {
		return;
	}
	if ( ! cncr_can_confirm() ) {
		echo '<p class="description">تأیید یا رد رسید فقط با مسئول مالی یا مدیر کل است.</p>';
		return;
	}
	?>
	<p><label for="cncr_proof">واریز را کجا دیدید؟</label>
	<input type="text" id="cncr_proof" name="cncr_proof" class="widefat" maxlength="150" autocomplete="off" onkeydown="return event.key!=='Enter'" placeholder="مثلاً: واریز در صورت‌حساب ۵ دی دیده شد"></p>
	<p><button type="submit" class="button button-primary" name="cncr_approve" value="1">پول رسیده؛ پرداخت تأیید شد</button></p>
	<p class="description">پیش از تأیید، واریز را در حساب بانکی ببینید. عکس رسید به‌تنهایی مدرک پرداخت نیست.</p>
	<p><label for="cncr_reason">رسید اشتباه یا ناخواناست؟ دلیل را برای خریدار بنویسید:</label>
	<input type="text" id="cncr_reason" name="cncr_reason" class="widefat" maxlength="150" onkeydown="return event.key!=='Enter'" placeholder="مثلاً: عکس خوانا نیست."></p>
	<p><button type="submit" class="button" name="cncr_reject" value="1">درخواست ارسال دوباره‌ی رسید</button></p>
	<?php
}

/** @return bool آیا رسید فعلی کنار گذاشته شد. */
function cncr_reject( WC_Order $order, string $reason ): bool {
	if ( 'review' !== cncr_stage( $order ) ) {
		return false;
	}
	$reason = trim( mb_substr( $reason, 0, 150 ) );
	$reason = '' === $reason ? 'رسید خوانا یا درست نبود.' : $reason;
	$reason = preg_match( '/[.!؟]$/u', $reason ) ? $reason : $reason . '.';
	$list   = cncr_rejected( $order );
	$list[] = array( 'name' => (string) $order->get_meta( CNCR_META ), 'time' => time(), 'reason' => $reason );
	$order->update_meta_data( CNCR_REJECTED, $list );
	$order->delete_meta_data( CNCR_META );
	$order->save();
	do_action( 'classicnav_audit', 'receipt_rejected', array( 'note' => 'سفارش ' . $order->get_id() . ' | مبلغ ' . number_format( (float) $order->get_total(), 0, '.', '٬' ) . ' | دلیل: ' . $reason ) );
	$order->add_order_note( 'رسید پذیرفته نشد: ' . $reason . ' رسید درست را از این نشانی بفرستید و اگر واریز کرده‌اید دوباره واریز نکنید: ' . $order->get_checkout_order_received_url(), $order->get_billing_email() ? 1 : 0, true );
	do_action( 'cncr_receipt_rejected', $order, $reason );
	return true;
}

/** پرداخت را «هسته‌ی فروشگاه» تأیید و با دلیل ثبت می‌کند. @return true|WP_Error */
function cncr_approve( WC_Order $order, string $proof ) {
	if ( 'review' !== cncr_stage( $order ) || ! function_exists( 'cns_confirm_payment' ) ) {
		return new WP_Error( 'cncr_stage', 'این سفارش منتظر بررسی رسید نیست. صفحه را تازه کنید.' );
	}
	$done = cns_confirm_payment( $order, $proof, 'receipt' );
	if ( true === $done ) {
		do_action( 'cncr_receipt_approved', wc_get_order( $order->get_id() ) );
	}
	return $done;
}

// ووکامرس پیش از این قلاب، nonce فرم سفارش را بررسی کرده است. بعد از ذخیره‌ی خود سفارش (۴۰) اجرا می‌شود.
add_action( 'woocommerce_process_shop_order_meta', function ( $order_id ) {
	// phpcs:disable WordPress.Security
	if ( ( empty( $_POST['cncr_reject'] ) && empty( $_POST['cncr_approve'] ) ) || ! cncr_can_confirm() ) {
		return;
	}
	$order = wc_get_order( $order_id );
	if ( $order && ! empty( $_POST['cncr_approve'] ) ) {
		$done = cncr_approve( $order, is_string( $_POST['cncr_proof'] ?? null ) ? wp_unslash( $_POST['cncr_proof'] ) : '' );
		is_wp_error( $done ) && cns_admin_error( $done->get_error_message() );
	} elseif ( $order ) {
		cncr_reject( $order, is_string( $_POST['cncr_reason'] ?? null ) ? sanitize_text_field( wp_unslash( $_POST['cncr_reason'] ) ) : '' );
	}
	// phpcs:enable
}, 60 );
