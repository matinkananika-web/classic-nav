<?php
/**
 * Plugin Name: کارت به کارت با رسید (کلاسیک ناو)
 * Description: روش پرداخت «کارت به کارت» برای ووکامرس. خریدار بعد از ثبت سفارش شماره‌ی کارت را می‌بیند و عکس رسید را در صفحه‌ی سفارش بارگذاری می‌کند؛ مدیر رسید را در صفحه‌ی سفارش می‌بیند.
 * Version: 1.5.1
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce, classicnav-shop
 * WC requires at least: 8.0
 * Author: Classic Nav
 * License: GPLv2 or later
 * Text Domain: classicnav-card-receipt
 */

defined( 'ABSPATH' ) || exit;

const CNCR_META   = '_cncr_receipt';
const CNCR_CONFIRMED = '_cncr_confirmed';
const CNCR_MAX_MB = 5;

require __DIR__ . '/storage.php';
require __DIR__ . '/retention.php';
require __DIR__ . '/review.php';
require __DIR__ . '/backup.php';

// سازگاری با ذخیره‌سازی جدید سفارش‌ها (HPOS) و صفحه‌ی پرداخت بلوکی.
add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}
} );

add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		return;
	}
	require __DIR__ . '/class-cncr-gateway.php';
	add_filter( 'woocommerce_payment_gateways', function ( $gateways ) {
		$gateways[] = 'CNCR_Gateway';
		return $gateways;
	} );
} );

// روش پرداخت در صفحه‌ی پرداخت بلوکی هم دیده شود.
add_action( 'woocommerce_blocks_loaded', function () {
	if ( ! class_exists( \Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType::class ) ) {
		return;
	}
	require __DIR__ . '/class-cncr-blocks.php';
	add_action( 'woocommerce_blocks_payment_method_type_registration', function ( $registry ) {
		$registry->register( new CNCR_Blocks() );
	} );
} );

function cncr_gateway() {
	return WC()->payment_gateways()->payment_gateways()['cncr'] ?? null;
}

/** سفارش تازه، با قفلی که نمی‌گذارد لغو خودکار هم‌زمان با این کار انجام شود. */
function cncr_lock( int $order_id ): ?WC_Order {
	$order = function_exists( 'cns_lock_order' ) ? cns_lock_order( $order_id ) : wc_get_order( $order_id );
	return $order instanceof WC_Order ? $order : null;
}

/** آیا شماره‌ی کارت فقط بعد از تأیید موجودی نشان داده می‌شود؟ */
function cncr_confirm_first(): bool {
	$gw = cncr_gateway();
	return ! $gw || 'yes' === $gw->get_option( 'confirm_first', 'yes' );
}

/** مرحله‌ی سفارش: pending منتظر تأیید موجودی، pay منتظر واریز، review رسید رسیده، '' تمام‌شده. */
function cncr_stage( WC_Order $order ): string {
	if ( ! cncr_needs_receipt( $order ) ) {
		return '';
	}
	if ( $order->get_meta( CNCR_META ) ) {
		return 'review';
	}
	return $order->get_meta( CNCR_CONFIRMED ) || ! cncr_confirm_first() ? 'pay' : 'pending';
}

/** آیا این سفارش هنوز منتظر رسید است؟ */
function cncr_needs_receipt( WC_Order $order ) {
	return 'cncr' === $order->get_payment_method() && $order->has_status( apply_filters( 'cncr_open_statuses', array( 'on-hold', 'pending' ) ) );
}

/** خریدار همین سفارش: صاحب حساب، یا مهمانی که با لینک امن آمده است. قانونش در «هسته‌ی فروشگاه» است. */
function cncr_is_buyer( WC_Order $order, string $key = '' ): bool {
	return function_exists( 'cns_is_order_buyer' ) && cns_is_order_buyer( $order, $key );
}

