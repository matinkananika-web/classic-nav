<?php
/**
 * وضعیت‌های سفارش، موجودی هر وضعیت، مهلت‌ها و لغو خودکار.
 *
 * پرداخت تأیید شده، تکمیل شده، لغو شده و بازپرداخت شده همان وضعیت‌های خود ووکامرس‌اند (با نام فارسی سایت)
 * تا گزارش فروش، ایمیل‌ها و افزونه‌های دیگر درست کار کنند.
 */

defined( 'ABSPATH' ) || exit;

const CNS_O_STOCK    = 'cn-stock';
const CNS_O_PAY      = 'cn-pay';
const CNS_O_REVIEW   = 'cn-review';
const CNS_O_READY    = 'cn-ready';
const CNS_O_SHIPPED  = 'cn-shipped';
const CNS_O_RETURNED = 'cn-returned';

const CNS_SINCE    = '_cns_since';     // زمان ورود به وضعیت فعلی
const CNS_OVERDUE  = '_cns_overdue';   // مهلت گذشته و به مدیر خبر داده شده
const CNS_REMINDED = '_cns_reminded';
const CNS_PAY_SEEN = '_cns_pay_seen';  // خریدار یک بار شماره‌ی کارت را دیده؛ پس شاید پول داده باشد
const CNS_NOSHOW   = '_cns_noshow';    // موجودی تأیید شد ولی پرداخت نشد و لغو شد

function cns_new_order_statuses(): array {
	return array(
		CNS_O_STOCK    => 'در انتظار تأیید موجودی',
		CNS_O_PAY      => 'موجودی تأیید شده و در انتظار پرداخت',
		CNS_O_REVIEW   => 'در انتظار بررسی رسید',
		CNS_O_READY    => 'آماده ارسال',
		CNS_O_SHIPPED  => 'ارسال شده',
		CNS_O_RETURNED => 'مرجوع شده',
	);
}

function cns_deadlines(): array {
	return cns_options()['hours'];
}

add_filter( 'woocommerce_register_shop_order_post_statuses', function ( $list ) {
	foreach ( cns_new_order_statuses() as $key => $label ) {
		$list[ 'wc-' . $key ] = array(
			'label'                     => $label,
			'public'                    => false,
			'exclude_from_search'       => false,
			'show_in_admin_all_list'    => true,
			'show_in_admin_status_list' => true,
			/* translators: %s: count */
			'label_count'               => array( $label . ' <span class="count">(%s)</span>', $label . ' <span class="count">(%s)</span>', 'singular' => $label . ' <span class="count">(%s)</span>', 'plural' => $label . ' <span class="count">(%s)</span>', 'context' => null, 'domain' => null ),
		);
	}
	return $list;
} );

/** ده وضعیت سایت به ترتیب کار؛ بعد بقیه‌ی وضعیت‌های ووکامرس. */
add_filter( 'wc_order_statuses', function ( $all ) {
	$new = cns_new_order_statuses();
	$own = array(
		'wc-' . CNS_O_STOCK    => $new[ CNS_O_STOCK ],
		'wc-' . CNS_O_PAY      => $new[ CNS_O_PAY ],
		'wc-' . CNS_O_REVIEW   => $new[ CNS_O_REVIEW ],
		'wc-processing'        => 'پرداخت تأیید شده',
		'wc-' . CNS_O_READY    => $new[ CNS_O_READY ],
		'wc-' . CNS_O_SHIPPED  => $new[ CNS_O_SHIPPED ],
		'wc-completed'         => 'تکمیل شده',
		'wc-cancelled'         => 'لغو شده',
		'wc-' . CNS_O_RETURNED => $new[ CNS_O_RETURNED ],
		'wc-refunded'          => 'بازپرداخت شده',
	);
	return $own + $all;
} );

// آماده‌ی ارسال و ارسال‌شده هم پرداخت‌شده حساب می‌شوند.
add_filter( 'woocommerce_order_is_paid_statuses', fn( $s ) => array_merge( $s, array( CNS_O_READY, CNS_O_SHIPPED ) ) );

/* ---- موجودی: از ثبت سفارش کنار گذاشته می‌شود و فقط با لغو برمی‌گردد. ---- */

