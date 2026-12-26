<?php
/**
 * Plugin Name: کارت به کارت با رسید (کلاسیک ناو)
 * Description: روش پرداخت «کارت به کارت» برای ووکامرس. خریدار بعد از ثبت سفارش شماره‌ی کارت را می‌بیند و عکس رسید را در صفحه‌ی سفارش بارگذاری می‌کند؛ مدیر رسید را در صفحه‌ی سفارش می‌بیند.
 * Version: 1.6.0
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

/** سفارش تازه منتظر تأیید موجودی نمی‌ماند. این تابع فقط برای قالب نسخه‌ی پیش مانده است. */
function cncr_confirm_first(): bool {
	return false;
}

const CNCR_LATE_HOURS = 48; // تا چند ساعت بعد از پایان مهلت، رسیدِ واریزِ به‌موقع پذیرفته می‌شود.

/**
 * مرحله‌ی سفارش: pay منتظر واریز، review رسید رسیده، late مهلت تمام شده ولی شاید پیش از آن واریز شده باشد، '' تمام‌شده.
 * pending فقط برای سفارش‌های پیش از این نسخه است که هنوز منتظر تأیید موجودی‌اند.
 */
function cncr_stage( WC_Order $order ): string {
	if ( ! cncr_needs_receipt( $order ) ) {
		$end = 'cncr' === $order->get_payment_method() && $order->has_status( 'cancelled' ) && ! $order->get_meta( CNCR_META ) ? (int) $order->get_meta( '_cns_expired' ) : 0;
		return $end && time() < $end + CNCR_LATE_HOURS * HOUR_IN_SECONDS ? 'late' : '';
	}
	if ( $order->get_meta( CNCR_META ) ) {
		return 'review';
	}
	return $order->has_status( 'cn-stock' ) && ! $order->get_meta( CNCR_CONFIRMED ) ? 'pending' : 'pay';
}

/** آیا این سفارش هنوز منتظر رسید است؟ */
function cncr_needs_receipt( WC_Order $order ) {
	return 'cncr' === $order->get_payment_method() && $order->has_status( apply_filters( 'cncr_open_statuses', array( 'on-hold', 'pending' ) ) );
}

/** خریدار همین سفارش: صاحب حساب، یا مهمانی که با لینک امن آمده است. قانونش در «هسته‌ی فروشگاه» است. */
function cncr_is_buyer( WC_Order $order, string $key = '' ): bool {
	return function_exists( 'cns_is_order_buyer' ) && cns_is_order_buyer( $order, $key );
}

/** مبلغ سفارش به ریال؛ بانک‌ها مبلغ را به ریال می‌خواهند. */
function cncr_rials( WC_Order $order ): int {
	$times = array( 'IRR' => 1, 'IRHR' => 1000, 'IRT' => 10, 'IRHT' => 10000 );
	return (int) round( (float) $order->get_total() * ( $times[ $order->get_currency() ] ?? 10 ) );
}
/** @return array{number:string,holder:string,bank:string} */
function cncr_card(): array {
	$gw = cncr_gateway();
	$fa = array_combine( array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ), range( 0, 9 ) );
	return array(
		'number' => $gw ? preg_replace( '/\D/', '', strtr( (string) $gw->get_option( 'card_number' ), $fa ) ) : '',
		'holder' => $gw ? trim( (string) $gw->get_option( 'card_holder' ) ) : '',
		'bank'   => $gw ? trim( (string) $gw->get_option( 'bank' ) ) : '',
	);
}