/** شماره‌ی کارت و فرستادن رسید، در صفحه‌ی وضعیت سفارش و «مشاهده‌ی سفارش»؛ با ظاهر خود سایت. */
function cncr_box( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order || 'cncr' !== $order->get_payment_method() ) {
		return;
	}
	$status = isset( $_GET['cncr'] ) ? sanitize_key( $_GET['cncr'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$errors = array(
		'type'  => 'عکس JPG، PNG، WebP، HEIC یا فایل PDF انتخاب کنید.',
		'size'  => 'حجم فایل باید کمتر از ' . strtr( (string) CNCR_MAX_MB, array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ) ) . ' مگابایت باشد.',
		'empty' => 'فایلی انتخاب نشده بود.',
		'fail'  => 'بارگذاری انجام نشد. دوباره امتحان کنید.',
		'auth'  => 'این صفحه منقضی شده است. صفحه را تازه کنید و دوباره بفرستید.',
	);
	if ( isset( $errors[ $status ] ) ) {
		printf( '<p role="alert">%s</p>', esc_html( $errors[ $status ] ) );
	}
	$gw = cncr_gateway();
	if ( 'pay' !== cncr_stage( $order ) || ! $gw || ! cncr_is_buyer( $order ) ) {
		return;
	}
	$rejected = cncr_rejected( $order );
	if ( $rejected ) {
		printf( '<p role="alert">%s</p>', esc_html( 'رسید قبلی پذیرفته نشد: ' . end( $rejected )['reason'] . ' رسید درست را بفرستید. اگر واریز کرده‌اید، دوباره واریز نکنید.' ) );
	}
	$digits = preg_replace( '/\D/', '', strtr( (string) $gw->get_option( 'card_number' ), array_combine( array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ), range( 0, 9 ) ) ) );
	$holder = implode( '، ', array_filter( array( $gw->get_option( 'card_holder' ), $gw->get_option( 'bank' ) ) ) );
	?>
	<h3 id="receipt">پرداخت کارت‌به‌کارت</h3><?php if ( $holder ) : ?><p><?php echo esc_html( $holder ); ?></p><?php endif; ?><bdi dir="ltr"><?php echo esc_html( trim( chunk_split( $digits, 4, ' ' ) ) ); ?></bdi><button type="button" data-copy-card="<?php echo esc_attr( $digits ); ?>">کپی شماره کارت</button><p>عکس رسید را بدون اطلاعات اضافی کارت انتخاب کنید. اگر قبلاً پرداخت کرده‌اید فقط رسید را دوباره بفرستید.</p>
	<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="cncr_upload">
		<input type="hidden" name="order_id" value="<?php echo esc_attr( $order->get_id() ); ?>">
		<input type="hidden" name="back" value="<?php echo esc_url( remove_query_arg( 'cncr' ) ); ?>">
		<?php wp_nonce_field( 'cncr_upload_' . $order->get_id(), 'cncr_nonce' ); ?>
		<input type="file" name="cncr_file" accept="image/jpeg,image/png,image/webp,image/heic,application/pdf" aria-label="عکس رسید" required><button type="submit">ارسال رسید</button>
	</form>
	<?php
}
add_action( 'woocommerce_thankyou_cncr', 'cncr_box', 5 );
add_action( 'woocommerce_view_order', 'cncr_box', 5 );