foreach ( array( CNS_O_STOCK, CNS_O_PAY, CNS_O_REVIEW, CNS_O_READY, CNS_O_SHIPPED ) as $cns_status ) {
	add_action( 'woocommerce_order_status_' . $cns_status, 'wc_maybe_reduce_stock_levels' );
	add_action( 'woocommerce_order_status_' . $cns_status, 'wc_release_stock_for_order', 11 );
}

/** پرداخت کارت به کارت را فقط کسی تأیید می‌کند که اجازه‌ی دیدن رسید دارد؛ از فهرست وضعیت‌ها هم نمی‌شود دور زد. */
add_action( 'woocommerce_before_order_object_save', function ( $order ) {
	if ( ! $order instanceof WC_Order || ! $order->get_id() || empty( $order->get_changes()['status'] ) || 'cncr' !== $order->get_payment_method() ) {
		return;
	}
	$from = $order->get_data()['status'];
	$paid = wc_get_is_paid_statuses();
	if ( in_array( $order->get_status(), $paid, true ) && ! in_array( $from, $paid, true ) && CNS_O_RETURNED !== $from
		&& current_user_can( 'edit_shop_orders' ) && function_exists( 'cncr_can_view_receipts' ) && ! cncr_can_view_receipts() ) {
		$order->set_status( $from );
		$order->set_date_paid( null );
		$order->add_order_note( 'وضعیت عوض نشد: تأیید پرداخت فقط با «مسئول مالی» یا مدیر است.' );
	}
}, 5 );

/** سفارش لغوشده فقط وقتی دوباره زنده می‌شود که کالایش هنوز موجود باشد. */
add_action( 'woocommerce_before_order_object_save', function ( $order ) {
	if ( ! $order instanceof WC_Order || ! $order->get_id() || empty( $order->get_changes()['status'] ) ) {
		return;
	}
	$from = $order->get_data()['status'];
	$to   = $order->get_status();
	if ( ! in_array( $from, array( 'cancelled', 'failed' ), true ) || in_array( $to, array( 'cancelled', 'failed', 'pending', 'refunded', 'trash', CNS_O_RETURNED ), true ) || $order->get_order_stock_reduced() ) {
		return;
	}
	foreach ( $order->get_items() as $item ) {
		$product = $item->get_product();
		if ( $product && $product->managing_stock() && $item->get_quantity() > (int) $product->get_stock_quantity() ) {
			$order->set_status( $from );
			$order->add_order_note( 'سفارش برنگشت: از «' . $product->get_name() . '» به این تعداد موجود نیست.' );
			return;
		}
	}
} );

add_filter( 'woocommerce_order_actions', function ( $actions, $order = null ) {
	if ( $order instanceof WC_Order && $order->has_status( array( CNS_O_RETURNED, 'refunded' ) ) && $order->get_order_stock_reduced() ) {
		$actions['cns_restock'] = 'برگرداندن کالای مرجوعی به موجودی';
	}
	return $actions;
}, 10, 2 );
add_action( 'woocommerce_order_action_cns_restock', function ( WC_Order $order ) {
	if ( $order->has_status( array( CNS_O_RETURNED, 'refunded' ) ) ) {
		wc_maybe_increase_stock_levels( $order->get_id() );
	}
} );

/* ---- ورود به هر وضعیت ---- */

add_action( 'woocommerce_checkout_order_created', function ( WC_Order $order ) {
	$order->update_meta_data( CNS_SINCE, time() );
	$order->save_meta_data();
} );

