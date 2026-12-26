<?php
/**
 * ارسال و تحویل: شرکت حمل‌ونقل، کد رهگیری، تاریخ ارسال و پیوند پیگیری. «تحویل مشتری شد» فقط با تأیید خود خریدار یا با نوشتن
 * مدرک از طرف کارمند ثبت می‌شود.
 */

defined( 'ABSPATH' ) || exit;

const CNS_CARRIER   = '_cns_carrier';
const CNS_SHIP_DATE = '_cns_ship_date';
const CNS_DELIVERED = '_cns_delivered'; // [t, who, by, note]

/** «نام | نشانی» در هر خط؛ فقط نشانی https نگه داشته می‌شود. */
function cns_carriers_clean( $text ): string {
	$out = array();
	foreach ( preg_split( '/\R/u', is_string( $text ) ? wp_unslash( $text ) : '', -1, PREG_SPLIT_NO_EMPTY ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line, 2 ) );
		$name  = mb_substr( sanitize_text_field( $parts[0] ), 0, 60 );
		$url   = str_starts_with( $parts[1] ?? '', 'https://' ) ? str_replace( '%7Bکد%7D', '{کد}', sanitize_text_field( $parts[1] ) ) : '';
		if ( '' !== $name && count( $out ) < 20 ) {
			$out[] = $name . ( $url ? ' | ' . $url : '' );
		}
	}
	return implode( "\n", $out );
}

/** @return string[] نام => نشانی پیگیری */
function cns_carriers(): array {
	$out = array();
	foreach ( preg_split( '/\R/u', (string) cns_options()['carriers'], -1, PREG_SPLIT_NO_EMPTY ) as $line ) {
		$parts            = array_map( 'trim', explode( '|', $line, 2 ) );
		$out[ $parts[0] ] = $parts[1] ?? '';
	}
	return $out;
}

/** روشی که در ووکامرس نام خودش را ندارد (مثل «Free shipping»)، با نام و متن همین تنظیمات نشان داده می‌شود. */
function cns_ship_line( string $label, float $cost, string $name, string $text ): array {
	$plain = in_array( $label, array( '', 'Free shipping', 'حمل و نقل رایگان', 'ارسال رایگان', __( 'Free shipping', 'woocommerce' ) ), true );
	return array( $plain && '' !== $name ? $name : $label, $cost > 0 ? '' : ( $plain && '' !== $text ? $text : 'رایگان' ), $cost );
}

/** روش و هزینه‌ی ارسال سبد فعلی: [نام، متن هزینه، مبلغ]. اگر در ووکامرس روشی ساخته شده باشد، همان. */
function cns_cart_shipping(): array {
	$cart = WC()->cart;
	if ( $cart && $cart->needs_shipping() && $cart->show_shipping() ) {
		$chosen = (array) WC()->session->get( 'chosen_shipping_methods', array() );
		foreach ( WC()->shipping()->get_packages() as $i => $package ) {
			$rate = $package['rates'][ $chosen[ $i ] ?? '' ] ?? null;
			if ( $rate ) {
				return cns_ship_line( $rate->get_label(), (float) $cart->get_shipping_total(), cns_options()['ship_name'], cns_options()['ship_cost'] );
			}
		}
	}
	return array( cns_options()['ship_name'], cns_options()['ship_cost'], 0.0 );
}
/** همان، برای سفارش ثبت‌شده. */
function cns_order_shipping( WC_Order $order ): array {
	$name = $order->get_shipping_method();
	if ( $name ) {
		return cns_ship_line( $name, (float) $order->get_shipping_total(), (string) $order->get_meta( '_cns_ship_name' ), (string) $order->get_meta( '_cns_ship_cost' ) );
	}
	return array( (string) $order->get_meta( '_cns_ship_name' ), (string) $order->get_meta( '_cns_ship_cost' ), 0.0 );
}
add_action( 'woocommerce_checkout_create_order', function ( WC_Order $order ) {
	$order->update_meta_data( '_cns_ship_name', cns_options()['ship_name'] ); // متن روز ثبت سفارش؛ با عوض شدن تنظیمات، سفارش قبلی عوض نمی‌شود.
	$order->update_meta_data( '_cns_ship_cost', cns_options()['ship_cost'] );
}, 11 );

/** همان نام و هزینه در جدول حساب مشتری و ایمیل‌ها. */
add_filter( 'woocommerce_get_order_item_totals', function ( $rows, $order ) {
	if ( isset( $rows['shipping'] ) && $order instanceof WC_Order ) {
		[ $name, $text, $cost ] = cns_order_shipping( $order );
		if ( '' !== $name && $cost <= 0 ) {
			$rows['shipping']['value'] = esc_html( $name . ( '' !== $text ? '، ' . $text : '' ) );
		}
	}
	return $rows;
}, 10, 2 );

