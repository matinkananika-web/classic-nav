<?php
/**
 * «نمونه‌ی مشابه رسید، خبرم کن» در صفحه‌ی کالای فروخته‌شده.
 *
 * فقط شماره‌ی موبایل و قطعه ثبت می‌شود و مدیر در «محصولات › درخواست نمونه‌ی مشابه» می‌بیند. هیچ پیامکی خودکار فرستاده نمی‌شود؛
 * مدیر خودش تماس می‌گیرد و درخواست را می‌بندد یا پاک می‌کند.
 *
 * لغو فقط با صاحب شماره است: یا با حسابی وارد شده که همین شماره در آن تأیید شده، یا کدی را می‌نویسد که به همان شماره پیامک شده است.
 */

defined( 'ABSPATH' ) || exit;

function cns_wanted_table(): string {
	return $GLOBALS['wpdb']->prefix . 'cns_wanted';
}

function cns_wanted_install(): void {
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . cns_wanted_table() . ' (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		product_id bigint(20) unsigned NOT NULL,
		phone varchar(11) NOT NULL,
		created int(10) unsigned NOT NULL,
		done int(10) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		UNIQUE KEY one (product_id,phone),
		KEY open (done,id)
	) ' . $GLOBALS['wpdb']->get_charset_collate() . ';' );
}

/** ۰۹۱۲…، ‎+98912…، 98912… یا 912… → 0912… ؛ نامعتبر → خالی. */
function cns_wanted_phone( string $value ): string {
	$value = preg_replace( '/^(?:0098|98|0)?(?=9\d{9}$)/', '0', preg_replace( '/\D/', '', cns_en_digits( $value ) ) );
	return preg_match( '/^09\d{9}$/', $value ) ? $value : '';
}

/** زمان باز شدن فرم، با امضا. */
function cns_wanted_stamp( ?int $time = null ): string {
	$time = $time ?? time();
	return $time . '.' . substr( wp_hash( 'cns_wanted' . $time ), 0, 20 );
}

/** یک درخواست را می‌شمارد؛ true یعنی از سقف ([ثانیه => تعداد]) گذشته است. */
function cns_wanted_over( string $who, array $limits ): bool {
	if ( function_exists( 'cnl_hit' ) ) {
		return (bool) cnl_hit( 'wanted' . $who, $limits );
	}
	$over = false; // افزونه‌ی ورود خاموش است.
	foreach ( $limits as $seconds => $max ) {
		$key  = 'cns_w_' . md5( wp_salt() . $who . $seconds );
		$n    = (int) get_transient( $key );
		$over = $over || $n >= $max;
		$n < $max && set_transient( $key, $n + 1, $seconds );
	}
	return $over;
}

/** پیام هر نتیجه برای بازدیدکننده. */
function cns_wanted_messages(): array {
	return array(
		'ok'      => 'ثبت شد. اگر نمونه‌ی مشابهی برسد، با همین شماره خبر می‌دهیم.',
		'phone'   => 'شماره‌ی موبایل درست نیست. مثل ۰۹۱۲۳۴۵۶۷۸۹ بنویسید.',
		'expired' => 'صفحه مدتی باز مانده بود. دوباره دکمه را بزنید.',
		'many'    => 'درخواست‌ها زیاد شد. کمی بعد دوباره امتحان کنید.',
		'gone'    => 'این قطعه هنوز فروخته نشده است. صفحه را تازه کنید.',
		'mine'    => 'درخواست شما برای این قطعه ثبت است. نمونه‌ی مشابهی برسد، خبر می‌دهیم.',
		'code'    => 'برای اطمینان از اینکه شماره مال شماست، کدی پیامک شد. کد را بنویسید تا درخواست لغو شود.',
		'off'     => 'درخواست لغو شد و شماره‌تان پاک شد.',
		'none'    => 'با این شماره درخواست بازی برای این قطعه نیست.',
		'contact' => 'لغو با کد هنوز فعال نیست. وارد حساب خود شوید یا در واتس‌اپ پیام بدهید.',
	);
}