/** شماره‌ی کارت و فرستادن رسید، در صفحه‌ی خود سفارش. فقط برای خریدار همین سفارش و فقط وقتی سفارش قابل پرداخت است. */
function cncr_box( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order || 'cncr' !== $order->get_payment_method() ) {
		return;
	}
	$status = isset( $_GET['cncr'] ) ? sanitize_key( $_GET['cncr'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$fa     = fn( $n ) => strtr( (string) $n, array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ) );
	$errors = array(
		'type'  => 'عکس JPG، PNG، WebP، HEIC یا فایل PDF انتخاب کنید.',
		'size'  => 'حجم فایل باید کمتر از ' . $fa( CNCR_MAX_MB ) . ' مگابایت باشد.',
		'empty' => 'فایلی انتخاب نشده بود.',
		'fail'  => 'بارگذاری انجام نشد. دوباره امتحان کنید.',
		'auth'  => 'این صفحه منقضی شده است. صفحه را تازه کنید و دوباره بفرستید.',
	);
	$stage = cncr_stage( $order );
	$card  = cncr_card();
	if ( ! in_array( $stage, array( 'pay', 'late' ), true ) || ! $card['number'] || ! cncr_is_buyer( $order ) ) {
		return;
	}
	$rejected = cncr_rejected( $order );
	$money    = fn( $n ) => $fa( number_format( (float) $n, 0, '.', '٬' ) );
	$rials    = cncr_rials( $order );
	echo '<section class="pay-box" id="receipt" aria-labelledby="receipt-title">';
	if ( isset( $errors[ $status ] ) ) {
		printf( '<p class="cn-alert is-bad" role="alert">%s</p>', esc_html( $errors[ $status ] ) );
	}
	if ( 'late' === $stage ) {
		echo '<h2 id="receipt-title">پیش از پایان مهلت واریز کرده بودید؟</h2><p>رسید را همین‌جا بفرستید تا بررسی کنیم. اگر هنوز واریز نکرده‌اید، برای این سفارش مبلغی واریز نکنید.</p>';
	} else {
		if ( $rejected ) {
			printf( '<p class="cn-alert is-bad" role="alert">%s</p>', esc_html( 'رسید قبلی پذیرفته نشد: ' . end( $rejected )['reason'] . ' رسید درست را بفرستید. اگر واریز کرده‌اید، دوباره واریز نکنید.' ) );
		}
		?>
		<h2 id="receipt-title">پرداخت کارت‌به‌کارت</h2>
		<div class="pay-card">
			<div class="pay-card-top"><span><?php echo esc_html( $card['bank'] ); ?></span><i aria-hidden="true"></i></div>
			<bdi class="pay-card-number" dir="ltr" aria-label="شماره کارت"><?php foreach ( str_split( $card['number'], 4 ) as $part ) : ?><span><?php echo esc_html( $part ); ?></span><?php endforeach; ?></bdi>
			<div class="pay-card-foot"><span><small>به نام</small><?php echo esc_html( $card['holder'] ); ?></span><button type="button" data-copy="<?php echo esc_attr( $card['number'] ); ?>" data-copied="شماره کارت کپی شد">کپی شماره کارت</button></div>
		</div>
		<dl class="pay-sum">
			<div><dt>مبلغ به تومان</dt><dd><strong><?php echo esc_html( $money( $rials / 10 ) ); ?> تومان</strong><button type="button" data-copy="<?php echo esc_attr( intdiv( $rials, 10 ) ); ?>" data-copied="مبلغ به تومان کپی شد">کپی به تومان</button></dd></div>
			<div><dt>معادل ریالی، برای برنامه‌ی بانک</dt><dd><strong><?php echo esc_html( $money( $rials ) ); ?> ریال</strong><button type="button" data-copy="<?php echo esc_attr( $rials ); ?>" data-copied="مبلغ به ریال کپی شد">کپی به ریال</button></dd></div>
		</dl>
		<p class="cn-alert"><strong>فقط یک بار واریز کنید.</strong> اگر قبلاً واریز کرده‌اید، دوباره پول نفرستید و فقط رسید را بفرستید.</p>
		<details class="pay-guide"><summary>راهنمای پرداخت</summary><ol><li>شماره کارت و مبلغ را کپی کنید و در برنامه یا خودپرداز بانک خودتان، کارت‌به‌کارت کنید.</li><li>پیش از تأیید، نام صاحب کارت را با نام بالا مقایسه کنید.</li><li>از رسید عکس یا اسکرین‌شات بگیرید و همین پایین بفرستید. رمز، CVV2 و شماره‌ی کامل کارت خودتان نباید در عکس باشد.</li><li>واریز را بررسی می‌کنیم و نتیجه با پیامک خبر داده می‌شود.</li></ol></details>
		<h3>فرستادن رسید</h3>
		<?php
	}
	?>
	<form class="pay-upload" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-receipt data-max="<?php echo (int) CNCR_MAX_MB * MB_IN_BYTES; ?>">
		<input type="hidden" name="action" value="cncr_upload">
		<input type="hidden" name="order_id" value="<?php echo esc_attr( $order->get_id() ); ?>">
		<input type="hidden" name="back" value="<?php echo esc_url( remove_query_arg( array( 'cncr', 'cn' ) ) ); ?>">
		<?php wp_nonce_field( 'cncr_upload_' . $order->get_id(), 'cncr_nonce' ); ?>
		<div class="pay-pick" data-pick>
			<label class="pay-choice" data-camera hidden><input type="file" accept="image/*" capture="environment" aria-label="گرفتن عکس رسید با دوربین"><span>گرفتن عکس با دوربین</span></label>
			<label class="pay-choice"><input type="file" name="cncr_file" accept="image/jpeg,image/png,image/webp,image/heic,application/pdf" aria-label="عکس رسید" required><span>انتخاب از گالری یا فایل‌ها</span></label>
			<p>عکس یا PDF، تا <?php echo esc_html( $fa( CNCR_MAX_MB ) ); ?> مگابایت</p>
		</div>
		<div class="pay-preview" data-preview hidden><img alt="پیش‌نمایش رسید" hidden><p><strong data-file-name dir="auto"></strong><span data-file-size></span></p><button type="button" data-file-drop>حذف</button><button type="button" data-file-swap>عوض کردن</button></div>
		<div class="pay-progress" data-progress hidden><progress max="100" value="0" aria-label="پیشرفت بارگذاری"></progress><span data-percent aria-live="polite"></span></div>
		<p class="cn-alert is-bad" data-file-error role="alert" hidden></p>
		<button class="button button-dark" type="submit">ارسال رسید</button>
	</form></section>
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
	if ( ! in_array( cncr_stage( $order ), array( 'pay', 'late' ), true ) ) {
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
	$stage = $order ? cncr_stage( $order ) : '';
	if ( ! in_array( $stage, array( 'pay', 'late' ), true ) ) {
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

	if ( 'late' === $stage ) {
		do_action( 'cncr_receipt_late', $order );
		// اگر کالا هنوز آزاد است، دوباره برای همین خریدار کنار گذاشته می‌شود؛ وگرنه هسته‌ی فروشگاه وضعیت را برمی‌گرداند.
		$order->update_status( 'cn-review', 'رسید بعد از پایان مهلت رسید.' );
		if ( ! $order->has_status( 'cn-review' ) ) {
			$order->add_order_note( 'رسید بعد از پایان مهلت رسید و کالا دیگر موجود نیست. اگر پول رسیده، آن را به خریدار برگردانید و همین‌جا یادداشت کنید.' );
		}
	}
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
