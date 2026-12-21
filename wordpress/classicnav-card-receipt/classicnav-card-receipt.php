<?php
/**
 * Plugin Name: کارت به کارت با رسید (کلاسیک ناو)
 * Description: روش پرداخت «کارت به کارت» برای ووکامرس. خریدار بعد از ثبت سفارش شماره‌ی کارت را می‌بیند و عکس رسید را در صفحه‌ی سفارش بارگذاری می‌کند؛ مدیر رسید را در صفحه‌ی سفارش می‌بیند.
 * Version: 1.0.0
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * Author: Classic Nav
 * License: GPLv2 or later
 * Text Domain: classicnav-card-receipt
 */

defined( 'ABSPATH' ) || exit;

const CNCR_META   = '_cncr_receipt';
const CNCR_FOLDER = 'cn-receipts';
const CNCR_MAX_MB = 5;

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

/** پوشه‌ی رسیدها از دسترس مستقیم بسته است؛ فقط مدیر از راه افزونه می‌بیند. */
function cncr_dir() {
	$up  = wp_upload_dir();
	$dir = trailingslashit( $up['basedir'] ) . CNCR_FOLDER;
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	if ( ! file_exists( $dir . '/.htaccess' ) ) {
		file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore
	}
	if ( ! file_exists( $dir . '/index.php' ) ) {
		file_put_contents( $dir . '/index.php', "<?php // Silence.\n" ); // phpcs:ignore
	}
	return $dir;
}

/** آیا این سفارش هنوز منتظر رسید است؟ */
function cncr_needs_receipt( WC_Order $order ) {
	return 'cncr' === $order->get_payment_method() && $order->has_status( array( 'on-hold', 'pending' ) );
}

