<?php
/**
 * مدت نگه‌داری رسیدها و انتقال رسیدهای نسخه‌ی قبل. ووکامرس › رسیدهای بانکی، فقط برای مدیر کل.
 *
 * هیچ رسیدی بدون تأیید مدیر پاک نمی‌شود: پیش‌فرض خاموش است، و وقتی مدت نوشته شود هم رسیدهای مهلت‌گذشته فقط فهرست می‌شوند
 * تا مدیر دکمه‌ی پاک کردن را بزند. پاک شدن بدون پرسیدن و رسیدهای نسخه‌ی قبل، هر کدام تیک جدا دارند.
 */

defined( 'ABSPATH' ) || exit;

function cncr_storage_settings(): array {
	return wp_parse_args( get_option( 'cncr_storage', array() ), array( 'days' => 0, 'old' => 'no', 'auto' => 'no' ) );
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

/** پاک کردن رسیدهای همین سفارش‌ها. @param int[] $ids */
function cncr_delete_receipts( array $ids, string $how ): int {
	$n = 0;
	foreach ( $ids as $id ) {
		$order = wc_get_order( $id );
		if ( ! $order instanceof WC_Order ) {
			continue;
		}
		array_map( 'unlink', cncr_order_files( $order ) );
		if ( ! cncr_order_files( $order ) ) {
			$order->delete_meta_data( CNCR_META );
			$order->update_meta_data( CNCR_GONE, time() );
			$order->save();
			do_action( 'classicnav_audit', 'receipt_deleted', array( 'note' => 'سفارش ' . $order->get_id() . '، ' . $how ) );
			$n++;
		}
	}
	return $n;
}

add_action( 'cncr_expire_receipts', function () {
	$s   = cncr_storage_settings();
	$due = array_map( fn( $o ) => $o->get_id(), cncr_expired_orders( (int) $s['days'], 'yes' === $s['old'] ) );
	if ( 'yes' === $s['auto'] ) {
		cncr_delete_receipts( $due, 'طبق مدت نگه‌داری؛ مدیر پاک شدن خودکار را روشن کرده است' );
	} elseif ( $due && count( $due ) !== (int) get_option( 'cncr_due_told', 0 ) ) {
		update_option( 'cncr_due_told', count( $due ), false );
		wp_mail( get_option( 'admin_email' ), 'رسیدهایی که مدت نگه‌داری‌شان گذشته است', count( $due ) . " سفارش رسیدی دارد که مدت نگه‌داری‌اش گذشته است. چیزی پاک نشد. اگر می‌خواهید پاک شوند:\n" . admin_url( 'admin.php?page=cncr-storage' ) );
	}
} );
/** فقط سفارش‌هایی پاک می‌شوند که در فهرست جلوی چشم مدیر بوده‌اند و هنوز هم مهلتشان گذشته است. */
add_action( 'admin_post_cncr_expire_now', function () {
	cncr_admin_only( 'cncr_expire_now' );
	$s    = cncr_storage_settings();
	$due  = array_map( fn( $o ) => $o->get_id(), cncr_expired_orders( (int) $s['days'], 'yes' === $s['old'] ) );
	$seen = array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['ids'] ?? '' ) ) ) );
	cncr_back( empty( $_POST['sure'] ) ? new WP_Error( 'x', 'چیزی پاک نشد. اول تیک «مطمئنم» را بزنید.' ) : cncr_delete_receipts( array_intersect( $due, $seen ), 'با تأیید مدیر' ), 'رسید %d سفارش پاک شد.' );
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
		'auto' => empty( $_POST['auto'] ) ? 'no' : 'yes',
	), false );
	wp_safe_redirect( admin_url( 'admin.php?page=cncr-storage&saved=1' ) );
	exit;
} );

function cncr_storage_page(): void {
	$s    = cncr_storage_settings();
	$dir  = cncr_dir();
	$due  = array_map( fn( $o ) => $o->get_id(), cncr_expired_orders( (int) $s['days'], 'yes' === $s['old'] ) );
	$say  = get_transient( 'cncr_say_' . get_current_user_id() );
	delete_transient( 'cncr_say_' . get_current_user_id() );
	$post = admin_url( 'admin-post.php' );
	?>
	<div class="wrap" dir="rtl">
		<h1>رسیدهای بانکی</h1>
		<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success"><p>ذخیره شد.</p></div>
		<?php elseif ( is_array( $say ) ) : ?>
			<div class="notice notice-<?php echo esc_attr( $say[0] ); ?>"><p><?php echo esc_html( $say[1] ); ?></p></div>
		<?php endif; ?>
		<h2>جای نگه‌داری</h2>
		<p><?php echo $dir ? 'بیرون از بخش عمومی سایت: <code dir="ltr">' . esc_html( $dir ) . '</code>' : '<strong>پوشه‌ی خصوصی پیدا نشد و رسید پذیرفته نمی‌شود.</strong>'; ?></p>
		<?php cncr_backup_section(); ?>

		<h2>مدت نگه‌داری</h2>
		<form method="post" action="<?php echo esc_url( $post ); ?>">
			<input type="hidden" name="action" value="cncr_storage"><?php wp_nonce_field( 'cncr_storage' ); ?>
			<p><label>رسید سفارش‌های تمام‌شده بعد از <input type="number" name="days" min="0" max="3650" class="small-text" value="<?php echo esc_attr( (string) $s['days'] ); ?>"> روز در فهرست پاک کردن بیاید.</label> صفر یعنی هیچ‌وقت.</p>
			<p><label><input type="checkbox" name="old" value="1" <?php checked( 'yes', $s['old'] ); ?>> رسیدهای نسخه‌ی قبل (پیش از این به‌روزرسانی) هم در فهرست بیایند</label></p>
			<p><label><input type="checkbox" name="auto" value="1" <?php checked( 'yes', $s['auto'] ); ?>> بدون پرسیدن از من، هر روز خودکار پاک شوند</label></p>
			<p class="description">سفارش «تمام‌شده» یعنی تکمیل، لغو، بازپرداخت یا ناموفق. رسید سفارش باز هیچ‌وقت پاک نمی‌شود. خود سفارش و مبلغش می‌ماند و فقط تصویر رسید پاک می‌شود. پاک شدن برگشت ندارد.</p>
			<?php submit_button( 'ذخیره' ); ?>
		</form>
		<?php if ( $due ) : ?>
			<p>مدت نگه‌داری رسید این سفارش‌ها گذشته است: <?php echo esc_html( implode( '، ', $due ) ); ?></p>
			<form method="post" action="<?php echo esc_url( $post ); ?>">
				<input type="hidden" name="action" value="cncr_expire_now"><input type="hidden" name="ids" value="<?php echo esc_attr( implode( ',', $due ) ); ?>"><?php wp_nonce_field( 'cncr_expire_now' ); ?>
				<p><label><input type="checkbox" name="sure" value="1"> مطمئنم؛ این رسیدها برای همیشه پاک شوند</label></p>
				<p><button class="button">پاک کردن این رسیدها</button></p>
			</form>
		<?php endif; ?>
	</div>
	<?php
}