/** دریافت فایل رسید. */
function cncr_handle_upload() {
	$order_id = absint( $_POST['order_id'] ?? 0 );
	$back     = esc_url_raw( wp_unslash( $_POST['back'] ?? '' ) );
	$back     = $back ? wp_validate_redirect( $back, home_url( '/' ) ) : home_url( '/' );
	$go       = function ( $code ) use ( $back ) {
		wp_safe_redirect( add_query_arg( 'cncr', $code, $back ) . '#receipt' );
		exit;
	};

	$order = wc_get_order( $order_id );
	$nonce = sanitize_text_field( wp_unslash( $_POST['cncr_nonce'] ?? '' ) );
	if ( ! $order || ! cncr_is_buyer( $order ) || ! wp_verify_nonce( $nonce, 'cncr_upload_' . $order_id ) ) {
		$go( 'auth' );
	}
	if ( 'pay' !== cncr_stage( $order ) ) {
		$go( 'ok' );
	}
	if ( in_array( $_FILES['cncr_file']['error'] ?? 0, array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ) {
		$go( 'size' );
	}
	if ( ! is_string( $_FILES['cncr_file']['tmp_name'] ?? null ) || ! is_uploaded_file( $_FILES['cncr_file']['tmp_name'] ) || UPLOAD_ERR_OK !== ( $_FILES['cncr_file']['error'] ?? 1 ) ) {
		$go( 'empty' );
	}
	if ( filesize( $_FILES['cncr_file']['tmp_name'] ) > CNCR_MAX_MB * MB_IN_BYTES ) {
		$go( 'size' );
	}

	$ext = cncr_real_type( $_FILES['cncr_file']['tmp_name'] );
	if ( ! $ext ) {
		$go( 'type' );
	}
	$order = cncr_lock( $order_id );
	if ( ! $order || 'pay' !== cncr_stage( $order ) ) {
		$go( 'ok' ); // همین لحظه رسید دیگری رسیده یا سفارش بسته شده است.
	}
	$name = cncr_store( $_FILES['cncr_file']['tmp_name'], $ext );
	if ( ! $name ) {
		$go( 'fail' );
	}

	// بارگذاری رسید وضعیت پرداخت سفارش را عوض نمی‌کند؛ پرداخت را فقط آدم بعد از دیدن واریز تأیید می‌کند.
	$order->update_meta_data( CNCR_META, $name );
	$order->update_meta_data( CNCR_TIME, time() );
	$order->add_order_note( 'خریدار رسید کارت به کارت را بارگذاری کرد. رسید را در کادر «رسید کارت به کارت» ببینید و اگر پول رسیده، در همان کادر پرداخت را تأیید کنید.' );
	$order->save();

	do_action( 'cncr_receipt_uploaded', $order );

	// خبر به مدیر.
	wp_mail(
		get_option( 'admin_email' ),
		'رسید کارت به کارت برای سفارش #' . $order->get_order_number(),
		"رسید سفارش #{$order->get_order_number()} بارگذاری شد.\nمبلغ: " . wp_strip_all_tags( $order->get_formatted_order_total() ) . "\nبررسی: " . $order->get_edit_order_url()
	);
	$go( 'ok' );
}
add_action( 'admin_post_cncr_upload', 'cncr_handle_upload' );
add_action( 'admin_post_nopriv_cncr_upload', 'cncr_handle_upload' );

/** دیدن رسید: فقط کسی که دسترسی «رسید» دارد. نقش «مسئول سفارش‌ها» ندارد. */
function cncr_can_view_receipts(): bool {
	return current_user_can( 'cn_view_receipts' ) || current_user_can( 'manage_options' );
}
add_action( 'admin_post_cncr_view', function () {
	$order_id = absint( $_GET['order_id'] ?? 0 );
	check_admin_referer( 'cncr_view_' . $order_id );
	if ( ! cncr_can_view_receipts() ) {
		do_action( 'classicnav_audit', 'receipt_denied', array( 'note' => "سفارش $order_id" ) );
		wp_die( 'اجازه‌ی دیدن این رسید را ندارید.', 403 );
	}
	$order = wc_get_order( $order_id );
	$name  = $order ? (string) $order->get_meta( CNCR_META ) : '';
	if ( $order && isset( $_GET['rejected'] ) ) {
		$name = cncr_rejected( $order )[ absint( $_GET['rejected'] ) ]['name'] ?? '';
	}
	$path = cncr_path( $name );
	if ( ! $path ) {
		wp_die( 'رسیدی پیدا نشد.', 404 );
	}
	$ext = cncr_real_type( $path );
	do_action( 'classicnav_audit', 'receipt_viewed', array( 'note' => "سفارش $order_id" ) );
	while ( ob_get_level() ) {
		ob_end_clean();
	}
	nocache_headers();
	header( 'Cache-Control: no-store, private, max-age=0' );
	header( 'Content-Type: ' . ( cncr_types()[ $ext ] ?? 'application/octet-stream' ) );
	header( 'Content-Length: ' . filesize( $path ) );
	header( 'Content-Disposition: ' . ( $ext && 'pdf' !== $ext ? 'inline' : 'attachment' ) . '; filename="receipt-' . $order_id . '.' . ( $ext ? $ext : 'bin' ) . '"' );
	header( 'X-Content-Type-Options: nosniff' );
	header( "Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox" );
	readfile( $path ); // phpcs:ignore
	exit;
} );
add_action( 'admin_post_nopriv_cncr_view', fn() => wp_die( 'اجازه‌ی دیدن این رسید را ندارید.', 403 ) );

/** تأیید موجودی: از اینجا به بعد خریدار شماره‌ی کارت را می‌بیند و اگر ایمیل داده باشد خبردار می‌شود. */
add_action( 'admin_post_cncr_confirm', function () {
	$order_id = absint( $_GET['order_id'] ?? 0 );
	check_admin_referer( 'cncr_confirm_' . $order_id );
	$order = current_user_can( 'edit_shop_orders' ) ? cncr_lock( $order_id ) : null;
	if ( ! $order ) {
		wp_die( 'اجازه‌ی این کار را ندارید.', 403 );
	}
	if ( 'pending' === cncr_stage( $order ) ) {
		$order->update_meta_data( CNCR_CONFIRMED, time() );
		$order->save();
		do_action( 'classicnav_audit', 'stock_confirmed', array( 'note' => "سفارش $order_id" ) );
		$order->add_order_note( 'موجودی سفارش تأیید شد. مبلغ را کارت به کارت کنید و رسید را از این نشانی بفرستید: ' . $order->get_checkout_order_received_url(), $order->get_billing_email() ? 1 : 0, true );
		do_action( 'cncr_stock_confirmed', $order );
	}
	wp_safe_redirect( $order->get_edit_order_url() );
	exit;
} );

/** کادر رسید در صفحه‌ی ویرایش سفارش. */
add_action( 'add_meta_boxes', function () {
	$screens = array( 'shop_order' );
	if ( function_exists( 'wc_get_page_screen_id' ) ) {
		$screens[] = wc_get_page_screen_id( 'shop-order' );
	}
	foreach ( array_unique( $screens ) as $screen ) {
		add_meta_box( 'cncr-receipt', 'رسید کارت به کارت', function ( $post_or_order ) {
			$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );
			if ( ! $order || 'cncr' !== $order->get_payment_method() ) {
				echo '<p>این سفارش کارت به کارت نیست.</p>';
				return;
			}
			if ( 'pending' === cncr_stage( $order ) ) {
				$url = wp_nonce_url( admin_url( 'admin-post.php?action=cncr_confirm&order_id=' . $order->get_id() ), 'cncr_confirm_' . $order->get_id() );
				printf( '<p>خریدار منتظر تأیید موجودی است و هنوز شماره‌ی کارت را نمی‌بیند.</p><p><a class="button button-primary" href="%s">موجودی تأیید شد</a></p>', esc_url( $url ) );
				return;
			}
			if ( $gone = (int) $order->get_meta( CNCR_GONE ) ) {
				printf( '<p>رسید در %s طبق مدت نگه‌داری پاک شد.</p>', esc_html( wp_date( get_option( 'date_format' ), $gone ) ) );
				return;
			}
			cncr_rejected_list( $order );
			if ( ! $order->get_meta( CNCR_META ) ) {
				echo '<p>هنوز رسیدی بارگذاری نشده است.</p>';
				return;
			}
			if ( ! cncr_can_view_receipts() ) {
				echo '<p>رسید رسیده است. دیدن آن فقط با «مسئول مالی» یا مدیر است.</p>';
				return;
			}
			$url = wp_nonce_url( admin_url( 'admin-post.php?action=cncr_view&order_id=' . $order->get_id() ), 'cncr_view_' . $order->get_id() );
			printf( '<p><a class="button" href="%s" target="_blank" rel="noopener">دیدن رسید</a></p>', esc_url( $url ) );
			if ( $last4 = $order->get_meta( '_cncr_last4' ) ) {
				printf( '<p>چهار رقم آخر کارت خریدار: <strong dir="ltr">%s</strong></p>', esc_html( $last4 ) );
			}
			cncr_review_form( $order );
		}, $screen, 'side', 'high' );
	}
} );