add_action( 'woocommerce_order_status_changed', function ( $id, $from, $to, WC_Order $order ) {
	if ( $from === $to ) {
		return;
	}
	$order->update_meta_data( CNS_SINCE, time() );
	$order->delete_meta_data( CNS_OVERDUE );
	$order->delete_meta_data( CNS_REMINDED );
	if ( CNS_O_PAY === $to ) {
		$order->update_meta_data( CNS_PAY_SEEN, 1 );
		if ( ! $order->get_meta( '_cncr_confirmed' ) ) {
			$order->update_meta_data( '_cncr_confirmed', time() ); // مدیر وضعیت را از فهرست عوض کرده، نه با دکمه.
		}
	} elseif ( CNS_O_STOCK === $to ) {
		$order->delete_meta_data( '_cncr_confirmed' );
	}
	if ( 'cancelled' === $to && CNS_O_PAY === $from && ! cns_has_receipt( $order ) ) {
		$order->update_meta_data( CNS_NOSHOW, 1 );
	}
	$order->save_meta_data();

	// ایمیل‌های خود ووکامرس این وضعیت‌های تازه را نمی‌شناسند.
	$own   = array( CNS_O_STOCK, CNS_O_PAY, CNS_O_REVIEW );
	$email = '';
	if ( in_array( $from, array( 'pending', 'failed' ), true ) && in_array( $to, $own, true ) ) {
		$email = 'WC_Email_New_Order';
	} elseif ( in_array( $from, $own, true ) && 'processing' === $to ) {
		$email = 'WC_Email_Customer_Processing_Order';
	} elseif ( in_array( $from, $own, true ) && 'cancelled' === $to ) {
		$email = 'WC_Email_Cancelled_Order';
	}
	$mails = $email ? WC()->mailer()->get_emails() : array();
	if ( isset( $mails[ $email ] ) ) {
		$mails[ $email ]->trigger( $id, $order );
	}

	// برگرداندن دستی از «بررسی رسید» به «در انتظار پرداخت» یعنی رسید پذیرفته نشده است.
	if ( CNS_O_REVIEW === $from && CNS_O_PAY === $to && $order->get_meta( '_cncr_receipt' ) && function_exists( 'cncr_reject' ) ) {
		cncr_reject( $order, '' );
	}
}, 5, 4 );

function cns_has_receipt( WC_Order $order ): bool {
	return (bool) apply_filters( 'cns_order_has_receipt', $order->get_meta( '_cncr_receipt' ) || $order->get_meta( '_cncr_rejected' ), $order );
}

/** آیا ممکن است پولی برای این سفارش داده شده باشد؟ چنین سفارشی هیچ‌وقت خودکار لغو نمی‌شود. */
function cns_maybe_paid( WC_Order $order ): bool {
	return cns_has_receipt( $order )
		|| $order->get_meta( CNS_PAY_SEEN )
		|| $order->get_meta( '_cncr_confirmed' )
		|| $order->get_transaction_id()
		|| $order->get_date_paid();
}

/* ---- پیوند با افزونه‌ی کارت به کارت ---- */

add_filter( 'cncr_new_order_status', fn( $status ) => function_exists( 'cncr_confirm_first' ) && ! cncr_confirm_first() ? CNS_O_PAY : CNS_O_STOCK );
add_filter( 'cncr_open_statuses', fn( $list ) => array_merge( (array) $list, array( CNS_O_STOCK, CNS_O_PAY, CNS_O_REVIEW ) ) );

add_action( 'cncr_stock_confirmed', function ( WC_Order $order ) {
	if ( $order->has_status( CNS_O_STOCK ) ) {
		$order->update_status( CNS_O_PAY );
	}
} );
add_action( 'cncr_receipt_uploaded', function ( WC_Order $order ) {
	if ( $order->has_status( array( CNS_O_STOCK, CNS_O_PAY ) ) ) {
		$order->update_status( CNS_O_REVIEW );
	}
} );
add_action( 'cncr_receipt_rejected', function ( WC_Order $order ) {
	if ( $order->has_status( CNS_O_REVIEW ) ) {
		$order->update_status( CNS_O_PAY );
	}
} );
add_action( 'cncr_receipt_approved', function ( WC_Order $order ) {
	if ( $order->has_status( array( CNS_O_PAY, CNS_O_REVIEW, 'on-hold' ) ) ) {
		$order->update_status( 'processing' );
	}
} );

/* ---- مهلت‌ها ---- */

/** پایان مهلت وضعیت فعلی؛ صفر یعنی مهلت ندارد. */
function cns_due( WC_Order $order ): int {
	$hours = (int) ( cns_deadlines()[ $order->get_status() ] ?? 0 );
	$since = (int) $order->get_meta( CNS_SINCE );
	if ( ! $since && $order->get_date_modified() ) {
		$since = $order->get_date_modified()->getTimestamp(); // سفارش‌های پیش از این نسخه
	}
	return $hours && $since ? $since + $hours * HOUR_IN_SECONDS : 0;
}

add_filter( 'cron_schedules', function ( $list ) { // phpcs:ignore WordPress.WP.CronInterval
	$list['cns_quarter'] = array( 'interval' => 15 * MINUTE_IN_SECONDS, 'display' => 'هر ۱۵ دقیقه' );
	return $list;
} );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'cns_deadlines_tick' ) ) {
		wp_schedule_event( time() + 60, 'cns_quarter', 'cns_deadlines_tick' );
	}
} );
register_deactivation_hook( CNS_FILE, fn() => wp_clear_scheduled_hook( 'cns_deadlines_tick' ) );

