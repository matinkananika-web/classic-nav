<?php
/**
 * نشانی‌های پیدا نشده و ریدایرکت‌های دستی: «محصولات › سئو › نشانی‌ها».
 *
 * نشانی‌های سایت قبلی، نامک عوض‌شده‌ی کالا و دسته‌ی جابه‌جا شده خودکار درست می‌شوند. این‌جا فقط برای بقیه است: مدیر می‌بیند
 * بازدیدکننده‌ها به کدام نشانی خراب رسیده‌اند و مقصدش را می‌نویسد. از بازدیدکننده چیزی (IP، مرورگر، جست‌وجو) نگه داشته نمی‌شود.
 */

defined( 'ABSPATH' ) || exit;

const CNS_REDIRECTS = 'cns_redirects'; // [نشانی قدیمی => مقصد]
const CNS_404_MAX   = 2000;

function cns_404_table(): string {
	return $GLOBALS['wpdb']->prefix . 'cns_404';
}
function cns_404_install(): void {
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . cns_404_table() . " (
		id char(32) NOT NULL,
		path varchar(500) NOT NULL,
		hits int unsigned NOT NULL DEFAULT 1,
		last int unsigned NOT NULL,
		PRIMARY KEY  (id),
		KEY last (last)
	) " . $GLOBALS['wpdb']->get_charset_collate() . ';' );
}

/** نشانی داخل سایت، یک‌دست: بدون دامنه، پرسش و خط آخر. */
function cns_clean_path( string $url ): string {
	$path = rawurldecode( (string) wp_parse_url( $url, PHP_URL_PATH ) );
	$home = rawurldecode( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );
	$path = '/' . ltrim( str_starts_with( $path, $home ) ? substr( $path, strlen( $home ) ) : $path, '/' );
	return '/' === $path ? $path : untrailingslashit( wp_check_invalid_utf8( $path, true ) );
}

add_action( 'template_redirect', function () {
	if ( ! is_404() || ! in_array( $_SERVER['REQUEST_METHOD'] ?? '', array( 'GET', 'HEAD' ), true ) ) {
		return;
	}
	$path = cns_clean_path( sanitize_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ) ); // phpcs:ignore WordPress.Security
	$to   = ( (array) get_option( CNS_REDIRECTS, array() ) )[ $path ] ?? '';
	if ( $to ) {
		wp_safe_redirect( home_url( $to ), 301, 'Classic Nav' );
		exit;
	}
}, 3 );

// بعد از همه‌ی ریدایرکت‌های خودکار (قالب، دسته و خود وردپرس)؛ اگر هنوز پیدا نشده، شمرده می‌شود.
add_action( 'template_redirect', function () {
	$path = is_404() ? cns_clean_path( sanitize_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ) ) : ''; // phpcs:ignore WordPress.Security
	// آزمون‌های خودکار ربات‌ها برای پیدا کردن رخنه، نشانی خراب سایت نیستند.
	if ( '' === $path || mb_strlen( $path ) > 300 || preg_match( '#^/(wp-|\.|xmlrpc|cgi|vendor|admin)|\.(php\d?|asp|aspx|jsp|env|git|sql|bak|zip|gz|tar|ini|ya?ml|log|sh|cgi)$#i', $path ) ) {
		return;
	}
	global $wpdb;
	$table = cns_404_table();
	$id    = md5( $path );
	// phpcs:disable WordPress.DB
	if ( ! $wpdb->query( $wpdb->prepare( "UPDATE $table SET hits = hits + 1, last = %d WHERE id = %s", time(), $id ) ) && (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" ) < CNS_404_MAX ) {
		$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO $table (id, path, last) VALUES (%s, %s, %d)", $id, $path, time() ) );
	}
	// phpcs:enable
}, 99 );

/** نشانی قدیمی و مقصد را بررسی می‌کند. خالی یعنی درست است. */
function cns_redirect_error( string $from, string $to ): string {
	$rules = (array) get_option( CNS_REDIRECTS, array() );
	if ( '/' === $from || '' === $from ) {
		return 'نشانی قدیمی را بنویسید.';
	}
	if ( $from === $to || isset( $rules[ $to ] ) ) {
		return 'مقصد خودش به جای دیگری می‌رود. مقصد نهایی را بنویسید.';
	}
	if ( in_array( $from, $rules, true ) ) {
		return 'این نشانی مقصد یک ریدایرکت دیگر است.';
	}
	return count( $rules ) >= 1000 && ! isset( $rules[ $from ] ) ? 'بیشتر از هزار ریدایرکت دستی ممکن نیست.' : '';
}

