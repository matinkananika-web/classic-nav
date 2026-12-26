<?php
/**
 * استان‌ها، شهرها و دفترچه‌ی نشانی اعضا. نشانی فقط وقتی ذخیره می‌شود که خود مشتری هنگام خرید خواسته باشد.
 */

defined( 'ABSPATH' ) || exit;

const CNS_BOOK     = 'cns_addresses';
const CNS_BOOK_MAX = 6;

/** استان‌ها با همان کدهای ووکامرس. */
function cns_states(): array {
	return array( 'EAZ' => 'آذربایجان شرقی', 'WAZ' => 'آذربایجان غربی', 'ADL' => 'اردبیل', 'ESF' => 'اصفهان', 'ABZ' => 'البرز', 'ILM' => 'ایلام', 'BHR' => 'بوشهر', 'THR' => 'تهران', 'CHB' => 'چهارمحال و بختیاری', 'SKH' => 'خراسان جنوبی', 'RKH' => 'خراسان رضوی', 'NKH' => 'خراسان شمالی', 'KHZ' => 'خوزستان', 'ZJN' => 'زنجان', 'SMN' => 'سمنان', 'SBN' => 'سیستان و بلوچستان', 'FRS' => 'فارس', 'GZN' => 'قزوین', 'QHM' => 'قم', 'KRD' => 'کردستان', 'KRN' => 'کرمان', 'KRH' => 'کرمانشاه', 'KBD' => 'کهگیلویه و بویراحمد', 'GLS' => 'گلستان', 'GIL' => 'گیلان', 'LRS' => 'لرستان', 'MZN' => 'مازندران', 'MKZ' => 'مرکزی', 'HRZ' => 'هرمزگان', 'HDN' => 'همدان', 'YZD' => 'یزد' );
}
add_filter( 'woocommerce_states', function ( $states ) {
	$states['IR'] = cns_states();
	return $states;
} );
/** فهرست شهرها جدا و فقط در فرم سفارش بارگذاری می‌شود. */
function cns_cities_url(): string {
	return add_query_arg( 'v', CNS_VERSION, plugins_url( 'assets/cities.json', CNS_FILE ) );
}

/** @return array[] نشانی‌های ذخیره‌شده‌ی یک عضو */
function cns_book( int $user_id ): array {
	$list = $user_id ? get_user_meta( $user_id, CNS_BOOK, true ) : array();
	return is_array( $list ) ? array_values( $list ) : array();
}
function cns_book_line( array $a ): string {
	$state = cns_states()[ $a['state'] ] ?? '';
	return implode( '، ', array_filter( array( $state === $a['city'] ? '' : $state, $a['city'], $a['address'], cns_plaque_text( $a['plaque'], $a['unit'] ) ) ) );
}

add_action( 'woocommerce_checkout_order_processed', function ( $order_id, $data ) {
	$user = get_current_user_id();
	if ( ! $user || empty( $data['cns_save'] ) || empty( $data['billing_city'] ) ) {
		return;
	}
	$other = ! empty( $data['cns_other'] );
	$new   = array(
		'to_first' => $other ? $data['cns_to_first'] : '',
		'to_last'  => $other ? $data['cns_to_last'] : '',
		'to_phone' => $other ? $data['cns_to_phone'] : '',
		'state'    => $data['billing_state'],
		'city'     => $data['billing_city'],
		'address'  => $data['billing_address_1'],
		'plaque'   => $data['billing_plaque'],
		'unit'     => $data['billing_unit'],
		'postcode' => $data['billing_postcode'],
	);
	$new['id'] = substr( md5( implode( '|', $new ) ), 0, 12 );
	$list      = array_values( array_filter( cns_book( $user ), fn( $a ) => $a['id'] !== $new['id'] ) );
	array_unshift( $list, $new );
	update_user_meta( $user, CNS_BOOK, wp_slash( array_slice( $list, 0, CNS_BOOK_MAX ) ) );
}, 10, 2 );

// نشانی سفارش بی‌خبر روی حساب نمی‌نشیند؛ نام حساب فقط اگر خالی باشد پر می‌شود.
add_filter( 'woocommerce_checkout_update_customer_data', '__return_false' );

/* ---- «حساب من › آدرس‌ها» ---- */

add_action( 'woocommerce_account_edit-address_endpoint', function ( $type ) {
	$list = $type ? array() : cns_book( get_current_user_id() );
	if ( ! $list ) {
		return;
	}
	echo '<h2>نشانی‌های ذخیره‌شده</h2><div class="woocommerce-Addresses cn-book">';
	foreach ( $list as $a ) {
		printf(
			'<div class="woocommerce-Address"><p>%s%s</p><p>کد پستی %s</p><form method="post" action="%s"><input type="hidden" name="action" value="cns_book_drop"><input type="hidden" name="id" value="%s">%s<button type="submit" class="button">حذف نشانی</button></form></div>',
			$a['to_first'] ? '<strong>' . esc_html( $a['to_first'] . ' ' . $a['to_last'] ) . '</strong><br>' : '',
			esc_html( cns_book_line( $a ) ),
			esc_html( cns_fa_digits( $a['postcode'] ) ),
			esc_url( admin_url( 'admin-post.php' ) ),
			esc_attr( $a['id'] ),
			wp_nonce_field( 'cns_book_drop', '_wpnonce', true, false ) // phpcs:ignore WordPress.Security.EscapeOutput
		);
	}
	echo '</div>';
}, 5 );
add_action( 'admin_post_cns_book_drop', function () {
	check_admin_referer( 'cns_book_drop' );
	$id   = sanitize_key( $_POST['id'] ?? '' );
	$user = get_current_user_id();
	update_user_meta( $user, CNS_BOOK, wp_slash( array_values( array_filter( cns_book( $user ), fn( $a ) => $a['id'] !== $id ) ) ) );
	wp_safe_redirect( wc_get_account_endpoint_url( 'edit-address' ) );
	exit;
} );

// اطلاعات شخصی: نشانی‌ها در خروجی و پاک کردن حساب هم حساب می‌شوند.
add_filter( 'wp_privacy_personal_data_erasers', function ( $list ) {
	$list['cns-book'] = array(
		'eraser_friendly_name' => 'نشانی‌های ذخیره‌شده',
		'callback'             => function ( $email ) {
			$user = get_user_by( 'email', $email );
			$gone = $user && cns_book( $user->ID ) && delete_user_meta( $user->ID, CNS_BOOK );
			return array( 'items_removed' => (int) $gone, 'items_retained' => false, 'messages' => array(), 'done' => true );
		},
	);
	return $list;
} );
