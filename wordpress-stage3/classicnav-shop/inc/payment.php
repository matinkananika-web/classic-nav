<?php
/**
 * قفل پرداخت: سفارش فقط وقتی «پرداخت‌شده» می‌شود که پرداختش واقعاً تأیید شده باشد.
 *
 * تأیید یا از کارمند مجاز (مدیر کل یا مسئول مالی) با نوشتن دلیل می‌آید، یا از پاسخ درگاه آنلاین. نتیجه با امضا روی سفارش می‌ماند.
 * عوض کردن وضعیت سفارش، از هر راهی (صفحه‌ی سفارش، کار گروهی، دکمه‌ی سریع، REST یا کد)، جای این تأیید را نمی‌گیرد.
 */

defined( 'ABSPATH' ) || exit;

const CNS_PAID      = '_cns_paid'; // [how, by, time, reason, sign]
const CNS_OPEN_PAY  = array( 'pending', 'on-hold', 'failed', CNS_O_STOCK, CNS_O_PAY, CNS_O_REVIEW ); // هنوز پرداخت نشده
const CNS_REASON    = 150;

/** چه کسی کار مالی می‌کند: مدیر کل و مسئول مالی. */
function cns_can_money(): bool {
	return current_user_can( 'cn_confirm_payments' ) || current_user_can( 'manage_options' );
}

/** کارمندی که سفارش را می‌بیند ولی کار مالی با او نیست. */
function cns_staff_no_money(): bool {
	return current_user_can( 'edit_shop_orders' ) && ! cns_can_money();
}

function cns_paid_sign( int $order_id, array $p ): string {
	$key = get_option( 'cns_key' );
	if ( ! $key ) {
		add_option( 'cns_key', bin2hex( random_bytes( 32 ) ), '', false );
		$key = get_option( 'cns_key' );
	}
	return hash_hmac( 'sha256', implode( '|', array( $order_id, $p['how'], $p['by'], $p['time'], $p['reason'] ) ), $key );
}

/** تأییدهای همین درخواست؛ شیء سفارشی که پیش‌تر باز شده، اطلاعات تازه را نمی‌بیند. */
function cns_paid_memo( int $order_id, $set = null ) {
	static $memo = array();
	if ( null !== $set ) {
		$memo[ $order_id ] = $set;
	}
	return $memo[ $order_id ] ?? null;
}

/** تأیید پرداخت سفارش، یا null. امضا نمی‌گذارد کسی با نوشتن مستقیم اطلاعات سفارش تأیید ساختگی بسازد. */
function cns_paid_info( WC_Order $order ): ?array {
	$p = cns_paid_memo( $order->get_id() ) ?? $order->get_meta( CNS_PAID );
	if ( ! is_array( $p ) || ! isset( $p['how'], $p['by'], $p['time'], $p['reason'], $p['sign'] ) ) {
		return null;
	}
	return hash_equals( cns_paid_sign( $order->get_id(), $p ), (string) $p['sign'] ) ? $p : null;
}

function cns_paid_write( WC_Order $order, string $how, string $reason ): void {
	$p         = array( 'how' => $how, 'by' => get_current_user_id(), 'time' => time(), 'reason' => $reason );
	$p['sign'] = cns_paid_sign( $order->get_id(), $p );
	cns_paid_memo( $order->get_id(), $p );
	$order->update_meta_data( CNS_PAID, $p );
	$order->save_meta_data();
}

function cns_paid_erase( WC_Order $order ): void {
	cns_paid_memo( $order->get_id(), array() );
	$order->delete_meta_data( CNS_PAID );
	$order->save_meta_data();
}

function cns_reason( $text ): string {
	return trim( mb_substr( sanitize_text_field( is_string( $text ) ? $text : '' ), 0, CNS_REASON ) );
}

/** ثبت کار مالی: نام کاربر، تاریخ و ساعت را «گزارش امنیت» و یادداشت سفارش خودشان می‌نویسند. */
function cns_money_log( string $event, WC_Order $order, string $reason, $amount = null ): void {
	$amount = number_format( (float) ( $amount ?? $order->get_total() ), 0, '.', '٬' );
	do_action( 'classicnav_audit', $event, array( 'note' => "سفارش {$order->get_id()} | مبلغ {$amount} | دلیل: " . ( '' === $reason ? 'نوشته نشده' : $reason ) ) );
}

