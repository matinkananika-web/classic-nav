<?php
/**
 * مدت نگه‌داری رسیدها و انتقال رسیدهای نسخه‌ی قبل. ووکامرس › رسیدهای بانکی، فقط برای مدیر کل.
 *
 * پیش‌فرض خاموش است: تا مدیر عددی ننویسد هیچ رسیدی پاک نمی‌شود. رسیدهای نسخه‌ی قبل تیک جدا دارند.
 */

defined( 'ABSPATH' ) || exit;

function cncr_storage_settings(): array {
	return wp_parse_args( get_option( 'cncr_storage', array() ), array( 'days' => 0, 'old' => 'no' ) );
}

/** @return string[] مسیر همه‌ی رسیدهای یک سفارش که هنوز فایلشان هست؛ پذیرفته‌نشده‌ها هم. */
function cncr_order_files( WC_Order $order ): array {
	$names   = array_column( cncr_rejected( $order ), 'name' );
	$names[] = (string) $order->get_meta( CNCR_META );
	return array_values( array_filter( array_map( 'cncr_path', array_unique( $names ) ) ) );
}

/** سفارش‌های تمام‌شده‌ای که مهلت نگه‌داری رسیدشان گذشته است. */
function cncr_expired_orders( int $days, bool $with_old, int $limit = 50 ): array {
	if ( $days < 1 ) {
		return array();
	}
	$limit_time = time() - $days * DAY_IN_SECONDS;
	$found      = array();
	$page       = 1;
	do {
		$orders = wc_get_orders( array(
			'status'     => apply_filters( 'cncr_closed_statuses', array( 'completed', 'cancelled', 'refunded', 'failed' ) ),
			'date_created' => '<' . $limit_time,
			'meta_query' => array( 'relation' => 'OR', array( 'key' => CNCR_META, 'compare' => 'EXISTS' ), array( 'key' => CNCR_REJECTED, 'compare' => 'EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'    => 'ID',
			'order'      => 'ASC',
			'limit'      => 100,
			'paged'      => $page++,
		) );
		foreach ( $orders as $order ) {
			$time = (int) $order->get_meta( CNCR_TIME );
			if ( ! $time && ! $with_old ) {
				continue;
			}
			// از آخرین اتفاق حساب می‌شود: رسیدن رسید، ثبت یا تکمیل سفارش.
			$last = max( $time, $order->get_date_created()->getTimestamp(), $order->get_date_completed() ? $order->get_date_completed()->getTimestamp() : 0 );
			if ( $last < $limit_time && cncr_order_files( $order ) ) {
				$found[] = $order;
			}
		}
	} while ( count( $orders ) === 100 && count( $found ) < $limit );
	return array_slice( $found, 0, $limit );
}

add_action( 'cncr_expire_receipts', function () {
	$s = cncr_storage_settings();
	foreach ( cncr_expired_orders( (int) $s['days'], 'yes' === $s['old'] ) as $order ) {
		array_map( 'unlink', cncr_order_files( $order ) );
		if ( ! cncr_order_files( $order ) ) {
			$order->delete_meta_data( CNCR_META );
			$order->update_meta_data( CNCR_GONE, time() );
			$order->save();
			do_action( 'classicnav_audit', 'receipt_deleted', array( 'note' => 'سفارش ' . $order->get_id() . '، طبق مدت نگه‌داری' ) );
		}
	}
} );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'cncr_expire_receipts' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'cncr_expire_receipts' );
	}
}, 20 );

/** رسیدهای باقی‌مانده در پوشه‌ی عمومی نسخه‌ی قبل. */
function cncr_old_files(): array {
	return array_values( array_filter( glob( cncr_old_dir() . '/*' ) ?: array(), fn( $f ) => is_file( $f ) && 'index.php' !== basename( $f ) ) );
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'woocommerce', 'رسیدهای بانکی', 'رسیدهای بانکی', 'manage_options', 'cncr-storage', 'cncr_storage_page' );
}, 61 );

add_action( 'admin_post_cncr_storage', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.', 403 );
	}
	check_admin_referer( 'cncr_storage' );
	update_option( 'cncr_storage', array(
		'days' => min( 3650, absint( $_POST['days'] ?? 0 ) ),
		'old'  => empty( $_POST['old'] ) ? 'no' : 'yes',
	), false );
	wp_safe_redirect( admin_url( 'admin.php?page=cncr-storage&saved=1' ) );
	exit;
} );