/** اطلاعات مرسوله برای خریدار، یا null. [carrier, code, url, time] */
function cns_parcel( WC_Order $order ): ?array {
	$code = trim( (string) $order->get_meta( '_cn_tracking' ) );
	$sent = $order->has_status( array( CNS_O_SHIPPED, 'completed', CNS_O_RETURNED, 'refunded' ) );
	if ( ! $sent || ( '' === $code && ! $order->get_meta( CNS_SHIP_DATE ) ) ) {
		return null;
	}
	$name = (string) $order->get_meta( CNS_CARRIER );
	$name = '' !== $name ? $name : cns_order_shipping( $order )[0];
	$url  = cns_carriers()[ $name ] ?? '';
	return array(
		'carrier' => $name,
		'code'    => $code,
		'url'     => '' !== $code ? str_replace( '{کد}', rawurlencode( cns_en_digits( $code ) ), $url ) : '',
		'time'    => (int) $order->get_meta( CNS_SHIP_DATE ),
	);
}

function cns_delivered( WC_Order $order ): ?array {
	$d = $order->get_meta( CNS_DELIVERED );
	return is_array( $d ) && ! empty( $d['t'] ) ? $d : null;
}

/** ثبت تحویل و بستن سفارش. */
function cns_deliver( WC_Order $order, string $who, string $note ): bool {
	$order->update_meta_data( CNS_DELIVERED, array( 't' => time(), 'who' => $who, 'by' => 'staff' === $who ? get_current_user_id() : 0, 'note' => $note ) );
	$order->save_meta_data();
	cns_log_step( $order, 'delivered', $note, $who );
	return $order->update_status( 'completed', 'buyer' === $who ? 'خریدار دریافت مرسوله را تأیید کرد.' : 'تحویل به مشتری ثبت شد. مدرک: ' . $note . '.', 'staff' === $who );
}

cns_on_my_order( 'cns_got', function ( WC_Order $order ) {
	if ( $order->has_status( CNS_O_SHIPPED ) ) {
		cns_deliver( $order, 'buyer', 'تأیید خود خریدار' );
	}
	cns_my_order_back( $order );
} );

/** «تکمیل شده» یعنی به دست مشتری رسیده؛ کارمند بدون نوشتن مدرک تحویل آن را نمی‌زند. */
add_action( 'woocommerce_before_order_object_save', function ( $order ) {
	if ( ! $order instanceof WC_Order || ! $order->get_id() || 'completed' !== ( $order->get_changes()['status'] ?? '' ) || 'completed' === $order->get_data()['status'] ) {
		return;
	}
	if ( cns_delivered( $order ) || ! is_user_logged_in() || ! current_user_can( 'edit_shop_orders' ) || $order->get_customer_id() === get_current_user_id() ) {
		return;
	}
	$error = 'وضعیت عوض نشد: برای «تکمیل شده»، تحویل مشتری را از کادر «ارسال و تحویل» با نوشتن مدرک ثبت کنید.';
	$order->set_status( $order->get_data()['status'] );
	$order->set_date_completed( $order->get_data()['date_completed'] );
	$order->add_order_note( $error, 0, true );
	cns_admin_error( $error );
}, 5 );

/* ---- کادر پیشخوان ---- */

cns_order_box( 'cns-shipping', 'ارسال و تحویل', function ( WC_Order $order ) {
	$now  = (string) $order->get_meta( CNS_CARRIER );
	$list = array_keys( cns_carriers() );
	if ( '' !== $now && ! in_array( $now, $list, true ) ) {
		$list[] = $now;
	}
	$date = (int) $order->get_meta( CNS_SHIP_DATE );
	?>
	<p><label for="cns_carrier">شرکت حمل‌ونقل</label>
	<select name="cns_carrier" id="cns_carrier" class="widefat"><?php foreach ( $list as $name ) : ?><option<?php selected( $now, $name ); ?>><?php echo esc_html( $name ); ?></option><?php endforeach; ?></select></p>
	<p><label for="_cn_tracking">کد رهگیری</label><input type="text" id="_cn_tracking" name="_cn_tracking" class="widefat" dir="ltr" maxlength="60" autocomplete="off" value="<?php echo esc_attr( $order->get_meta( '_cn_tracking' ) ); ?>"></p>
	<p><label for="cns_ship_date">تاریخ ارسال</label><input type="date" id="cns_ship_date" name="cns_ship_date" class="widefat" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" value="<?php echo esc_attr( $date ? wp_date( 'Y-m-d', $date ) : '' ); ?>"><span class="description"><?php echo esc_html( $date ? cns_jalali( $date, false ) : 'خالی بماند، روز ثبت ارسال نوشته می‌شود.' ); ?></span></p>
	<p><label><input type="checkbox" name="cns_ship_sms" value="1" checked> پیامک ارسال و کد رهگیری برای خریدار برود</label></p>
	<?php if ( $order->has_status( array( 'processing', CNS_O_PREP, CNS_O_READY ) ) ) : ?>
		<p><button type="submit" class="button button-primary" name="cns_ship_go" value="1">ثبت ارسال مرسوله</button></p>
	<?php else : ?>
		<p><button type="submit" class="button" name="cns_ship_save" value="1">ذخیره‌ی اطلاعات مرسوله</button></p>
	<?php endif;
	$done = cns_delivered( $order );
	if ( $done ) {
		printf( '<p><strong>تحویل مشتری شد.</strong> %s، %s</p>', esc_html( cns_jalali( (int) $done['t'] ) ), esc_html( 'buyer' === $done['who'] ? 'با تأیید خود خریدار' : 'مدرک: ' . $done['note'] ) );
	} elseif ( $order->has_status( array( CNS_O_SHIPPED, 'completed' ) ) ) {
		cns_box_field( 'cns_delivered', 'از کجا می‌دانید به دست مشتری رسیده؟', 'ثبت تحویل مشتری', 'مثلاً: وضعیت «تحویل شده» در سایت پست' );
	}
} );