/** شماره‌ی تأییدشده‌ی حسابی که وارد شده است، مثل 0912…؛ وگرنه خالی. شماره‌ی صورت‌حساب تأییدشده نیست و حساب نمی‌شود. */
function cns_wanted_verified_phone(): string {
	return is_user_logged_in() && function_exists( 'cnl_phone_of' ) ? cns_wanted_phone( cnl_phone_of( get_current_user_id() ) ) : '';
}

/** آیا صاحب این حساب برای این قطعه درخواست باز دارد؟ */
function cns_wanted_is_mine( int $product_id ): bool {
	global $wpdb;
	$phone = cns_wanted_verified_phone();
	return $phone && $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . cns_wanted_table() . ' WHERE product_id = %d AND phone = %s AND done = 0', $product_id, $phone ) ); // phpcs:ignore WordPress.DB
}

/** فرم از همین سایت و همین حالا آمده است؟ */
function cns_wanted_fresh( string $nonce, string $stamp ): bool {
	$time = (int) strstr( $stamp, '.', true );
	return wp_verify_nonce( $nonce, 'cns_wanted' ) && hash_equals( cns_wanted_stamp( $time ), $stamp ) && time() - $time >= 2;
}

function cns_wanted_save( array $in ): string {
	global $wpdb;
	$text = fn( $key ) => isset( $in[ $key ] ) && is_string( $in[ $key ] ) ? sanitize_text_field( $in[ $key ] ) : '';
	if ( '' !== $text( 'website' ) ) {
		return 'ok'; // خانه‌ی پنهان پر شده؛ ربات است و چیزی ثبت نمی‌شود.
	}
	if ( ! cns_wanted_fresh( $text( 'nonce' ), $text( 'time' ) ) ) {
		return 'expired';
	}
	$product = wc_get_product( absint( $text( 'product' ) ) );
	if ( ! $product || 'publish' !== $product->get_status() || ! cns_is_archived( $product ) ) {
		return 'gone';
	}
	$phone = cns_wanted_phone( $text( 'phone' ) );
	if ( '' === $phone ) {
		return 'phone';
	}
	if ( cns_wanted_over( 'ip' . cns_ip_hash(), array( 10 * MINUTE_IN_SECONDS => 5, DAY_IN_SECONDS => 20 ) )
		|| cns_wanted_over( 'p' . $phone, array( DAY_IN_SECONDS => 10 ) )
		|| cns_wanted_over( 'all', array( HOUR_IN_SECONDS => 100 ) ) ) {
		return 'many';
	}
	// همان شماره برای همان قطعه یک ردیف می‌ماند؛ اگر قبلاً بسته شده بود، دوباره باز می‌شود.
	$wpdb->query( $wpdb->prepare( 'INSERT INTO ' . cns_wanted_table() . ' (product_id, phone, created) VALUES (%d, %s, %d) ON DUPLICATE KEY UPDATE created = IF(done > 0, VALUES(created), created), done = 0', $product->get_id(), $phone, time() ) ); // phpcs:ignore WordPress.DB
	return $wpdb->last_error ? 'many' : 'ok';
}

/**
 * لغو درخواست. بدون کد و بدون حساب تأییدشده فقط کد می‌فرستد و نمی‌گوید این شماره درخواستی دارد یا نه.
 *
 * @return string|WP_Error نتیجه، یا خطای کد با پیام خودش
 */
