<?php
/**
 * رزرو زمان‌دار: کالا از لحظه‌ی ثبت سفارش تا پایان مهلت پرداخت برای همان خریدار کنار گذاشته می‌شود.
 *
 * مهلت هر روش از «ووکامرس › فروشگاه کلاسیک ناو» می‌آید. اگر پولی در راه نباشد، سفارش خودکار لغو و کالا آزاد می‌شود. اگر رسید
 * رسیده باشد یا نتیجه‌ی تراکنش بانکی معلوم نباشد، کالا تا روشن شدن وضعیت آزاد نمی‌شود.
 */

defined( 'ABSPATH' ) || exit;

const CNS_NEXT_DUE = 'cns_next_due'; // نزدیک‌ترین پایان رزرو؛ تا هر بازدید مجبور به گشتن سفارش‌ها نباشد.

function cns_hold_minutes( string $method ): int {
	return max( 5, (int) cns_options()[ 'cncr' === $method ? 'hold_card' : 'hold_online' ] );
}

/** شروع رزرو. هر روش پرداخت پیش از بردن سفارش به «در انتظار پرداخت» صدا می‌زند. */
function cns_hold_start( WC_Order $order ): void {
	$created = $order->get_date_created() ? $order->get_date_created()->getTimestamp() : time();
	// با عوض کردن روش پرداخت، مهلت از همان لحظه‌ی ثبت سفارش حساب می‌شود و بی‌پایان تمدید نمی‌شود.
	$until = max( (int) $order->get_meta( CNS_HOLD ), min( time(), $created ) + cns_hold_minutes( $order->get_payment_method() ) * MINUTE_IN_SECONDS );
	$order->update_meta_data( CNS_HOLD, $until );
	$order->delete_meta_data( CNS_REMINDED );
	$order->save_meta_data();
	cns_next_due( $until );
	if ( function_exists( 'as_schedule_single_action' ) && did_action( 'action_scheduler_init' ) ) {
		as_schedule_single_action( $until + 5, 'cns_hold_end', array( $order->get_id() ), 'classicnav' );
	}
}
add_action( 'cns_hold_end', fn( $id ) => cns_release( (int) $id ) );
add_action( 'cns_deadline_extended', function ( WC_Order $order ) {
	if ( $order->get_meta( CNS_HOLD ) && $order->has_status( CNS_O_PAY ) ) {
		as_schedule_single_action( cns_due( $order ) + 5, 'cns_hold_end', array( $order->get_id() ), 'classicnav' );
	}
}, 5 );

function cns_next_due( int $time ): void {
	$now = (int) get_option( CNS_NEXT_DUE, 0 );
	if ( $time && ( ! $now || $time < $now ) ) {
		update_option( CNS_NEXT_DUE, $time, true );
	}
}

/** آیا همین حالا می‌شود برای این سفارش پول داد؟ */
function cns_payable( WC_Order $order ): bool {
	$due = cns_due( $order );
	return $order->has_status( CNS_O_PAY ) && ( ! $order->get_meta( CNS_HOLD ) || ! $due || time() < $due );
}

/**
 * لغو سفارشی که مهلتش تمام شده و پولی برایش در راه نیست. همه‌ی شرط‌ها زیر قفل و با اطلاعات تازه دوباره دیده می‌شود، چون شاید
 * همین لحظه پرداخت یا رسید رسیده باشد.
 *
 * @param bool $ask اگر تراکنش بی‌نتیجه‌ای باشد، اول از درگاه پرسیده شود.
 */
function cns_release( int $order_id, bool $ask = true ): bool {
	$order = cns_lock_order( $order_id );
	$due   = $order && $order->has_status( array( CNS_O_STOCK, CNS_O_PAY ) ) && ( $order->has_status( CNS_O_STOCK ) || $order->get_meta( CNS_HOLD ) ) ? cns_due( $order ) : 0;
	$done  = false;
	if ( $due && time() >= $due ) {
		$busy = apply_filters( 'cns_order_unsettled', false, $order );
		if ( $busy && $ask ) {
			do_action( 'cns_ask_gateway', $order ); // درگاه شاید همین‌جا سفارش را پرداخت‌شده کند.
			$order = cns_lock_order( $order_id );
			cns_unlock_order( $order_id );
			$busy  = ! $order || apply_filters( 'cns_order_unsettled', false, $order );
		}
		$old = $order && $order->has_status( CNS_O_STOCK );
		if ( ! $busy && $order && $order->has_status( array( CNS_O_STOCK, CNS_O_PAY ) ) && ! cns_maybe_paid( $order ) ) {
			if ( ! $old ) {
				$order->update_meta_data( '_cns_expired', time() );
			}
			$done = $order->update_status( 'cancelled', $old ? 'موجودی تا پایان مهلت تأیید نشد؛ سفارش خودکار لغو و کالا آزاد شد.' : 'تا پایان مهلت پرداختی نرسید؛ سفارش خودکار لغو و کالا آزاد شد.' );
		}
	}
	cns_unlock_order( $order_id );
	return (bool) $done;
}