/** هر رسید اول کپی و با اثر انگشت فایل مقایسه می‌شود؛ فقط بعد از یکی بودن، نسخه‌ی پوشه‌ی عمومی برداشته می‌شود. */
add_action( 'admin_post_cncr_move', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.', 403 );
	}
	check_admin_referer( 'cncr_move' );
	$dir   = cncr_dir();
	$moved = 0;
	foreach ( $dir ? cncr_old_files() : array() as $from ) {
		$to = $dir . '/' . basename( $from );
		if ( ! file_exists( $to ) && ! copy( $from, $to ) ) {
			continue;
		}
		if ( hash_file( 'sha256', $from ) === hash_file( 'sha256', $to ) ) {
			chmod( $to, 0600 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$moved += unlink( $from ) ? 1 : 0; // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
	}
	do_action( 'classicnav_audit', 'receipt_moved', array( 'note' => "$moved فایل" ) );
	wp_safe_redirect( admin_url( 'admin.php?page=cncr-storage&moved=' . $moved ) );
	exit;
} );

function cncr_storage_page(): void {
	$s    = cncr_storage_settings();
	$dir  = cncr_dir();
	$old  = cncr_old_files();
	$due  = count( cncr_expired_orders( (int) $s['days'], 'yes' === $s['old'], 500 ) );
	$post = admin_url( 'admin-post.php' );
	?>
	<div class="wrap" dir="rtl">
		<h1>رسیدهای بانکی</h1>
		<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success"><p>ذخیره شد.</p></div>
		<?php elseif ( isset( $_GET['moved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success"><p><?php echo absint( $_GET['moved'] ); // phpcs:ignore WordPress.Security.NonceVerification ?> رسید منتقل شد.</p></div>
		<?php endif; ?>
		<h2>جای نگه‌داری</h2>
		<p><?php echo $dir ? 'بیرون از بخش عمومی سایت: <code dir="ltr">' . esc_html( $dir ) . '</code>' : '<strong>پوشه‌ی خصوصی پیدا نشد و رسید پذیرفته نمی‌شود.</strong>'; ?></p>
		<p>از این پوشه هم همراه پایگاه داده پشتیبان بگیرید؛ در پشتیبان معمولی پوشه‌ی سایت نیست.</p>

		<?php if ( $old ) : ?>
			<h2>رسیدهای نسخه‌ی قبل</h2>
			<p><?php echo count( $old ); ?> رسید هنوز در پوشه‌ی عمومی uploads است. انتقال، رسیدی را از بین نمی‌برد؛ فقط جایش امن می‌شود.</p>
			<form method="post" action="<?php echo esc_url( $post ); ?>"><input type="hidden" name="action" value="cncr_move"><?php wp_nonce_field( 'cncr_move' ); ?><?php submit_button( 'انتقال به پوشه‌ی خصوصی', 'primary', 'submit', false, $dir ? array() : array( 'disabled' => 'disabled' ) ); ?></form>
		<?php endif; ?>

		<h2>مدت نگه‌داری</h2>
		<form method="post" action="<?php echo esc_url( $post ); ?>">
			<input type="hidden" name="action" value="cncr_storage"><?php wp_nonce_field( 'cncr_storage' ); ?>
			<p><label>رسید سفارش‌های تمام‌شده بعد از <input type="number" name="days" min="0" max="3650" class="small-text" value="<?php echo esc_attr( (string) $s['days'] ); ?>"> روز خودکار پاک شود.</label> صفر یعنی هیچ‌وقت.</p>
			<p><label><input type="checkbox" name="old" value="1" <?php checked( 'yes', $s['old'] ); ?>> رسیدهای نسخه‌ی قبل (پیش از این به‌روزرسانی) هم پاک شوند</label></p>
			<p class="description">سفارش «تمام‌شده» یعنی تکمیل، لغو، بازپرداخت یا ناموفق. رسید سفارش باز هیچ‌وقت پاک نمی‌شود. خود سفارش و مبلغش می‌ماند و فقط تصویر رسید پاک می‌شود. پاک شدن برگشت ندارد.</p>
			<?php if ( $s['days'] ) : ?>
				<p>با تنظیم فعلی، <?php echo (int) $due; ?> رسید در نوبت پاک شدن بعدی است.</p>
			<?php endif; ?>
			<?php submit_button( 'ذخیره' ); ?>
		</form>
	</div>
	<?php
}
