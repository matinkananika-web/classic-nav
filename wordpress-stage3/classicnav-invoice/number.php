<?php
/**
 * مشخصات فروشنده و شماره‌ی فاکتور. شماره فقط بعد از تأیید واقعی پرداخت داده می‌شود، یک بار و پشت سر هم.
 */

defined( 'ABSPATH' ) || exit;

/** خانه‌های فروشنده. خالی‌ها در فاکتور نشان داده نمی‌شوند و چیزی به‌جای مدیر نوشته نمی‌شود. */
function cnf_fields(): array {
	return array(
		'name'     => array( 'نام فروشنده', 'نام فروشگاه، شخص یا شرکت' ),
		'phone'    => array( 'تلفن', '' ),
		'address'  => array( 'نشانی', '' ),
		'postcode' => array( 'کد پستی', '' ),
		'national' => array( 'کد ملی یا شناسه‌ی ملی', '' ),
		'economic' => array( 'شماره‌ی اقتصادی', '' ),
		'prefix'   => array( 'پیشوند شماره‌ی فاکتور', 'مثلاً CN. خالی هم می‌شود.' ),
		'note'     => array( 'نوشته‌ی پایین فاکتور', 'فقط چیزی را بنویسید که فروشگاه واقعاً به آن پایبند است.' ),
	);
}
function cnf_options(): array {
	return array_merge( array_fill_keys( array_keys( cnf_fields() ), '' ), array( 'name' => get_bloginfo( 'name' ) ), array_filter( (array) get_option( CNF_OPTION, array() ), 'is_string' ) );
}

/** شماره‌ی بعدی؛ خود پایگاه داده یکی اضافه می‌کند تا دو سفارش هم‌زمان یک شماره نگیرند. */
function cnf_next(): int {
	global $wpdb;
	add_option( 'cnf_last', '0', '', false );
	$wpdb->query( "UPDATE {$wpdb->options} SET option_value = LAST_INSERT_ID( option_value + 1 ) WHERE option_name = 'cnf_last'" ); // phpcs:ignore WordPress.DB
	$next = (int) $wpdb->get_var( 'SELECT LAST_INSERT_ID()' ); // phpcs:ignore WordPress.DB
	wp_cache_delete( 'cnf_last', 'options' );
	return $next;
}

/** پرداخت این سفارش واقعاً تأیید شده و هنوز پابرجاست؟ */
function cnf_paid( WC_Order $order ): bool {
	return $order->has_status( wc_get_is_paid_statuses() ) && ( cns_paid_info( $order ) || $order->get_date_paid() );
}
function cnf_test( WC_Order $order ): bool {
	return (bool) $order->get_meta( '_cnzb_test' );
}

/** کد و سریال کالاها، همان‌طور که در لحظه‌ی صدور بوده. @return array[] شناسه‌ی ردیف => [کد، سریال] */
function cnf_codes( WC_Order $order ): array {
	$out = array();
	foreach ( $order->get_items() as $id => $line ) {
		$product    = $line->get_product();
		$out[ $id ] = array( $product ? strtoupper( (string) $product->get_sku() ) : '', $product ? trim( (string) $product->get_meta( '_cn_serial' ) ) : '' );
	}
	return $out;
}

/** صدور فاکتور: شماره، تاریخ و مشخصات فروشنده ثابت می‌ماند، حتی اگر تنظیمات بعداً عوض شود. */
function cnf_issue( WC_Order $order ): ?array {
	$data = $order->get_meta( CNF_DATA );
	if ( is_array( $data ) || ! cnf_paid( $order ) ) {
		return is_array( $data ) ? $data : null;
	}
	$fresh = cns_lock_order( $order->get_id() );
	$data  = $fresh ? $fresh->get_meta( CNF_DATA ) : null;
	if ( $fresh && ! is_array( $data ) ) {
		$seller = cnf_options();
		$year   = cns_jalali_parts( time() )[0];
		$no     = cnf_test( $fresh ) ? 'TEST-' . $fresh->get_id() : ( '' !== $seller['prefix'] ? $seller['prefix'] . '-' : '' ) . $year . '-' . str_pad( (string) cnf_next(), 4, '0', STR_PAD_LEFT );
		$data   = array( 'no' => $no, 't' => time(), 'seller' => $seller, 'codes' => cnf_codes( $fresh ) );
		$fresh->update_meta_data( CNF_DATA, $data );
		$fresh->save_meta_data();
		$fresh->add_order_note( 'فاکتور ' . $no . ' صادر شد.' );
	}
	cns_unlock_order( $order->get_id() );
	return is_array( $data ) ? $data : null;
}
add_action( 'woocommerce_order_status_changed', function ( $id, $from, $to, WC_Order $order ) {
	if ( in_array( $to, wc_get_is_paid_statuses(), true ) ) {
		cnf_issue( $order );
	}
}, 15, 4 );

/* ---- تنظیمات ---- */

add_action( 'admin_menu', function () {
	add_submenu_page( 'woocommerce', 'فاکتور', 'فاکتور', 'manage_options', 'cnf', 'cnf_page' );
}, 63 );
add_filter( 'option_page_capability_cnf', fn() => 'manage_options' );
add_action( 'admin_init', function () {
	register_setting( 'cnf', CNF_OPTION, array(
		'type'              => 'array',
		'sanitize_callback' => function ( $in ) {
			$out = array();
			foreach ( cnf_fields() as $key => $x ) {
				$out[ $key ] = mb_substr( sanitize_textarea_field( is_string( $in[ $key ] ?? null ) ? $in[ $key ] : '' ), 0, 'note' === $key || 'address' === $key ? 400 : 80 );
			}
			$out['prefix'] = preg_replace( '/[^A-Za-z0-9]/', '', $out['prefix'] );
			return $out;
		},
	) );
} );
function cnf_page(): void {
	$now = cnf_options();
	?>
	<div class="wrap" dir="rtl"><h1>فاکتور</h1><?php settings_errors(); ?>
	<p>این مشخصات در فاکتورهایی می‌آید که از این به بعد صادر می‌شوند؛ فاکتورهای قبلی عوض نمی‌شوند. هر خانه‌ای که خالی باشد در فاکتور نوشته نمی‌شود. شماره‌ی فاکتور فقط بعد از تأیید پرداخت داده می‌شود و تا آن موقع سند «پیش‌فاکتور، پرداخت‌نشده» است.</p>
	<form method="post" action="options.php"><?php settings_fields( 'cnf' ); ?>
	<table class="form-table" role="presentation">
	<?php foreach ( cnf_fields() as $key => [ $label, $help ] ) : $id = 'cnf-' . $key; ?>
		<tr><th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th><td>
		<?php if ( 'note' === $key || 'address' === $key ) : ?><textarea class="large-text" rows="2" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( CNF_OPTION . "[$key]" ); ?>"><?php echo esc_textarea( $now[ $key ] ); ?></textarea>
		<?php else : ?><input type="text" class="regular-text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( CNF_OPTION . "[$key]" ); ?>" value="<?php echo esc_attr( $now[ $key ] ); ?>"><?php endif; ?>
		<?php echo $help ? '<p class="description">' . esc_html( $help ) . '</p>' : ''; ?></td></tr>
	<?php endforeach; ?>
	</table><?php submit_button( 'ذخیره' ); ?></form></div>
	<?php
}