function cns_wanted_cancel( array $in ) {
	global $wpdb;
	$text = fn( $key ) => isset( $in[ $key ] ) && is_string( $in[ $key ] ) ? sanitize_text_field( $in[ $key ] ) : '';
	if ( ! cns_wanted_fresh( $text( 'nonce' ), $text( 'time' ) ) ) {
		return 'expired';
	}
	$own   = cns_wanted_verified_phone();
	$phone = '' === $text( 'phone' ) && $own ? $own : cns_wanted_phone( $text( 'phone' ) );
	if ( '' === $phone ) {
		return 'phone';
	}
	if ( $phone !== $own ) {
		if ( ! function_exists( 'cnl_use_code' ) || ! cnl_phone_ready() ) {
			return 'contact';
		}
		$code = preg_replace( '/\D/', '', cns_en_digits( $text( 'code' ) ) );
		$done = '' === $code ? cnl_issue_code( 'wanted', 'phone', cnl_phone( $phone ) ) : cnl_use_code( 'wanted', 'phone', cnl_phone( $phone ), $code );
		if ( is_wp_error( $done ) || '' === $code ) {
			return is_wp_error( $done ) ? $done : 'code';
		}
	}
	// ردیف «خبر داده‌شده» هم پاک می‌شود تا شماره جایی نماند.
	return $wpdb->delete( cns_wanted_table(), array( 'product_id' => absint( $text( 'product' ) ), 'phone' => $phone ) ) ? 'off' : 'none'; // phpcs:ignore WordPress.DB
}