/** سفارش‌هایی که رزروشان هنوز باز است. @return int[] */
function cns_held_orders(): array {
	return array_map( 'intval', wc_get_orders( array( 'status' => CNS_O_PAY, 'meta_key' => CNS_HOLD, 'meta_compare' => 'EXISTS', 'limit' => -1, 'return' => 'ids' ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
}

/** @param bool $ask وقتی false است هیچ درخواستی به بانک نمی‌رود؛ برای وسط باز شدن یک صفحه. */
function cns_holds_run( bool $ask ): void {
	$next = 0;
	$left = 0;
	foreach ( cns_held_orders() as $id ) {
		$order = wc_get_order( $id );
		$due   = $order ? cns_due( $order ) : 0;
		if ( ! $due ) {
			continue;
		}
		$remind = (int) cns_options()['hold_remind'] * MINUTE_IN_SECONDS;
		if ( $ask && $remind && 'cncr' === $order->get_payment_method() && ! $order->get_meta( CNS_REMINDED ) && ! cns_has_receipt( $order ) && time() < $due && time() >= $due - $remind ) {
			$order->update_meta_data( CNS_REMINDED, 1 );
			$order->save_meta_data();
			do_action( 'cns_pay_reminder', $order );
		}
		if ( time() >= $due && ! cns_release( $id, $ask ) ) {
			++$left; // پول در راه است؛ بررسی بعدی با زمان‌بند.
			$due = time() + 2 * MINUTE_IN_SECONDS;
		} elseif ( time() >= $due ) {
			continue;
		}
		$next = $next ? min( $next, $due ) : $due;
	}
	update_option( CNS_NEXT_DUE, $next, true );
	if ( $left && ! $ask ) {
		cns_after_response( fn() => cns_holds_run( true ) );
	}
}

/** کاری که بعد از رسیدن صفحه به بازدیدکننده انجام می‌شود تا معطل نماند. */
function cns_after_response( callable $job ): void {
	static $jobs = array();
	if ( ! $jobs ) {
		add_action( 'shutdown', function () use ( &$jobs ) {
			ignore_user_abort( true );
			foreach ( array( 'fastcgi_finish_request', 'litespeed_finish_request' ) as $finish ) {
				if ( function_exists( $finish ) && ! wp_doing_cron() ) {
					$finish();
				}
			}
			foreach ( $jobs as $one ) {
				$one();
			}
		}, 90 );
	}
	$jobs[] = $job;
}

// زمان‌بند وردپرس شاید چند دقیقه دیر کند؛ اولین بازدید بعد از پایان یک رزرو خودش کالا را آزاد می‌کند.
add_action( 'wp_loaded', function () {
	$next = (int) get_option( CNS_NEXT_DUE, 0 );
	if ( $next && time() >= $next && ! wp_doing_cron() && ! ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		update_option( CNS_NEXT_DUE, time() + 30, true ); // چند بازدید هم‌زمان یک کار را تکرار نکنند.
		cns_holds_run( false );
	}
}, 6 );

/* ---- کارهای خود خریدار با سفارش بازش ---- */

/** سفارش خود خریدار، زیر قفل؛ وگرنه به صفحه‌ی همان سفارش برمی‌گردد. */
function cns_my_order( string $action ): WC_Order {
	$id    = absint( $_POST['order_id'] ?? 0 );
	$order = wc_get_order( $id );
	$nonce = sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ?? '' ) );
	if ( ! $order instanceof WC_Order || ! cns_is_order_buyer( $order ) || ! wp_verify_nonce( $nonce, "$action-$id" ) ) {
		wp_safe_redirect( $order instanceof WC_Order ? add_query_arg( 'cn', 'auth', cns_order_page( $order ) ) : home_url( '/' ) );
		exit;
	}
	$order = cns_lock_order( $id );
	if ( ! $order ) {
		wp_safe_redirect( add_query_arg( 'cn', 'busy', cns_order_page( wc_get_order( $id ) ) ) );
		exit;
	}
	return $order;
}
function cns_my_order_back( WC_Order $order, string $say = '' ): void {
	cns_unlock_order( $order->get_id() );
	wp_safe_redirect( $say ? add_query_arg( 'cn', $say, cns_order_page( $order ) ) : cns_order_page( $order ) );
	exit;
}
/** فرم یک‌دکمه‌ای همان کارها. */
function cns_my_order_form( WC_Order $order, string $action, string $label, string $class = '', string $fields = '' ): string {
	return sprintf(
		'<form method="post" action="%s" data-once><input type="hidden" name="action" value="%s"><input type="hidden" name="order_id" value="%d">%s%s<button type="submit" class="%s">%s</button></form>',
		esc_url( admin_url( 'admin-post.php' ) ),
		esc_attr( $action ),
		$order->get_id(),
		wp_nonce_field( $action . '-' . $order->get_id(), '_wpnonce', false, false ),
		$fields, // phpcs:ignore -- فقط از کد خود افزونه می‌آید.
		esc_attr( $class ),
		esc_html( $label )
	);
}
function cns_on_my_order( string $action, callable $do ): void {
	foreach ( array( 'admin_post_', 'admin_post_nopriv_' ) as $hook ) {
		add_action( $hook . $action, fn() => $do( cns_my_order( $action ) ) );
	}
}

cns_on_my_order( 'cns_drop', function ( WC_Order $order ) {
	do_action( 'cns_ask_gateway', $order, 'drop' );
	$order = cns_lock_order( $order->get_id() );
	if ( ! $order->has_status( CNS_O_PAY ) || cns_maybe_paid( $order ) ) {
		cns_unlock_order( $order->get_id() );
		cns_my_order_back( $order, $order->has_status( CNS_O_PAY ) ? 'wait' : '' );
	}
	$order->update_meta_data( '_cns_own_cancel', 1 );
	$order->update_status( 'cancelled', 'خریدار پیش از پرداخت سفارش را لغو کرد؛ کالا آزاد شد.' );
	cns_unlock_order( $order->get_id() );
	cns_my_order_back( $order );
} );

/** خریدار هنوز پولی نداده و می‌تواند سفارش را لغو یا روشش را عوض کند. */
function cns_droppable( WC_Order $order ): bool {
	return $order->has_status( CNS_O_PAY ) && ! cns_has_receipt( $order ) && ! $order->get_transaction_id() && ! $order->get_date_paid() && ! apply_filters( 'cns_order_unknown', false, $order );
}

/** روش‌های دیگری که خریدار می‌تواند به آن‌ها برود. @return WC_Payment_Gateway[] */
function cns_other_ways( WC_Order $order ): array {
	if ( ! cns_payable( $order ) || ! cns_droppable( $order ) || ! $order->get_meta( CNS_HOLD ) ) {
		return array();
	}
	$all = array_intersect_key( WC()->payment_gateways()->get_available_payment_gateways(), array( 'cncr' => 1, 'cnzb' => 1 ) );
	unset( $all[ $order->get_payment_method() ] );
	return $all;
}
cns_on_my_order( 'cns_way', function ( WC_Order $order ) {
	do_action( 'cns_ask_gateway', $order, 'drop' );
	$order = cns_lock_order( $order->get_id() );
	cns_unlock_order( $order->get_id() );
	$to = apply_filters( 'cns_order_unsettled', false, $order ) ? null : cns_other_ways( $order )[ sanitize_key( $_POST['way'] ?? '' ) ] ?? null; // phpcs:ignore WordPress.Security.NonceVerification -- در cns_my_order بررسی شده.
	if ( ! $to ) {
		cns_my_order_back( $order, 'wait' );
	}
	$order->set_payment_method( $to );
	$order->add_order_note( 'خریدار روش پرداخت را به «' . $to->get_title() . '» عوض کرد.' );
	$order->save();
	cns_hold_start( $order );
	if ( 'cnzb' === $to->id && function_exists( 'cnzb_start' ) ) {
		$url = cnzb_start( $order );
		cns_unlock_order( $order->get_id() );
		if ( ! is_wp_error( $url ) ) {
			wp_redirect( $url ); // phpcs:ignore WordPress.Security.SafeRedirect -- نشانی رسمی درگاه.
			exit;
		}
		cns_my_order_back( $order, 'gate' );
	}
	cns_my_order_back( $order );
} );

/** سفارشی که لغو شده: همان کالاها، اگر هنوز موجود باشند، به سبد برمی‌گردند. */
cns_on_my_order( 'cns_again', function ( WC_Order $order ) {
	cns_unlock_order( $order->get_id() );
	if ( ! $order->has_status( 'cancelled' ) ) {
		cns_my_order_back( $order );
	}
	wc_load_cart();
	$added = 0;
	foreach ( $order->get_items() as $item ) {
		$product = $item->get_product();
		if ( $product && $product->is_purchasable() ) {
			$qty    = $product->is_sold_individually() ? 1 : min( $item->get_quantity(), (int) $product->get_stock_quantity() );
			$added += $qty > 0 && WC()->cart->add_to_cart( $item->get_product_id(), $qty, $item->get_variation_id() ) ? 1 : 0;
		}
	}
	wc_clear_notices();
	if ( ! $added ) {
		cns_my_order_back( $order, 'gone' );
	}
	wp_safe_redirect( wc_get_cart_url() );
	exit;
} );