/** پیام خطا بالای صفحه‌ی سفارش. */
function cns_admin_error( string $text ): void {
	if ( is_admin() && class_exists( 'WC_Admin_Meta_Boxes' ) ) {
		WC_Admin_Meta_Boxes::add_error( $text );
	}
}

/** سفارش را با قفل و از نو می‌خواند تا دو کار هم‌زمان (مثلاً لغو خودکار و تأیید مدیر) روی هم نیفتند. قفل با پایان درخواست باز می‌شود. */
function cns_lock_order( int $order_id ): ?WC_Order {
	global $wpdb;
	if ( ! (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', "cns_o_{$wpdb->prefix}$order_id" ) ) ) { // phpcs:ignore WordPress.DB
		return null;
	}
	clean_post_cache( $order_id );
	WC_Cache_Helper::invalidate_cache_group( 'orders' );
	$order = wc_get_order( $order_id );
	return $order instanceof WC_Order ? $order : null;
}
function cns_unlock_order( int $order_id ): void {
	global $wpdb;
	$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', "cns_o_{$wpdb->prefix}$order_id" ) ); // phpcs:ignore WordPress.DB
}

/* ---- دو کار مالی: تأیید پرداخت و پس گرفتن آن ---- */

/** @return true|WP_Error */
function cns_confirm_payment( WC_Order $order, string $reason, string $how = 'manual' ) {
	$reason = cns_reason( $reason );
	if ( ! cns_can_money() ) {
		cns_money_log( 'payment_denied', $order, 'بدون دسترسی مالی' );
		return new WP_Error( 'cns_money', 'تأیید پرداخت فقط با مدیر کل یا مسئول مالی است.' );
	}
	if ( mb_strlen( $reason ) < 3 ) {
		return new WP_Error( 'cns_reason', 'پرداخت تأیید نشد. بنویسید واریز را از کجا فهمیدید.' );
	}
	$order = cns_lock_order( $order->get_id() );
	if ( ! $order || ! $order->has_status( array_merge( CNS_OPEN_PAY, array( 'cancelled' ) ) ) ) {
		return new WP_Error( 'cns_status', 'وضعیت این سفارش عوض شده است. صفحه را تازه کنید.' );
	}
	cns_paid_write( $order, $how, $reason );
	$order->set_date_paid( time() );
	$order->set_status( 'processing', 'پرداخت تأیید شد. دلیل: ' . $reason . '.', true );
	$order->save();
	if ( ! $order->has_status( 'processing' ) ) { // مثلاً سفارش لغوشده‌ای که کالایش فروخته شده است.
		cns_paid_erase( $order );
		return new WP_Error( 'cns_status', 'پرداخت ثبت نشد. دلیلش در یادداشت‌های سفارش است.' );
	}
	cns_money_log( 'receipt' === $how ? 'receipt_approved' : 'payment_confirmed', $order, $reason );
	return true;
}

/** تأیید اشتباهی را پس می‌گیرد؛ سفارش به «در انتظار بررسی رسید» یا «در انتظار پرداخت» برمی‌گردد. @return true|WP_Error */
function cns_revoke_payment( WC_Order $order, string $reason ) {
	$reason = cns_reason( $reason );
	if ( ! cns_can_money() ) {
		return new WP_Error( 'cns_money', 'این کار فقط با مدیر کل یا مسئول مالی است.' );
	}
	if ( mb_strlen( $reason ) < 3 ) {
		return new WP_Error( 'cns_reason', 'تأیید پرداخت پس گرفته نشد. دلیل را بنویسید.' );
	}
	$order = cns_lock_order( $order->get_id() );
	if ( ! $order || ! $order->has_status( wc_get_is_paid_statuses() ) ) {
		return new WP_Error( 'cns_status', 'وضعیت این سفارش عوض شده است. صفحه را تازه کنید.' );
	}
	cns_paid_erase( $order );
	cns_revoking( true );
	$order->set_date_paid( null );
	$order->set_status( $order->get_meta( '_cncr_receipt' ) ? CNS_O_REVIEW : CNS_O_PAY, 'تأیید پرداخت پس گرفته شد. دلیل: ' . $reason . '.', true );
	$order->save();
	cns_revoking( false );
	cns_money_log( 'payment_revoked', $order, $reason );
	return true;
}
function cns_revoking( ?bool $set = null ): bool {
	static $on = false;
	return $on = $set ?? $on;
}

/** درگاه آنلاین بعد از پاسخ موفق بانک این تابع ووکامرس را صدا می‌زند. روش‌های دستی چنین پاسخی ندارند. */
add_action( 'woocommerce_pre_payment_complete', function ( $order_id, $transaction = '' ) {
	$order = wc_get_order( $order_id );
	if ( ! $order instanceof WC_Order || cns_paid_info( $order ) || cns_staff_no_money() ) {
		return;
	}
	$method = $order->get_payment_method();
	if ( $order->get_total() > 0 && ( ! $method || in_array( $method, array( 'cncr', 'bacs', 'cheque', 'cod' ), true ) ) ) {
		return;
	}
	$reason = $order->get_total() > 0 ? 'درگاه ' . ( $order->get_payment_method_title() ? $order->get_payment_method_title() : $method ) . ( $transaction ? '، کد پیگیری ' . sanitize_text_field( $transaction ) : '' ) : 'سفارش بدون مبلغ';
	cns_paid_write( $order, 'gateway', $reason );
	cns_money_log( 'payment_gateway', $order, $reason );
}, 10, 2 );

/* ---- نگهبان همه‌ی راه‌های تغییر سفارش ---- */

add_action( 'woocommerce_before_order_object_save', function ( $order ) {
	if ( ! $order instanceof WC_Order ) {
		return;
	}
	$id      = $order->get_id();
	$old     = $order->get_data();
	$changes = $order->get_changes();
	if ( $id && array_key_exists( 'transaction_id', $changes ) && cns_staff_no_money() ) {
		$order->set_transaction_id( $old['transaction_id'] );
	}
	if ( ! $id || isset( $changes['status'] ) ) {
		$from  = $id ? $old['status'] : '';
		$to    = $order->get_status();
		$paid  = wc_get_is_paid_statuses();
		$error = '';
		if ( in_array( $to, $paid, true ) && ! in_array( $from, $paid, true ) && ! ( $id && cns_paid_info( $order ) ) ) {
			$error = 'وضعیت عوض نشد: پرداخت این سفارش تأیید نشده است. تأیید پرداخت فقط با «مسئول مالی» یا مدیر کل و از کادر «پرداخت» یا «رسید کارت به کارت» است.';
		} elseif ( in_array( $from, $paid, true ) && in_array( $to, CNS_OPEN_PAY, true ) && ! cns_revoking() && current_user_can( 'edit_shop_orders' ) ) {
			$error = 'وضعیت عوض نشد: پرداخت این سفارش تأیید شده است. برای پس گرفتن تأیید، مسئول مالی یا مدیر کل از کادر «پرداخت» استفاده کند.';
		} elseif ( 'refunded' === $to && 'refunded' !== $from && ( ! $id || (float) $order->get_remaining_refund_amount() > 0 ) ) {
			$error = 'وضعیت عوض نشد: بازپرداخت را با دکمه‌ی «بازپرداخت» همین سفارش و با نوشتن دلیل ثبت کنید. این کار با «مسئول مالی» یا مدیر کل است.';
		} elseif ( CNS_O_REVIEW === $from && in_array( $to, array( CNS_O_PAY, CNS_O_STOCK ), true ) && $order->get_meta( '_cncr_receipt' ) && cns_staff_no_money() ) {
			$error = 'وضعیت عوض نشد: رد رسید با «مسئول مالی» یا مدیر کل است.';
		}
		if ( $error ) {
			$order->set_status( in_array( $from, array( '', 'new', 'auto-draft', 'draft', 'checkout-draft' ), true ) ? 'pending' : $from );
			$order->set_date_paid( $old['date_paid'] );
			$order->set_date_completed( $old['date_completed'] );
			if ( $id ) {
				$order->add_order_note( $error, 0, is_user_logged_in() );
				cns_money_log( 'payment_denied', $order, 'خواسته شده بود: ' . wc_get_order_status_name( $to ) );
			}
			cns_admin_error( $error );
			return;
		}
	}
	// تاریخ پرداخت را هم کسی بدون تأیید نمی‌نویسد.
	if ( $id && ! empty( $changes['date_paid'] ) && ! $old['date_paid'] && ! in_array( $old['status'], wc_get_is_paid_statuses(), true ) && ! cns_paid_info( $order ) ) {
		$order->set_date_paid( null );
	}
}, 4 );

/** ذخیره‌ی قدیمی سفارش‌ها (جدول نوشته‌ها): عوض کردن مستقیم وضعیت نوشته هم همان قانون را دارد. */
add_filter( 'wp_insert_post_data', function ( $data, $post ) {
	if ( 'shop_order' !== $data['post_type'] || empty( $post['ID'] ) ) {
		return $data;
	}
	$paid = array_merge( wc_get_is_paid_statuses(), array( 'refunded' ) );
	$from = (string) get_post_status( $post['ID'] );
	$is   = fn( $status ) => in_array( preg_replace( '/^wc-/', '', $status ), $paid, true );
	if ( $is( $data['post_status'] ) && ! $is( $from ) ) {
		$order = wc_get_order( $post['ID'] );
		if ( $order instanceof WC_Order && ! cns_paid_info( $order ) && ! ( 'wc-refunded' === $data['post_status'] && (float) $order->get_remaining_refund_amount() <= 0 ) ) {
			$data['post_status'] = $from;
		}
	}
	return $data;
}, 10, 2 );

add_action( 'woocommerce_order_status_changed', function ( $id, $from, $to, WC_Order $order ) {
	$paid = wc_get_is_paid_statuses();
	if ( $from === $to ) {
		return;
	}
	if ( in_array( $from, $paid, true ) && in_array( $to, array( 'cancelled', CNS_O_RETURNED ), true ) && ! cns_paid_info( $order ) ) {
		cns_paid_write( $order, 'legacy', 'پرداخت پیش از این نسخه تأیید شده بود' );
	} elseif ( in_array( $to, array_merge( CNS_OPEN_PAY, array( 'refunded' ) ), true ) && $order->get_meta( CNS_PAID ) ) {
		cns_paid_erase( $order );
	}
}, 3, 4 );

/** REST: «پرداخت شد» و اطلاعات داخلی سفارش از بیرون نوشته نمی‌شود؛ در درخواست گروهی هم. */
function cns_rest_forbidden( $data ): bool {
	foreach ( is_array( $data ) ? $data : array() as $key => $value ) {
		if ( ( 'set_paid' === $key && wc_string_to_bool( $value ) )
			|| ( 'key' === $key && is_string( $value ) && preg_match( '/^_(cns|cncr|cnzb)_/i', trim( $value ) ) )
			|| cns_rest_forbidden( $value ) ) {
			return true;
		}
	}
	return false;
}
add_filter( 'rest_request_before_callbacks', function ( $response, $handler, $request ) {
	if ( ! is_wp_error( $response ) && 'GET' !== $request->get_method() && preg_match( '#^/wc[^/]*/.*\borders\b#i', $request->get_route() ) && cns_rest_forbidden( $request->get_params() ) ) {
		do_action( 'classicnav_audit', 'payment_denied', array( 'note' => 'REST: ' . $request->get_route() ) );
		return new WP_Error( 'cns_money', 'پرداخت از این راه تأیید نمی‌شود. از صفحه‌ی سفارش در پیشخوان استفاده کنید.', array( 'status' => 403 ) );
	}
	return $response;
}, 10, 3 );

/* ---- بازپرداخت ---- */

/** بازپرداختی که در همین درخواست رد شد. ووکامرس ردیف نیمه‌کاره‌اش را ساخته است و باید بتواند پاکش کند. */
function cns_refund_refused( ?int $set = null ): int {
	static $id = 0;
	return $id = $set ?? $id;
}
add_action( 'woocommerce_create_refund', function ( $refund, $args ) {
	$order = wc_get_order( $args['order_id'] ?? 0 );
	cns_refund_refused( $refund->get_id() );
	if ( ! cns_can_money() ) {
		if ( $order instanceof WC_Order ) {
			cns_money_log( 'refund_denied', $order, (string) ( $args['reason'] ?? '' ), $args['amount'] ?? 0 );
		}
		throw new Exception( 'بازپرداخت فقط با مدیر کل یا مسئول مالی است.' );
	}
	if ( mb_strlen( cns_reason( $args['reason'] ?? '' ) ) < 3 ) {
		throw new Exception( 'دلیل بازپرداخت را بنویسید.' );
	}
	cns_refund_refused( 0 );
}, 1, 2 );
add_action( 'woocommerce_order_refunded', function ( $order_id, $refund_id ) {
	$order  = wc_get_order( $order_id );
	$refund = wc_get_order( $refund_id );
	if ( $order && $refund ) {
		$reason = cns_reason( $refund->get_reason() );
		cns_money_log( 'order_refunded', $order, $reason, $refund->get_amount() );
		$order->add_order_note( 'بازپرداخت ثبت شد: ' . wp_strip_all_tags( wc_price( $refund->get_amount() ) ) . '. دلیل: ' . $reason, 0, true );
	}
}, 10, 2 );

/** پاک کردن ردیف بازپرداخت هم کار مالی است و دلیل می‌خواهد. */
function cns_refund_delete_error(): string {
	$reason = cns_reason( isset( $_REQUEST['cns_reason'] ) ? wp_unslash( $_REQUEST['cns_reason'] ) : '' ); // phpcs:ignore WordPress.Security
	return cns_can_money() ? ( mb_strlen( $reason ) < 3 ? 'برای پاک کردن بازپرداخت دلیل بنویسید.' : '' ) : 'پاک کردن بازپرداخت فقط با مدیر کل یا مسئول مالی است.';
}
add_action( 'wp_ajax_woocommerce_delete_refund', function () {
	$error = cns_refund_delete_error();
	if ( $error ) {
		wp_die( esc_html( $error ), '', array( 'response' => 403 ) );
	}
}, 1 );
add_filter( 'woocommerce_pre_delete_order_refund', function ( $check, $refund ) {
	$order = wc_get_order( $refund->get_parent_id() );
	if ( ! $order instanceof WC_Order || did_action( 'woocommerce_before_delete_order' ) || cns_refund_refused() === $refund->get_id() || ( cns_can_money() && did_action( 'woocommerce_create_refund' ) ) ) {
		return $check; // ووکامرس بازپرداختِ همین درخواست را که درگاه نپذیرفته، خودش برمی‌دارد.
	}
	if ( cns_refund_delete_error() ) {
		cns_money_log( 'refund_denied', $order, 'پاک کردن بازپرداخت', $refund->get_amount() );
		return false;
	}
	cns_money_log( 'refund_deleted', $order, cns_reason( wp_unslash( $_REQUEST['cns_reason'] ) ), $refund->get_amount() ); // phpcs:ignore WordPress.Security
	return $check;
}, 10, 2 );

/* ---- کادر «پرداخت» در صفحه‌ی سفارش ---- */

function cns_order_box( string $id, string $title, callable $draw ): void {
	add_action( 'add_meta_boxes', function () use ( $id, $title, $draw ) {
		foreach ( array_unique( array( 'shop_order', function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order' ) ) as $screen ) {
			add_meta_box( $id, $title, function ( $post ) use ( $draw ) {
				$order = $post instanceof WC_Order ? $post : wc_get_order( $post->ID );
				if ( $order instanceof WC_Order ) {
					$draw( $order );
				}
			}, $screen, 'side', 'high' );
		}
	} );
}
/** خانه و دکمه در دل فرم خود سفارش. کلید Enter در خانه، دکمه‌ای را نمی‌زند. */
function cns_box_field( string $name, string $label, string $button, string $hint = '' ): void {
	printf(
		'<p><label for="%1$s">%2$s</label><input type="text" id="%1$s" name="%1$s" class="widefat" maxlength="%5$d" placeholder="%4$s" autocomplete="off" onkeydown="return event.key!==\'Enter\'"></p><p><button type="submit" class="button" name="%1$s_go" value="1">%3$s</button></p>',
		esc_attr( $name ),
		esc_html( $label ),
		esc_html( $button ),
		esc_attr( $hint ),
		(int) CNS_REASON
	);
}

cns_order_box( 'cns-payment', 'پرداخت', function ( WC_Order $order ) {
	$p    = cns_paid_info( $order );
	$paid = $order->has_status( wc_get_is_paid_statuses() );
	if ( $p ) {
		$who = $p['by'] ? get_userdata( $p['by'] ) : null;
		printf( '<p><strong>پرداخت تأیید شده است.</strong><br>%s<br>%s<br>دلیل: %s</p>', esc_html( cns_jalali( (int) $p['time'] ) ), esc_html( $who ? $who->display_name : ( 'gateway' === $p['how'] ? 'درگاه پرداخت' : 'سیستم' ) ), esc_html( $p['reason'] ) );
	} else {
		echo '<p>' . esc_html( $paid ? 'پرداخت این سفارش پیش از این نسخه تأیید شده است.' : 'پرداخت تأیید نشده است.' ) . '</p>';
	}
	if ( ! cns_can_money() ) {
		echo '<p class="description">تأیید پرداخت و بازپرداخت فقط با مسئول مالی یا مدیر کل است.</p>';
	} elseif ( $paid ) {
		cns_box_field( 'cns_revoke', 'اشتباه تأیید شده؟ دلیل را بنویسید:', 'پس گرفتن تأیید پرداخت' );
	} elseif ( function_exists( 'cncr_stage' ) && 'review' === cncr_stage( $order ) ) {
		echo '<p class="description">رسید این سفارش رسیده است؛ از کادر «رسید کارت به کارت» بررسی کنید.</p>';
	} elseif ( $order->has_status( array_merge( CNS_OPEN_PAY, array( 'cancelled' ) ) ) ) {
		cns_box_field( 'cns_confirm', 'پول بدون رسید رسیده؟ بنویسید واریز را کجا دیدید:', 'تأیید پرداخت بدون رسید', 'مثلاً: واریز در صورت‌حساب ۵ دی دیده شد' );
	}
} );

// ووکامرس پیش از این قلاب، nonce فرم سفارش و دسترسی را بررسی کرده است. بعد از ذخیره‌ی خود سفارش (۴۰) اجرا می‌شود.
add_action( 'woocommerce_process_shop_order_meta', function ( $order_id ) {
	// phpcs:disable WordPress.Security
	$order = empty( $_POST['cns_confirm_go'] ) && empty( $_POST['cns_revoke_go'] ) ? null : wc_get_order( $order_id );
	if ( ! $order instanceof WC_Order ) {
		return;
	}
	$done = empty( $_POST['cns_confirm_go'] )
		? cns_revoke_payment( $order, wp_unslash( $_POST['cns_revoke'] ?? '' ) )
		: cns_confirm_payment( $order, wp_unslash( $_POST['cns_confirm'] ?? '' ) );
	// phpcs:enable
	if ( is_wp_error( $done ) ) {
		cns_admin_error( $done->get_error_message() );
	}
}, 55 );

/** دکمه‌های بازپرداخت برای کسی که اجازه ندارد دیده نمی‌شود، و پاک کردن بازپرداخت دلیل می‌پرسد. اصل قانون در سرور است. */
add_action( 'admin_footer', function () {
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->id, array( 'woocommerce_page_wc-orders', 'shop_order' ), true ) ) {
		return;
	}
	if ( cns_staff_no_money() ) {
		echo '<style>.refund-items,#order_refunds .delete_refund{display:none!important}</style>';
		return;
	}
	?>
	<script>
	jQuery( $ => $.ajaxPrefilter( ( o, given ) => {
		if ( given.data && given.data.action === 'woocommerce_delete_refund' ) {
			o.data += '&cns_reason=' + encodeURIComponent( window.prompt( 'دلیل پاک کردن این بازپرداخت؟' ) || '' );
		}
	} ) );
	</script>
	<?php
} );