add_action( 'woocommerce_process_shop_order_meta', function ( $order_id ) {
	// phpcs:disable WordPress.Security -- ووکامرس nonce و دسترسی را بررسی کرده است.
	if ( ! isset( $_POST['_cn_tracking'] ) || ! current_user_can( 'edit_shop_orders' ) ) {
		return;
	}
	$text  = fn( $key ) => is_string( $_POST[ $key ] ?? null ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	$order = wc_get_order( $order_id );
	$quiet = isset( $_POST['cns_carrier'] ) && empty( $_POST['cns_ship_sms'] );
	$code  = preg_replace( '/\s+/', '', cns_en_digits( $text( '_cn_tracking' ) ) );
	$new   = $code !== (string) $order->get_meta( '_cn_tracking' );
	$order->update_meta_data( '_cn_tracking', $code );
	$name = $text( 'cns_carrier' );
	if ( '' !== $name && ( isset( cns_carriers()[ $name ] ) || $name === $order->get_meta( CNS_CARRIER ) ) ) {
		$order->update_meta_data( CNS_CARRIER, $name );
	}
	$ship = ! empty( $_POST['cns_ship_go'] );
	$day  = preg_match( '/^\d{4}-\d\d-\d\d$/', $text( 'cns_ship_date' ) ) ? date_create_immutable( $text( 'cns_ship_date' ) . ' 12:00', wp_timezone() ) : null;
	if ( $day && $day->getTimestamp() <= time() + DAY_IN_SECONDS ) {
		$order->update_meta_data( CNS_SHIP_DATE, $day->getTimestamp() );
	} elseif ( ( $ship || $order->has_status( CNS_O_SHIPPED ) ) && ! $order->get_meta( CNS_SHIP_DATE ) ) {
		$order->update_meta_data( CNS_SHIP_DATE, time() );
	}
	if ( $quiet && '' !== $code ) {
		$order->update_meta_data( '_cns_tracking_sent', $code );
	}
	$order->save();
	if ( $ship ) {
		cns_sms_quiet( $quiet );
		$order->update_status( CNS_O_SHIPPED, '', true );
		cns_sms_quiet( false );
	} elseif ( $order->has_status( array( CNS_O_SHIPPED, 'completed' ) ) ) {
		if ( $new && '' !== $code ) {
			cns_log_step( $order, 'parcel' );
		}
		cns_sms_tracking( $order );
	}
	if ( ! empty( $_POST['cns_delivered_go'] ) && ! cns_delivered( $order ) ) {
		$proof = cns_reason( wp_unslash( $_POST['cns_delivered'] ?? '' ) );
		if ( mb_strlen( $proof ) < 3 ) {
			cns_admin_error( 'تحویل ثبت نشد. بنویسید از کجا معلوم شد که به دست مشتری رسیده.' );
		} elseif ( $order->has_status( 'completed' ) ) {
			$order->update_meta_data( CNS_DELIVERED, array( 't' => time(), 'who' => 'staff', 'by' => get_current_user_id(), 'note' => $proof ) );
			$order->save_meta_data();
			cns_log_step( $order, 'delivered', $proof, 'staff' );
		} else {
			cns_deliver( $order, 'staff', $proof );
		}
	}
	// phpcs:enable
}, 58 );

// ارسال از راه‌های دیگر (فهرست سفارش‌ها، کار گروهی): تاریخش همان لحظه است.
add_action( 'woocommerce_order_status_' . CNS_O_SHIPPED, function ( $id, $order = null ) {
	$order = $order instanceof WC_Order ? $order : wc_get_order( $id );
	if ( $order && ! $order->get_meta( CNS_SHIP_DATE ) ) {
		$order->update_meta_data( CNS_SHIP_DATE, time() );
		$order->save_meta_data();
	}
}, 5, 2 );
