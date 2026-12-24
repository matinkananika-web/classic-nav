<?php
/**
 * فرم تماس: پیام را با ایمیل برای فروشنده می‌فرستد، با سقف ارسال و جلوگیری از پیام تبلیغاتی.
 */

defined( 'ABSPATH' ) || exit;

const CLASSICNAV_CONTACT_MAX = array( 'cn_name' => 80, 'cn_reply' => 120, 'cn_about' => 150, 'cn_message' => 3000 );

/** زمان باز شدن فرم، با امضا. ربات‌ها فرم را در کمتر از سه ثانیه می‌فرستند. */
function classicnav_contact_stamp( ?int $time = null ): string {
	$time = $time ?? time();
	return $time . '.' . substr( wp_hash( 'cn_contact' . $time ), 0, 20 );
}

/** یک ارسال را می‌شمارد. اگر از سقف‌ها ([ثانیه => تعداد]) رد شده باشد true. نشانی و راه پاسخ خوانا نگه داشته نمی‌شوند. */
function classicnav_contact_over( string $who, array $limits ): bool {
	if ( function_exists( 'cnl_hit' ) ) {
		return (bool) cnl_hit( 'contact' . $who, $limits );
	}
	$over = false; // افزونه‌ی ورود خاموش است.
	foreach ( $limits as $seconds => $max ) {
		$key  = 'cn_c_' . md5( wp_salt() . $who . $seconds );
		$n    = (int) get_transient( $key );
		$over = $over || $n >= $max;
		$n < $max && set_transient( $key, $n + 1, $seconds );
	}
	return $over;
}

/** پیوند زیاد، کد پیوند یا متن بی‌فارسیِ پیونددار. */
function classicnav_contact_is_spam( string $name, string $message, string $about ): bool {
	$all   = "$name $about $message";
	$links = preg_match_all( '#https?://|www\.|\[url|<a\s#i', $all );
	return $links > 2 || preg_match( '#\[/?url|<a\s#i', $all ) || preg_match( '#https?://|www\.#i', $name . $about ) || ( $links && ! preg_match( '/[\x{0600}-\x{06FF}]/u', $message ) );
}

function classicnav_handle_contact() {
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	$back = remove_query_arg( array( 'sent', 'problem' ), $back );

	if ( ! isset( $_POST['cn_contact_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cn_contact_nonce'] ) ), 'cn_contact' ) ) {
		wp_safe_redirect( add_query_arg( 'problem', 'expired', $back ) );
		exit;
	}
	// فیلد پنهان: اگر پر شده باشد، فرستنده ربات است.
	if ( ! empty( $_POST['cn_website'] ) ) {
		wp_safe_redirect( add_query_arg( 'sent', '1', $back ) );
		exit;
	}
	// فرمی که بدون باز کردن صفحه یا در کمتر از سه ثانیه فرستاده شده باشد هم کار ربات است.
	$stamp = sanitize_text_field( wp_unslash( $_POST['cn_time'] ?? '' ) );
	$time  = (int) strstr( $stamp, '.', true ); // نه ‎(int) $stamp: امضایی مثل 47e1… را PHP توان عدد می‌خواند.
	if ( ! hash_equals( classicnav_contact_stamp( $time ), $stamp ) || time() - $time < 3 ) {
		wp_safe_redirect( add_query_arg( 'problem', 'expired', $back ) );
		exit;
	}

	$name    = sanitize_text_field( wp_unslash( $_POST['cn_name'] ?? '' ) );
	$reply   = sanitize_text_field( wp_unslash( $_POST['cn_reply'] ?? '' ) );
	$message = sanitize_textarea_field( wp_unslash( $_POST['cn_message'] ?? '' ) );
	$about   = sanitize_text_field( wp_unslash( $_POST['cn_about'] ?? '' ) );

	if ( '' === $name || '' === $reply || '' === $message ) {
		wp_safe_redirect( add_query_arg( 'problem', 'missing', $back ) );
		exit;
	}
	foreach ( array( 'cn_name' => $name, 'cn_reply' => $reply, 'cn_about' => $about, 'cn_message' => $message ) as $field => $text ) {
		if ( mb_strlen( $text ) > CLASSICNAV_CONTACT_MAX[ $field ] ) {
			wp_safe_redirect( add_query_arg( 'problem', 'long', $back ) );
			exit;
		}
	}
	if ( classicnav_contact_is_spam( $name, $message, $about ) ) {
		wp_safe_redirect( add_query_arg( 'problem', 'spam', $back ) );
		exit;
	}
	$ip = function_exists( 'cnl_ip' ) ? cnl_ip() : sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$same = 'cn_c_' . md5( wp_salt() . $reply . $message );
	if ( get_transient( $same ) ) {
		wp_safe_redirect( add_query_arg( 'sent', '1', $back ) ); // همین پیام قبلاً رسیده است؛ دو بار زدن دکمه.
		exit;
	}
	if ( classicnav_contact_over( 'ip' . $ip, array( 10 * MINUTE_IN_SECONDS => 3, DAY_IN_SECONDS => 15 ) )
		|| classicnav_contact_over( 'reply' . $reply, array( DAY_IN_SECONDS => 8 ) )
		|| classicnav_contact_over( 'all', array( HOUR_IN_SECONDS => 40 ) ) ) {
		wp_safe_redirect( add_query_arg( 'problem', 'many', $back ) );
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
	$ok && set_transient( $same, 1, DAY_IN_SECONDS );

	wp_safe_redirect( add_query_arg( $ok ? 'sent' : 'problem', $ok ? '1' : 'mail', $back ) );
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