add_action( 'admin_post_cns_redirect', function () {
	check_admin_referer( 'cns_redirect' );
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'دسترسی ندارید.', '', array( 'response' => 403 ) );
	}
	global $wpdb;
	$text  = fn( $key ) => isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? trim( sanitize_text_field( rawurldecode( wp_unslash( $_POST[ $key ] ) ) ) ) : ''; // phpcs:ignore WordPress.Security
	$rules = (array) get_option( CNS_REDIRECTS, array() );
	$from  = '' === $text( 'from' ) ? '' : cns_clean_path( $text( 'from' ) );
	$say   = array( 'success', 'ذخیره شد.' );
	if ( isset( $_POST['forget'] ) ) {
		$wpdb->delete( cns_404_table(), array( 'id' => md5( $from ) ) ); // phpcs:ignore WordPress.DB
		$say[1] = 'از فهرست برداشته شد.';
	} elseif ( isset( $_POST['drop'] ) ) {
		unset( $rules[ $from ] );
		update_option( CNS_REDIRECTS, $rules, false );
		$say[1] = 'ریدایرکت برداشته شد.';
	} else {
		$host = (string) wp_parse_url( $text( 'to' ), PHP_URL_HOST );
		$to   = '' === $text( 'to' ) ? '' : cns_clean_path( $text( 'to' ) );
		$bad  = '' === $to ? 'مقصد را بنویسید.' : ( $host && wp_parse_url( home_url(), PHP_URL_HOST ) !== $host ? 'مقصد باید داخل همین سایت باشد.' : cns_redirect_error( $from, $to ) );
		if ( $bad ) {
			$say = array( 'error', $bad );
		} else {
			$rules[ $from ] = $to;
			update_option( CNS_REDIRECTS, $rules, false );
			$wpdb->delete( cns_404_table(), array( 'id' => md5( $from ) ) ); // phpcs:ignore WordPress.DB
		}
	}
	set_transient( 'cns_seo_say_' . get_current_user_id(), $say, 60 );
	wp_safe_redirect( cns_seo_url( 'links' ) );
	exit;
} );

function cns_redirect_form( string $from, string $button, string $extra = '' ): string {
	return sprintf( '<form method="post" action="%s" style="display:flex;gap:6px;flex-wrap:wrap"><input type="hidden" name="action" value="cns_redirect"><input type="hidden" name="from" value="%s">%s%s<button class="button">%s</button></form>', esc_url( admin_url( 'admin-post.php' ) ), esc_attr( $from ), wp_nonce_field( 'cns_redirect', '_wpnonce', false, false ), $extra, esc_html( $button ) );
}

function cns_redirects_tab(): void {
	global $wpdb;
	$table = cns_404_table();
	$wpdb->query( $wpdb->prepare( "DELETE FROM $table WHERE last < %d", time() - 90 * DAY_IN_SECONDS ) ); // phpcs:ignore WordPress.DB
	$rows = $wpdb->get_results( "SELECT * FROM $table ORDER BY hits DESC, last DESC LIMIT 100" ); // phpcs:ignore WordPress.DB
	$to   = '<input type="text" name="to" dir="ltr" class="regular-text" placeholder="/shop/" aria-label="مقصد">';
	// phpcs:disable WordPress.Security.EscapeOutput -- فرم‌ها همان‌جا امن شده‌اند.
	echo '<h2>نشانی‌هایی که پیدا نشدند</h2><p>در ۹۰ روز گذشته بازدیدکننده یا گوگل به این نشانی‌ها رسیده و صفحه‌ای ندیده است. اگر صفحه‌ی متناظری هست، نشانی‌اش را بنویسید؛ اگر نیست، کاری لازم نیست و پاسخ «پیدا نشد» درست است.</p><table class="widefat striped"><thead><tr><th>نشانی</th><th>بار</th><th>آخرین بار</th><th>برود به</th><th></th></tr></thead><tbody>';
	foreach ( $rows as $row ) {
		printf( '<tr><td dir="ltr" style="text-align:right">%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>', esc_html( $row->path ), esc_html( cns_fa_digits( $row->hits ) ), esc_html( cns_jalali( (int) $row->last ) ), cns_redirect_form( $row->path, 'ذخیره', $to ), cns_redirect_form( $row->path, 'نادیده بگیر', '<input type="hidden" name="forget" value="1">' ) );
	}
	echo ( $rows ? '' : '<tr><td colspan="5">موردی ثبت نشده است.</td></tr>' ) . '</tbody></table><h2>ریدایرکت‌های دستی</h2><p class="description">همه دائمی (۳۰۱) هستند و فقط وقتی به کار می‌روند که نشانی قدیمی دیگر صفحه‌ای نداشته باشد. نامک عوض‌شده‌ی کالا و دسته و نشانی‌های سایت قبلی خودکار درست می‌شوند و این‌جا لازم نیستند.</p><table class="widefat striped"><tbody>';
	foreach ( (array) get_option( CNS_REDIRECTS, array() ) as $from => $target ) {
		printf( '<tr><td dir="ltr" style="text-align:right">%s</td><td dir="ltr" style="text-align:right">%s</td><td>%s</td></tr>', esc_html( $from ), esc_html( $target ), cns_redirect_form( $from, 'برداشتن', '<input type="hidden" name="drop" value="1">' ) );
	}
	echo '</tbody></table><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:12px"><input type="hidden" name="action" value="cns_redirect">' . wp_nonce_field( 'cns_redirect', '_wpnonce', false, false ) . '<input type="text" name="from" dir="ltr" class="regular-text" placeholder="/old-page/" aria-label="نشانی قدیمی"> برود به ' . $to . ' <button class="button button-primary">افزودن</button></form>';
	// phpcs:enable
}
