<?php
/**
 * پیشخوان: راهنمای فعال‌سازی و آزمون اتصال زیر تنظیمات درگاه، و کادر تراکنش‌ها در صفحه‌ی سفارش.
 */

defined( 'ABSPATH' ) || exit;

/** کد مرچنت مقصد پول را عوض می‌کند؛ فقط مدیر کل، از هر راهی. */
add_filter( 'pre_update_option_woocommerce_' . CNZB_ID . '_settings', function ( $new, $old ) {
	if ( is_user_logged_in() && ! current_user_can( 'manage_options' ) && $new !== $old ) {
		do_action( 'classicnav_audit', 'settings_denied', array( 'note' => 'زیبال' ) );
		return $old;
	}
	if ( is_array( $new ) && is_array( $old ) && ( $new['merchant'] ?? '' ) !== ( $old['merchant'] ?? '' ) || ( $new['mode'] ?? '' ) !== ( $old['mode'] ?? '' ) ) {
		do_action( 'classicnav_audit', 'settings_changed', array( 'note' => 'زیبال: مرچنت یا حالت' ) );
	}
	return $new;
}, 10, 2 );

function cnzb_admin_help(): void {
	$ip  = sanitize_text_field( wp_unslash( $_SERVER['SERVER_ADDR'] ?? '' ) );
	$say = get_transient( 'cnzb_say_' . get_current_user_id() );
	delete_transient( 'cnzb_say_' . get_current_user_id() );
	if ( is_array( $say ) ) {
		printf( '<div class="notice notice-%s inline"><p>%s</p></div>', esc_attr( $say[0] ), esc_html( $say[1] ) );
	}
	?>
	<h2>پیش از فعال کردن حالت واقعی</h2>
	<ol>
		<li>در پنل زیبال، دامنه‌ی درگاه باید <code dir="ltr"><?php echo esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ); ?></code> باشد.</li>
		<li>IP سرور باید در پنل زیبال ثبت شود.<?php echo $ip ? ' نشانی‌ای که این سرور نشان می‌دهد <code dir="ltr">' . esc_html( $ip ) . '</code> است؛ اگر هاست IP خروجی جدا دارد، از پشتیبانی هاست بپرسید.' : ' آن را از پشتیبانی هاست بگیرید.'; ?></li>
		<li>کد مرچنت را بالا وارد کنید، حالت را «واقعی» بگذارید، ذخیره کنید و «آزمون اتصال» را بزنید.</li>
		<li>مهلت رزرو کالا در <a href="<?php echo esc_url( admin_url( 'admin.php?page=cns-settings' ) ); ?>">ووکامرس › فروشگاه کلاسیک ناو</a> است.</li>
	</ol>
	<p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cnzb_ping' ), 'cnzb_ping' ) ); ?>">آزمون اتصال (<?php echo cnzb_live() ? 'واقعی' : 'آزمایشی'; ?>)</a></p>
	<p class="description">یک درخواست ۱۰٬۰۰۰ ریالی ساخته می‌شود ولی کسی به درگاه نمی‌رود و پولی جابه‌جا نمی‌شود. در پنل زیبال به‌شکل «پرداخت‌نشده» دیده می‌شود.</p>
	<?php
}

add_action( 'admin_post_cnzb_ping', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'اجازه‌ی این کار را ندارید.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'cnzb_ping' );
	$live = cnzb_live();
	if ( $live && ! cnzb_merchant_ok( cnzb_merchant( true ) ) ) {
		$say = array( 'error', 'اول کد مرچنت واقعی را وارد و ذخیره کنید.' );
	} else {
		$r   = cnzb_request( $live, 10000, WC()->api_request_url( CNZB_ID ), 'test-' . time(), 'آزمون اتصال' );
		$say = is_wp_error( $r ) ? array( 'error', 'اتصال آماده نیست: ' . $r->get_error_message() . '.' ) : array( 'success', 'زیبال درخواست را پذیرفت. اتصال ' . ( $live ? 'واقعی' : 'آزمایشی' ) . ' آماده است.' );
	}
	set_transient( 'cnzb_say_' . get_current_user_id(), $say, 60 );
	wp_safe_redirect( admin_url( 'admin.php?page=wc-settings&tab=checkout&section=' . CNZB_ID ) );
	exit;
} );

