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

/** پیوندهای واتس‌اپ و تلگرام کنار فرم تماس. */
function classicnav_ask_links() {
	return sprintf(
		'<div class="ask-row"><a href="%s" target="_blank" rel="noopener noreferrer">%sواتس‌اپ</a><a href="%s" target="_blank" rel="noopener noreferrer">%sتلگرام</a></div>',
		esc_url( classicnav_whatsapp_url() ),
		classicnav_icon( 'whatsapp' ),
		esc_url( classicnav_telegram_url() ),
		classicnav_icon( 'telegram' )
	);
}