/** کادر شماره‌ی کارت و فرم بارگذاری رسید، در صفحه‌ی «سفارش دریافت شد» و «مشاهده‌ی سفارش». */
function cncr_box( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order || 'cncr' !== $order->get_payment_method() ) {
		return;
	}
	$gw     = WC()->payment_gateways()->payment_gateways()['cncr'] ?? null;
	$has    = (bool) $order->get_meta( CNCR_META );
	$status = isset( $_GET['cncr'] ) ? sanitize_key( $_GET['cncr'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$msgs   = array(
		'ok'    => array( 'رسید رسید. بعد از بررسی، سفارش را می‌فرستیم.', false ),
		'type'  => array( 'فقط عکس (JPG، PNG، WebP، HEIC) یا PDF بفرستید.', true ),
		'size'  => array( 'حجم فایل باید کمتر از ' . CNCR_MAX_MB . ' مگابایت باشد.', true ),
		'empty' => array( 'فایلی انتخاب نشده بود.', true ),
		'fail'  => array( 'بارگذاری انجام نشد. دوباره امتحان کنید.', true ),
		'auth'  => array( 'این صفحه منقضی شده است. از ایمیل سفارش دوباره وارد شوید.', true ),
	);
	echo '<section class="cncr-box" id="receipt" style="margin:32px 0;padding:24px;border-radius:14px;background:#f6f5f4">';
	echo '<h2 style="margin:0 0 12px;font-size:22px">پرداخت کارت به کارت</h2>';
	if ( isset( $msgs[ $status ] ) ) {
		printf( '<p role="%s" style="padding:12px 16px;border-radius:10px;background:%s">%s</p>', $msgs[ $status ][1] ? 'alert' : 'status', $msgs[ $status ][1] ? '#f8ecec' : '#eef4ee', esc_html( $msgs[ $status ][0] ) );
	}
	if ( $has ) {
		echo '<p>رسید این سفارش رسیده است و در حال بررسی است.</p></section>';
		return;
	}
	if ( ! cncr_needs_receipt( $order ) ) {
		echo '</section>';
		return;
	}
	if ( $gw ) {
		printf(
			'<p>مبلغ <strong>%s</strong> را به این کارت بزنید:</p><p dir="ltr" style="font-size:24px;font-weight:800;letter-spacing:2px;text-align:center;margin:8px 0">%s</p><p style="text-align:center;margin:0 0 16px">به نام %s%s</p>',
			wp_kses_post( $order->get_formatted_order_total() ),
			esc_html( $gw->get_option( 'card_number' ) ),
			esc_html( $gw->get_option( 'card_holder' ) ),
			$gw->get_option( 'bank' ) ? '، ' . esc_html( $gw->get_option( 'bank' ) ) : ''
		);
	}
	?>
	<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:grid;gap:12px">
		<input type="hidden" name="action" value="cncr_upload">
		<input type="hidden" name="order_id" value="<?php echo esc_attr( $order->get_id() ); ?>">
		<input type="hidden" name="order_key" value="<?php echo esc_attr( $order->get_order_key() ); ?>">
		<input type="hidden" name="back" value="<?php echo esc_url( remove_query_arg( 'cncr' ) ); ?>">
		<?php wp_nonce_field( 'cncr_upload_' . $order->get_id(), 'cncr_nonce' ); ?>
		<label style="display:grid;gap:6px">عکس رسید (حداکثر <?php echo esc_html( CNCR_MAX_MB ); ?> مگابایت)
			<input type="file" name="cncr_file" accept="image/jpeg,image/png,image/webp,image/heic,application/pdf" required>
		</label>
		<label style="display:grid;gap:6px">چهار رقم آخر کارتی که از آن پرداخت کردید (اختیاری)
			<input type="text" name="cncr_last4" inputmode="numeric" maxlength="4" pattern="[0-9۰-۹]{4}" dir="ltr">
		</label>
		<button type="submit" class="button">فرستادن رسید</button>
	</form>
	<?php
	echo '</section>';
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
	$key   = sanitize_text_field( wp_unslash( $_POST['order_key'] ?? '' ) );
	$nonce = sanitize_text_field( wp_unslash( $_POST['cncr_nonce'] ?? '' ) );
	if ( ! $order || ! hash_equals( $order->get_order_key(), $key ) || ! wp_verify_nonce( $nonce, 'cncr_upload_' . $order_id ) ) {
		$go( 'auth' );
	}
	if ( ! cncr_needs_receipt( $order ) || $order->get_meta( CNCR_META ) ) {
		$go( 'ok' );
	}
	if ( empty( $_FILES['cncr_file']['tmp_name'] ) || UPLOAD_ERR_OK !== ( $_FILES['cncr_file']['error'] ?? 1 ) ) {
		$go( 'empty' );
	}
	if ( (int) $_FILES['cncr_file']['size'] > CNCR_MAX_MB * MB_IN_BYTES ) {
		$go( 'size' );
	}

	$allowed = array(
		'jpg|jpeg' => 'image/jpeg',
		'png'      => 'image/png',
		'webp'     => 'image/webp',
		'heic'     => 'image/heic',
		'pdf'      => 'application/pdf',
	);
	$check = wp_check_filetype_and_ext( $_FILES['cncr_file']['tmp_name'], sanitize_file_name( $_FILES['cncr_file']['name'] ), $allowed );
	if ( empty( $check['ext'] ) || empty( $check['type'] ) ) {
		$go( 'type' );
	}

	$dir  = cncr_dir();
	$name = 'order-' . $order_id . '-' . wp_generate_password( 12, false ) . '.' . $check['ext'];
	if ( ! move_uploaded_file( $_FILES['cncr_file']['tmp_name'], $dir . '/' . $name ) ) { // phpcs:ignore
		$go( 'fail' );
	}

	$last4 = preg_replace( '/\D/', '', strtr( sanitize_text_field( wp_unslash( $_POST['cncr_last4'] ?? '' ) ), array_combine( array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ), range( 0, 9 ) ) ) );
	$order->update_meta_data( CNCR_META, $name );
	if ( 4 === strlen( $last4 ) ) {
		$order->update_meta_data( '_cncr_last4', $last4 );
	}
	$order->add_order_note( 'خریدار رسید کارت به کارت را بارگذاری کرد' . ( 4 === strlen( $last4 ) ? '؛ چهار رقم آخر کارت: ' . $last4 : '' ) . '. رسید را در کادر «رسید کارت به کارت» ببینید و اگر پول رسیده، وضعیت را «در حال انجام» کنید.' );
	$order->save();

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

/** دیدن رسید فقط برای مدیر فروشگاه. */
add_action( 'admin_post_cncr_view', function () {
	$order_id = absint( $_GET['order_id'] ?? 0 );
	check_admin_referer( 'cncr_view_' . $order_id );
	if ( ! current_user_can( 'edit_shop_orders' ) ) {
		wp_die( 'اجازه‌ی دیدن این رسید را ندارید.', 403 );
	}
	$order = wc_get_order( $order_id );
	$name  = $order ? basename( (string) $order->get_meta( CNCR_META ) ) : '';
	$path  = cncr_dir() . '/' . $name;
	if ( ! $name || ! is_file( $path ) ) {
		wp_die( 'رسیدی پیدا نشد.', 404 );
	}
	$type = wp_check_filetype( $path );
	nocache_headers();
	header( 'Content-Type: ' . ( $type['type'] ? $type['type'] : 'application/octet-stream' ) );
	header( 'Content-Disposition: inline; filename="' . $name . '"' );
	header( 'X-Content-Type-Options: nosniff' );
	readfile( $path ); // phpcs:ignore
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
			if ( ! $order->get_meta( CNCR_META ) ) {
				echo '<p>هنوز رسیدی بارگذاری نشده است.</p>';
				return;
			}
			$url = wp_nonce_url( admin_url( 'admin-post.php?action=cncr_view&order_id=' . $order->get_id() ), 'cncr_view_' . $order->get_id() );
			printf( '<p><a class="button" href="%s" target="_blank" rel="noopener">دیدن رسید</a></p>', esc_url( $url ) );
			if ( $last4 = $order->get_meta( '_cncr_last4' ) ) {
				printf( '<p>چهار رقم آخر کارت خریدار: <strong dir="ltr">%s</strong></p>', esc_html( $last4 ) );
			}
		}, $screen, 'side', 'high' );
	}
} );

/** سفارش‌های کارت به کارتی که بعد از چند روز رسید ندارند، لغو و کالا به ویترین برمی‌گردد. */
add_action( 'cncr_cancel_unpaid', function () {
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
		if ( ! $order->get_meta( CNCR_META ) ) {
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
} );

/** در ایمیل «در انتظار» خریدار، شماره‌ی کارت و پیوند بارگذاری رسید هم بیاید. */
add_action( 'woocommerce_email_before_order_table', function ( $order, $sent_to_admin, $plain_text ) {
	if ( $sent_to_admin || ! $order instanceof WC_Order || ! cncr_needs_receipt( $order ) || $order->get_meta( CNCR_META ) ) {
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