/** سفارش‌های کارت به کارتی که بعد از چند روز رسید ندارند، لغو و کالا به ویترین برمی‌گردد. */
add_action( 'cncr_cancel_unpaid', function () {
	if ( function_exists( 'cns_deadlines' ) ) {
		return; // مهلت همه‌ی مرحله‌ها با «هسته‌ی فروشگاه» است.
	}
	$gw   = WC()->payment_gateways()->payment_gateways()['cncr'] ?? null;
	$days = $gw ? (int) $gw->get_option( 'cancel_days', 2 ) : 2;
	if ( $days < 1 ) {
		return;
	}
	$orders = wc_get_orders( array(
		'payment_method' => 'cncr',
		'status'         => array( 'on-hold' ),
		'date_created'   => '<' . ( time() - $days * DAY_IN_SECONDS ),
		'limit'          => 50,
	) );
	foreach ( $orders as $order ) {
		// مهلت از وقتی شروع می‌شود که خریدار شماره‌ی کارت را دیده باشد.
		$since = max( (int) $order->get_meta( CNCR_CONFIRMED ), $order->get_date_created()->getTimestamp() );
		// کسی که یک بار رسید فرستاده شاید پول را هم زده باشد؛ چنین سفارشی را فقط آدم لغو می‌کند.
		if ( 'pay' === cncr_stage( $order ) && ! cncr_rejected( $order ) && $since < time() - $days * DAY_IN_SECONDS ) {
			$order->update_status( 'cancelled', 'رسیدی در ' . $days . ' روز نرسید؛ سفارش لغو شد و کالا به ویترین برگشت.' );
		}
	}
} );
register_activation_hook( __FILE__, function () {
	if ( ! wp_next_scheduled( 'cncr_cancel_unpaid' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', 'cncr_cancel_unpaid' );
	}
	cncr_dir();
} );
register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'cncr_cancel_unpaid' );
	wp_clear_scheduled_hook( 'cncr_expire_receipts' );
} );