function cns_wanted_post(): void {
	// phpcs:disable WordPress.Security.NonceVerification -- داخل هر دو تابع بررسی می‌شود.
	$in     = wp_unslash( $_POST );
	$cancel = 'cancel' === ( $in['do'] ?? '' );
	$result = $cancel ? cns_wanted_cancel( $in ) : cns_wanted_save( $in );
	$error  = is_wp_error( $result ) ? $result->get_error_message() : '';
	$result = $error ? 'code' : $result;
	// phpcs:enable
	if ( isset( $_POST['json'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		nocache_headers();
		wp_send_json( array(
			'ok'      => ! $error && in_array( $result, $cancel ? array( 'off', 'none', 'code' ) : array( 'ok' ), true ),
			'state'   => $error ? 'error' : $result,
			'message' => $error ? $error : cns_wanted_messages()[ $result ],
		) + ( 'expired' === $result ? array( 'nonce' => wp_create_nonce( 'cns_wanted' ), 'time' => cns_wanted_stamp( time() - 2 ) ) : array() ) );
	}
	$back = wp_get_referer();
	wp_safe_redirect( add_query_arg( 'wanted', $result, remove_query_arg( 'wanted', $back ? $back : home_url( '/' ) ) ) . '#wanted' );
	exit;
}
add_action( 'admin_post_nopriv_cns_wanted', 'cns_wanted_post' );
add_action( 'admin_post_cns_wanted', 'cns_wanted_post' );

/* ---- پیشخوان ---- */

function cns_wanted_open(): int {
	return (int) $GLOBALS['wpdb']->get_var( 'SELECT COUNT(*) FROM ' . cns_wanted_table() . ' WHERE done = 0' ); // phpcs:ignore WordPress.DB
}

add_action( 'admin_menu', function () {
	if ( (int) get_option( 'cns_setup' ) < 2 ) {
		return;
	}
	$open = cns_wanted_open();
	add_submenu_page( 'edit.php?post_type=product', 'درخواست نمونه‌ی مشابه', 'درخواست نمونه‌ی مشابه' . ( $open ? ' <span class="awaiting-mod">' . cns_fa_digits( $open ) . '</span>' : '' ), 'manage_woocommerce', 'cns-wanted', 'cns_wanted_page' );
}, 60 );

add_action( 'admin_post_cns_wanted_do', function () {
	global $wpdb;
	$id = absint( $_POST['id'] ?? 0 );
	check_admin_referer( 'cns_wanted_' . $id );
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'دسترسی ندارید.', 403 );
	}
	if ( 'delete' === ( $_POST['do'] ?? '' ) ) {
		$wpdb->delete( cns_wanted_table(), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
	} else {
		$wpdb->update( cns_wanted_table(), array( 'done' => 'open' === ( $_POST['do'] ?? '' ) ? 0 : time() ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
	}
	$back = wp_get_referer();
	wp_safe_redirect( $back ? $back : admin_url( 'edit.php?post_type=product&page=cns-wanted' ) );
	exit;
} );

function cns_wanted_page(): void {
	global $wpdb;
	$done  = isset( $_GET['done'] ); // phpcs:ignore WordPress.Security.NonceVerification
	$page  = max( 1, absint( $_GET['paged'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$where = $done ? 'done > 0' : 'done = 0';
	$table = cns_wanted_table();
	// phpcs:disable WordPress.DB
	$all  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE $where" );
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE $where ORDER BY id DESC LIMIT 30 OFFSET %d", ( $page - 1 ) * 30 ) );
	// phpcs:enable
	$url     = admin_url( 'edit.php?post_type=product&page=cns-wanted' );
	$similar = array();
	echo '<div class="wrap" dir="rtl"><h1>درخواست نمونه‌ی مشابه</h1><p>مشتری‌هایی که از صفحه‌ی یک کالای فروخته‌شده خواسته‌اند با رسیدن نمونه‌ی مشابه خبرشان کنید. سایت خودش پیامی نمی‌فرستد؛ تماس با شماست.</p>';
	printf( '<ul class="subsubsub"><li><a href="%s"%s>باز</a> | </li><li><a href="%s"%s>خبر داده‌شده</a></li></ul>', esc_url( $url ), $done ? '' : ' class="current"', esc_url( $url . '&done=1' ), $done ? ' class="current"' : '' );
	echo '<table class="wp-list-table widefat striped"><thead><tr><th>قطعه‌ی فروخته‌شده</th><th>موبایل</th><th>تاریخ</th><th>مشابه‌های موجود</th><th></th></tr></thead><tbody>';
	foreach ( $rows as $row ) {
		$product = wc_get_product( $row->product_id );
		if ( ! isset( $similar[ $row->product_id ] ) ) {
			$similar[ $row->product_id ] = $product ? array_map( fn( $id ) => sprintf( '<a href="%s">%s</a>', esc_url( get_permalink( $id ) ), esc_html( get_the_title( $id ) ) ), array_slice( array_filter( cns_similar( $product ), fn( $id ) => cns_can_buy( wc_get_product( $id ) ) ), 0, 3 ) ) : array();
		}
		$button = fn( $do, $label, $class ) => sprintf( '<button class="button%s" name="do" value="%s">%s</button> ', $class, $do, $label );
		printf(
			'<tr><td>%s</td><td><a href="tel:%2$s" dir="ltr">%2$s</a><br><a href="https://wa.me/98%3$s" target="_blank" rel="noopener noreferrer">واتس‌اپ</a></td><td>%4$s</td><td>%5$s</td><td><form method="post" action="%6$s"><input type="hidden" name="action" value="cns_wanted_do"><input type="hidden" name="id" value="%7$d">%8$s%9$s</form></td></tr>',
			$product ? sprintf( '<a href="%s">%s</a>', esc_url( get_permalink( $row->product_id ) ), esc_html( $product->get_name() ) ) : 'کالا حذف شده',
			esc_html( $row->phone ),
			esc_attr( substr( $row->phone, 1 ) ),
			esc_html( wp_date( 'Y/m/d H:i', (int) $row->created ) ),
			$similar[ $row->product_id ] ? implode( '<br>', $similar[ $row->product_id ] ) : 'فعلاً چیزی نیست', // phpcs:ignore WordPress.Security.EscapeOutput
			esc_url( admin_url( 'admin-post.php' ) ),
			(int) $row->id,
			wp_nonce_field( 'cns_wanted_' . $row->id, '_wpnonce', true, false ), // phpcs:ignore WordPress.Security.EscapeOutput
			$button( $done ? 'open' : 'done', $done ? 'دوباره باز شود' : 'خبر دادم', '' ) . $button( 'delete', 'پاک شود', '-link button-link-delete' ) // phpcs:ignore WordPress.Security.EscapeOutput
		);
	}
	echo $rows ? '' : '<tr><td colspan="5">درخواستی نیست.</td></tr>';
	echo '</tbody></table><div class="tablenav"><div class="tablenav-pages">' . paginate_links( array( 'base' => add_query_arg( 'paged', '%#%', $done ? $url . '&done=1' : $url ), 'format' => '', 'current' => $page, 'total' => max( 1, (int) ceil( $all / 30 ) ) ) ) . '</div></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
}
