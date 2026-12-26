<?php
/**
 * دفتر تراکنش‌ها. هر رفتن به درگاه یک ردیف است: سفارش، شناسه‌ی زیبال، مبلغ ریالی همان لحظه، حالت و نتیجه.
 * شماره‌ی کارت خریدار، حتی پوشیده، نگه داشته نمی‌شود.
 *
 * state: open به درگاه رفته و نتیجه نیامده | unknown شاید پول داده شده ولی جواب قطعی نداریم | paid تأییدشده | failed ناموفق یا انصراف
 *        | late بعد از آزاد شدن کالا رسیده و تأیید نشده | wrong مبلغ یا سفارش با تراکنش نمی‌خواند
 */

defined( 'ABSPATH' ) || exit;

const CNZB_DB   = '1';
const CNZB_BUSY = array( 'open', 'unknown' ); // تا این‌ها روشن نشوند، پول تازه‌ای گرفته نمی‌شود و کالا آزاد نمی‌شود.

function cnzb_table(): string {
	return $GLOBALS['wpdb']->prefix . 'cnzb_tx';
}
function cnzb_install(): void {
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . cnzb_table() . " (
		id bigint unsigned NOT NULL AUTO_INCREMENT,
		order_id bigint unsigned NOT NULL,
		track varchar(24) NOT NULL,
		live tinyint NOT NULL DEFAULT 0,
		rials bigint unsigned NOT NULL,
		token char(32) NOT NULL,
		state varchar(10) NOT NULL DEFAULT 'open',
		result smallint NOT NULL DEFAULT 0,
		status smallint NOT NULL DEFAULT 0,
		ref varchar(40) NOT NULL DEFAULT '',
		tries smallint unsigned NOT NULL DEFAULT 0,
		created int unsigned NOT NULL,
		checked int unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		UNIQUE KEY track (live,track),
		KEY order_id (order_id),
		KEY state (state)
	) " . $GLOBALS['wpdb']->get_charset_collate() . ';' );
	// گزینه‌ی پیشنهادی: بار اول، بالای فهرست روش‌های پرداخت می‌نشیند. بعد از آن ترتیب با مدیر است.
	$order = (array) get_option( 'woocommerce_gateway_order', array() );
	if ( ! get_option( 'cnzb_db' ) && ! isset( $order[ CNZB_ID ] ) ) {
		update_option( 'woocommerce_gateway_order', array( CNZB_ID => 0 ) + array_map( fn( $n ) => is_numeric( $n ) ? (int) $n + 1 : $n, $order ) );
	}
	update_option( 'cnzb_db', CNZB_DB, true );
}
add_action( 'plugins_loaded', function () {
	if ( CNZB_DB !== get_option( 'cnzb_db' ) ) {
		cnzb_install();
	}
} );

// phpcs:disable WordPress.DB -- جدول خود افزونه؛ همه‌ی مقدارها آماده‌سازی می‌شوند.
function cnzb_add( int $order_id, string $track, bool $live, int $rials, string $token ): ?object {
	global $wpdb;
	$ok = $wpdb->insert( cnzb_table(), array( 'order_id' => $order_id, 'track' => $track, 'live' => (int) $live, 'rials' => $rials, 'token' => $token, 'created' => time() ) );
	return $ok ? cnzb_tx( (int) $wpdb->insert_id ) : null;
}
function cnzb_tx( int $id ): ?object {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . cnzb_table() . ' WHERE id = %d', $id ) );
}
function cnzb_by_token( string $token ): ?object {
	global $wpdb;
	return preg_match( '/^[0-9a-f]{32}$/', $token ) ? $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . cnzb_table() . ' WHERE token = %s', $token ) ) : null;
}
/** @return object[] تازه‌ترین اول */
function cnzb_of( int $order_id ): array {
	global $wpdb;
	return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . cnzb_table() . ' WHERE order_id = %d ORDER BY id DESC', $order_id ) );
}
function cnzb_busy_tx( int $order_id ): ?object {
	foreach ( cnzb_of( $order_id ) as $tx ) {
		if ( in_array( $tx->state, CNZB_BUSY, true ) ) {
			return $tx;
		}
	}
	return null;
}
function cnzb_set( object $tx, array $to ): object {
	global $wpdb;
	$wpdb->update( cnzb_table(), $to + array( 'checked' => time() ), array( 'id' => $tx->id ) );
	return cnzb_tx( (int) $tx->id );
}
// phpcs:enable