add_action( 'admin_notices', function () {
	$o = cnzb_options();
	if ( 'yes' !== $o['enabled'] || ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$link = ' <a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout&section=' . CNZB_ID ) ) . '">تنظیمات زیبال</a>';
	if ( 'live' !== $o['mode'] ) {
		echo '<div class="notice notice-info"><p>درگاه زیبال در حالت آزمایشی است و پول واقعی نمی‌گیرد.' . ( (int) get_option( 'blog_public' ) ? ' مشتری‌ها آن را نمی‌بینند.' : '' ) . $link . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	} elseif ( ! cnzb_merchant_ok( trim( $o['merchant'] ) ) ) {
		echo '<div class="notice notice-warning"><p>درگاه زیبال روی حالت واقعی است ولی کد مرچنت وارد نشده؛ مشتری‌ها آن را نمی‌بینند.' . $link . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
} );

/* ---- کادر تراکنش‌ها ---- */

add_action( 'plugins_loaded', function () {
	if ( ! function_exists( 'cns_order_box' ) ) {
		return;
	}
	cns_order_box( 'cnzb-tx', 'تراکنش‌های زیبال', function ( WC_Order $order ) {
		$list = cnzb_of( $order->get_id() );
		if ( ! $list ) {
			echo '<p>این سفارش به درگاه زیبال نرفته است.</p>';
			return;
		}
		$name = array( 'open' => 'منتظر پرداخت', 'unknown' => 'نامعلوم، در حال بررسی', 'paid' => 'تأیید شده', 'failed' => 'ناموفق', 'late' => 'دیر رسید و تأیید نشد', 'wrong' => 'ناسازگار، تأیید نشد', 'closed' => 'رسیدگی شد' );
		$busy = false;
		foreach ( $list as $tx ) {
			$busy = $busy || in_array( $tx->state, array( 'open', 'unknown', 'late' ), true );
			printf(
				'<p style="border-bottom:1px solid #f0f0f1;padding-bottom:8px"><strong>%s</strong>%s<br>شناسه: <code dir="ltr">%s</code>%s<br>%s ریال، %s%s</p>',
				esc_html( $name[ $tx->state ] ?? $tx->state ),
				$tx->live ? '' : ' (آزمایشی)',
				esc_html( $tx->track ),
				$tx->ref ? '<br>شماره پیگیری: <code dir="ltr">' . esc_html( $tx->ref ) . '</code>' : '',
				esc_html( number_format( (int) $tx->rials ) ),
				esc_html( cns_jalali( (int) $tx->created ) ),
				$tx->status ? '<br>' . esc_html( cnzb_status_text( (int) $tx->status ) ) : ''
			);
			if ( cnzb_can_close( $tx ) && cns_can_money() ) {
				echo 'unknown' === $tx->state ? '<p class="description">اول «پرسیدن دوباره از زیبال» را بزنید. اگر باز هم نامعلوم ماند، در پنل زیبال ببینید پول رسیده یا نه: اگر رسیده، پرداخت را در کادر «پرداخت» تأیید کنید؛ اگر نرسیده، این پرونده را ببندید تا کالا آزاد شود.</p>' : '';
				// فرم داخل فرم سفارش جا نمی‌گیرد؛ با ویژگی form به فرم جدای پایین صفحه وصل است.
				printf( '<p><input type="text" name="why" form="cnzb-close-%1$d" class="widefat" maxlength="150" placeholder="مثلاً: وجه در پنل زیبال برگشت"><button class="button" form="cnzb-close-%1$d">رسیدگی شد</button></p>', (int) $tx->id );
				add_action( 'admin_footer', function () use ( $tx ) {
					printf( '<form method="post" id="cnzb-close-%1$d" action="%2$s"><input type="hidden" name="action" value="cnzb_close"><input type="hidden" name="tx" value="%1$d">%3$s</form>', (int) $tx->id, esc_url( admin_url( 'admin-post.php' ) ), wp_nonce_field( 'cnzb_close_' . (int) $tx->id, '_wpnonce', false, false ) ); // phpcs:ignore WordPress.Security.EscapeOutput
				} );
			}
		}
		if ( $busy ) {
			printf( '<p><a class="button" href="%s">پرسیدن دوباره از زیبال</a></p>', esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cnzb_ask&order_id=' . $order->get_id() ), 'cnzb_ask_' . $order->get_id() ) ) );
		}
		echo '<p class="description">شماره‌ی کارت خریدار در سایت نگه داشته نمی‌شود. برگشت وجه را در پنل زیبال انجام دهید و بعد «بازپرداخت» را همین‌جا ثبت کنید.</p>';
	} );
}, 20 );

add_action( 'admin_post_cnzb_ask', function () {
	$id = absint( $_GET['order_id'] ?? 0 );
	check_admin_referer( 'cnzb_ask_' . $id );
	$order = current_user_can( 'edit_shop_orders' ) ? wc_get_order( $id ) : null;
	if ( ! $order instanceof WC_Order ) {
		wp_die( 'اجازه‌ی این کار را ندارید.', '', array( 'response' => 403 ) );
	}
	foreach ( cnzb_of( $id ) as $tx ) {
		if ( in_array( $tx->state, array( 'open', 'unknown', 'late' ), true ) ) {
			cnzb_settle( $tx );
			break;
		}
	}
	wp_safe_redirect( $order->get_edit_order_url() );
	exit;
} );

/* ---- میز سفارش‌ها ---- */

/** تراکنش‌هایی که خودکار تمام نشده‌اند و آدم باید ببیند. */
function cnzb_open_cases(): array {
	global $wpdb;
	return array_map( 'intval', $wpdb->get_col( 'SELECT DISTINCT order_id FROM ' . cnzb_table() . " WHERE state IN ('late','wrong') OR ( state = 'unknown' AND tries > 2 ) ORDER BY order_id LIMIT 100" ) ); // phpcs:ignore WordPress.DB
}
add_filter( 'cns_desk_review_ids', fn( $ids ) => array_merge( (array) $ids, cnzb_open_cases() ) );
add_action( 'cns_desk_status', function ( WC_Order $order ) {
	foreach ( cnzb_of( $order->get_id() ) as $tx ) {
		if ( in_array( $tx->state, array( 'late', 'wrong', 'unknown' ), true ) ) {
			echo '<span class="description is-late">' . esc_html( array( 'late' => 'پرداخت آنلاین دیر یا اضافه رسیده', 'wrong' => 'تراکنش با سفارش نمی‌خواند', 'unknown' => 'نتیجه‌ی تراکنش معلوم نیست' )[ $tx->state ] ) . '</span>';
			return;
		}
	}
} );

/** پرونده‌ای که آدم می‌تواند ببندد: دیررسیده، ناسازگار، یا نامعلومی که چند بار پرسیده شده و جواب نیامده. */
function cnzb_can_close( object $tx ): bool {
	return in_array( $tx->state, array( 'late', 'wrong' ), true ) || ( 'unknown' === $tx->state && (int) $tx->tries > 2 );
}

/** مسئول مالی بعد از پیگیری در پنل زیبال، پرونده را می‌بندد. وضعیت سفارش و پول عوض نمی‌شود. */
add_action( 'admin_post_cnzb_close', function () {
	$id = absint( $_POST['tx'] ?? 0 );
	check_admin_referer( 'cnzb_close_' . $id );
	$tx    = cnzb_tx( $id );
	$order = $tx ? wc_get_order( (int) $tx->order_id ) : null;
	if ( ! $order instanceof WC_Order || ! cns_can_money() ) {
		wp_die( 'این کار فقط با مدیر کل یا مسئول مالی است.', '', array( 'response' => 403 ) );
	}
	$why = cns_reason( wp_unslash( $_POST['why'] ?? '' ) );
	if ( mb_strlen( $why ) >= 3 && cnzb_can_close( $tx ) ) {
		cnzb_set( $tx, array( 'state' => 'closed' ) );
		$order->add_order_note( 'تراکنش زیبال ' . $tx->track . ' رسیدگی شد: ' . $why, 0, true );
		cns_money_log( 'payment_case_closed', $order, $why );
	}
	wp_safe_redirect( $order->get_edit_order_url() );
	exit;
} );
