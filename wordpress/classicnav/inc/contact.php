<?php
/**
 * فرم تماس: پیام را با ایمیل برای فروشنده می‌فرستد.
 */

defined( 'ABSPATH' ) || exit;

function classicnav_handle_contact() {
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	$back = remove_query_arg( array( 'sent', 'error' ), $back );

	if ( ! isset( $_POST['cn_contact_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cn_contact_nonce'] ) ), 'cn_contact' ) ) {
		wp_safe_redirect( add_query_arg( 'error', 'expired', $back ) );
		exit;
	}
	// فیلد پنهان: اگر پر شده باشد، فرستنده ربات است.
	if ( ! empty( $_POST['cn_website'] ) ) {
		wp_safe_redirect( add_query_arg( 'sent', '1', $back ) );
		exit;
	}

	$name    = sanitize_text_field( wp_unslash( $_POST['cn_name'] ?? '' ) );
	$reply   = sanitize_text_field( wp_unslash( $_POST['cn_reply'] ?? '' ) );
	$message = sanitize_textarea_field( wp_unslash( $_POST['cn_message'] ?? '' ) );
	$about   = sanitize_text_field( wp_unslash( $_POST['cn_about'] ?? '' ) );

	if ( '' === $name || '' === $reply || '' === $message ) {
		wp_safe_redirect( add_query_arg( 'error', 'missing', $back ) );
		exit;
	}

	$to      = get_theme_mod( 'classicnav_email' ) ? get_theme_mod( 'classicnav_email' ) : get_option( 'admin_email' );
	$subject = 'پیام تازه از سایت کلاسیک ناو' . ( $about ? ': ' . $about : '' );
	$body    = "نام: {$name}\nراه پاسخ: {$reply}\n" . ( $about ? "درباره‌ی: {$about}\n" : '' ) . "\n{$message}\n";
	$headers = array();
	if ( is_email( $reply ) ) {
		$headers[] = 'Reply-To: ' . $name . ' <' . $reply . '>';
	}
	$ok = wp_mail( $to, $subject, $body, $headers );

	wp_safe_redirect( add_query_arg( $ok ? 'sent' : 'error', $ok ? '1' : 'mail', $back ) );
	exit;
}
add_action( 'admin_post_nopriv_cn_contact', 'classicnav_handle_contact' );
add_action( 'admin_post_cn_contact', 'classicnav_handle_contact' );

/** پیوندهای پرسیدن درباره‌ی یک کالا یا هر سؤال دیگر. */
function classicnav_ask_links( $topic = '', $with_form = true ) {
	$links = array();
	$text  = $topic ? 'سلام، درباره‌ی «' . $topic . '» سؤال دارم.' : '';
	if ( $wa = classicnav_whatsapp_url( $text ) ) {
		$links[] = sprintf( '<a href="%s" target="_blank" rel="noopener noreferrer">%s واتس‌اپ</a>', esc_url( $wa ), classicnav_icon( 'whatsapp' ) );
	}
	if ( $tg = classicnav_telegram_url() ) {
		$links[] = sprintf( '<a href="%s" target="_blank" rel="noopener noreferrer">%s تلگرام</a>', esc_url( $tg ), classicnav_icon( 'telegram' ) );
	}
	if ( $with_form ) {
		$form = classicnav_contact_url();
		if ( $topic ) {
			$form = add_query_arg( 'about', rawurlencode( $topic ), $form );
		}
		$links[] = sprintf( '<a href="%s">%s فرم تماس</a>', esc_url( $form ), classicnav_icon( 'mail' ) );
	}
	return '<div class="cn-ask">' . implode( '', $links ) . '</div>';
}