/** در ایمیل «در انتظار» خریدار، شماره‌ی کارت و پیوند بارگذاری رسید هم بیاید. */
add_action( 'woocommerce_email_before_order_table', function ( $order, $sent_to_admin, $plain_text ) {
	if ( $sent_to_admin || ! $order instanceof WC_Order || 'pay' !== cncr_stage( $order ) ) {
		return;
	}
	$gw   = WC()->payment_gateways()->payment_gateways()['cncr'] ?? null;
	$card = $gw ? $gw->get_option( 'card_number' ) . ' به نام ' . $gw->get_option( 'card_holder' ) : '';
	$url  = $order->get_checkout_order_received_url() . '#receipt';
	if ( $plain_text ) {
		echo "مبلغ سفارش را به کارت {$card} بزنید و رسید را اینجا بفرستید:\n{$url}\n\n"; // phpcs:ignore
	} else {
		printf( '<p>مبلغ سفارش را به کارت <strong dir="ltr">%s</strong> بزنید و رسید را از <a href="%s">این پیوند</a> بفرستید.</p>', esc_html( $card ), esc_url( $url ) );
	}
}, 5, 3 );

/** شماره‌ی کارت مقصد پول را فقط مدیر کل عوض می‌کند؛ از هر راهی (فرم تنظیمات، REST یا افزونه‌ی دیگر). */
add_filter( 'pre_update_option_woocommerce_cncr_settings', function ( $new, $old ) {
	if ( is_user_logged_in() && ! current_user_can( 'manage_options' ) && $new !== $old ) {
		do_action( 'classicnav_audit', 'settings_denied', array( 'note' => 'کارت به کارت' ) );
		return $old;
	}
	return $new;
}, 10, 2 );