add_action( 'cns_deadlines_tick', function () {
	$late = array();
	foreach ( array_filter( cns_deadlines() ) as $status => $hours ) {
		foreach ( wc_get_orders( array( 'status' => $status, 'limit' => -1, 'return' => 'ids' ) ) as $id ) {
			$order = wc_get_order( $id );
			$due   = $order && $order->has_status( $status ) ? cns_due( $order ) : 0;
			if ( ! $due ) {
				continue;
			}
			if ( CNS_O_PAY === $status && ! $order->get_meta( CNS_REMINDED ) && time() < $due && time() >= $due - cns_options()['remind'] * HOUR_IN_SECONDS ) {
				$order->update_meta_data( CNS_REMINDED, 1 );
				$order->save_meta_data();
				do_action( 'cns_pay_reminder', $order );
			}
			if ( time() < $due ) {
				continue;
			}
			if ( CNS_O_STOCK === $status && ! cns_maybe_paid( $order ) ) {
				$order->update_status( 'cancelled', sprintf( 'موجودی در %d ساعت تأیید نشد؛ سفارش خودکار لغو و کالا آزاد شد.', $hours ) );
			} elseif ( ! $order->get_meta( CNS_OVERDUE ) ) {
				$order->update_meta_data( CNS_OVERDUE, 1 );
				$order->save_meta_data();
				$order->add_order_note( 'مهلت وضعیت «' . wc_get_order_status_name( $status ) . '» گذشت. سفارش لغو نشد و منتظر بررسی شماست.' );
				$late[] = '#' . $order->get_order_number() . ' — ' . wc_get_order_status_name( $status ) . "\n" . $order->get_edit_order_url();
			}
		}
	}
	if ( $late ) {
		wp_mail( get_option( 'admin_email' ), 'سفارش‌هایی که مهلتشان گذشته است', implode( "\n\n", $late ) );
	}
} );

// سفارش درگاه آنلاین که نتیجه‌ی پرداختش معلوم نیست، بدون بررسی لغو نمی‌شود؛ قفل موجودی‌اش خودش تمام می‌شود.
add_filter( 'woocommerce_cancel_unpaid_order', fn( $cancel, $order ) => $cancel && ! $order->get_payment_method() && ! cns_maybe_paid( $order ), 20, 2 );

/* ---- فهرست سفارش‌ها در پنل ---- */

$cns_column = function ( $columns ) {
	$out = array();
	foreach ( $columns as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'order_status' === $key ) {
			$out['cns_due'] = 'مهلت';
		}
	}
	return $out;
};
add_filter( 'manage_woocommerce_page_wc-orders_columns', $cns_column, 20 );
add_filter( 'manage_edit-shop_order_columns', $cns_column, 20 );

function cns_due_cell( $column, $order ): void {
	$order = 'cns_due' === $column ? wc_get_order( $order ) : null;
	$due   = $order ? cns_due( $order ) : 0;
	if ( $due ) {
		echo $due < time() ? '<strong style="color:#b32d2e">گذشته، بررسی کنید</strong>' : esc_html( human_time_diff( time(), $due ) . ' مانده' );
	}
}
add_action( 'manage_woocommerce_page_wc-orders_custom_column', 'cns_due_cell', 10, 2 );
add_action( 'manage_shop_order_posts_custom_column', 'cns_due_cell', 10, 2 );

// نام وضعیت‌ها بلند است و نباید بریده شود.
add_action( 'admin_head', function () {
	$screen = get_current_screen();
	if ( $screen && in_array( $screen->id, array( 'woocommerce_page_wc-orders', 'edit-shop_order' ), true ) ) {
		echo '<style>.wp-list-table .order-status{height:auto}.wp-list-table .order-status span{white-space:normal}</style>';
	}
} );

$cns_bulk = function ( $actions ) {
	$actions[ 'mark_' . CNS_O_READY ]   = 'تغییر وضعیت به آماده ارسال';
	$actions[ 'mark_' . CNS_O_SHIPPED ] = 'تغییر وضعیت به ارسال شده';
	return $actions;
};
add_filter( 'bulk_actions-woocommerce_page_wc-orders', $cns_bulk, 20 );
add_filter( 'bulk_actions-edit-shop_order', $cns_bulk, 20 );
