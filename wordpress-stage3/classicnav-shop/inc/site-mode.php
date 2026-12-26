<?php
/**
 * سایت اصلی یا نسخه‌ی آزمایشی؟
 *
 * گوگل فقط نشانی‌ای را می‌بیند که مدیر کل آن را «سایت اصلی» معرفی کرده باشد. هر نشانی دیگری (هاست آزمایشی، زیردامنه یا
 * رونوشتی که از سایت اصلی گرفته‌اید) خودکار از گوگل پنهان می‌ماند، حتی اگر همه‌ی تنظیمات سایت اصلی را داشته باشد.
 */

defined( 'ABSPATH' ) || exit;

const CNS_LIVE = 'cns_live_site'; // اثر انگشت نشانی اصلی. خود نشانی نوشته نمی‌شود تا هنگام ساخت رونوشت با «جست‌وجو و جایگزینی» عوض نشود.

function cns_site_print(): string {
	$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$port = wp_parse_url( home_url(), PHP_URL_PORT );
	return hash( 'sha256', 'classicnav|' . preg_replace( '/^www\./', '', $host ) . ( $port ? ':' . $port : '' ) );
}

/** آیا همین نشانی، سایت اصلی معرفی شده است؟ */
function cns_is_live(): bool {
	return hash_equals( cns_site_print(), (string) get_option( CNS_LIVE, '' ) );
}

// همه‌ی بخش‌های دیگر (وردپرس، ووکامرس، قالب و درگاه) همین گزینه را می‌پرسند؛ پس یک جا کافی است.
add_filter( 'option_blog_public', function ( $value ) {
	return cns_is_live() || ( is_admin() && 'options-reading.php' === ( $GLOBALS['pagenow'] ?? '' ) ) ? $value : '0';
} );
// فایل، خوراک، پاسخ REST و هر چیزی که برچسب robots ندارد.
add_action( 'send_headers', function () {
	if ( ! (int) get_option( 'blog_public' ) && ! headers_sent() ) {
		header( 'X-Robots-Tag: noindex, nofollow' );
	}
} );
add_filter( 'wp_robots', fn( $robots ) => (int) get_option( 'blog_public' ) ? $robots : array( 'noindex' => true, 'nofollow' => true ), 98 );

add_action( 'admin_post_cns_live', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'این کار فقط با مدیر کل است.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'cns_live' );
	$on = ! empty( $_POST['on'] );
	update_option( CNS_LIVE, $on ? cns_site_print() : '', true );
	$on && update_option( 'blog_public', '1' );
	do_action( 'classicnav_audit', 'settings_changed', array( 'note' => $on ? 'این نشانی سایت اصلی شد و در گوگل دیده می‌شود' : 'این نشانی از گوگل پنهان شد' ) );
	do_action( 'cns_rules_changed' );
	wp_safe_redirect( cns_seo_url( 'site' ) );
	exit;
} );

function cns_live_form(): void {
	$on = cns_is_live();
	printf(
		'<form method="post" action="%s"><input type="hidden" name="action" value="cns_live"><input type="hidden" name="on" value="%s">%s<p>نشانی همین سایت: <code dir="ltr">%s</code><br>وضعیت: <strong>%s</strong></p><p class="description">%s</p><p><button class="button%s">%s</button></p></form>',
		esc_url( admin_url( 'admin-post.php' ) ),
		$on ? '' : '1',
		wp_nonce_field( 'cns_live', '_wpnonce', true, false ), // phpcs:ignore WordPress.Security.EscapeOutput
		esc_html( home_url() ),
		$on ? ( (int) get_option( 'blog_public' ) ? 'سایت اصلی، دیده شدن در گوگل آزاد است' : 'سایت اصلی، ولی در «تنظیمات › خواندن» از گوگل پنهان شده' ) : 'نسخه‌ی آزمایشی، در گوگل دیده نمی‌شود',
		$on ? 'اگر از این سایت رونوشتی روی نشانی دیگری بسازید، آن رونوشت خودکار پنهان می‌ماند و لازم نیست کاری کنید.' : 'فقط روز انتشار، روی دامنه‌ی اصلی این دکمه را بزنید. روی هاست آزمایشی به آن دست نزنید.',
		$on ? '' : ' button-primary',
		$on ? 'پنهان کردن این سایت از گوگل' : 'این نشانی سایت اصلی است؛ در گوگل دیده شود'
	);
}

add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) || cns_is_live() ) {
		return;
	}
	printf( '<div class="notice notice-info"><p>این نشانی «نسخه‌ی آزمایشی» است و در گوگل دیده نمی‌شود. <a href="%s">اگر سایت اصلی است، این‌جا معرفی‌اش کنید</a></p></div>', esc_url( cns_seo_url( 'site' ) ) );
} );
