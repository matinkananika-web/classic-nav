<?php
/**
 * فیلدهای کالا در پنل مدیریت: وضعیت، تأیید تعداد، و شناسنامه (دوره، شاه، سال، سریال، نوع، کشور، عکس‌ها، قصه و منبع‌ها).
 * مشخصات فنی (جنس، وزن، کاتالوگ و…) در بخش «ویژگی‌ها»ی خود ووکامرس وارد می‌شوند.
 */

defined( 'ABSPATH' ) || exit;

function cns_product_fields(): array {
	return array(
		'_cn_era'          => array( 'دوره', 'مثل پهلوی اول، قاجار، جمهوری اسلامی' ),
		'_cn_ruler'        => array( 'شاه', 'اختیاری' ),
		'_cn_year'         => array( 'سال', 'مثل ۱۳۰۸ شمسی' ),
		'_cn_serial'       => array( 'سریال', 'فقط برای اسکناس. همان‌طور که نوشته شده ذخیره می‌شود؛ صفرهای اول حذف نمی‌شوند.' ),
		'_cn_type'         => array( 'نوع', 'مثل سکه‌ی نقره؛ خالی بماند، نام دسته نوشته می‌شود.' ),
		'_cn_country'      => array( 'کشور', 'خالی بماند، ایران نوشته می‌شود.' ),
		'_cn_photo_labels' => array( 'نام عکس‌ها', 'به ترتیب عکس محصول و گالری، با | جدا کنید. خالی بماند: رو | پشت' ),
		'_cn_photo_note'   => array( 'توضیح عکس‌ها', 'اختیاری؛ زیر مشخصات نوشته می‌شود.' ),
		'_cn_story_title'  => array( 'عنوان قصه', 'متن قصه همان «توضیحات» کالاست.' ),
	);
}

add_action( 'woocommerce_product_options_general_product_data', function () {
	global $product_object;
	echo '<div class="options_group">';
	woocommerce_wp_select( array(
		'id'          => CNS_STATUS,
		'label'       => 'وضعیت کالا',
		'value'       => $product_object ? cns_status( $product_object ) : CNS_INQUIRY,
		'options'     => cns_statuses(),
		'description' => 'فقط «موجود و قابل خرید» به سبد می‌رود. بعد از فروش آخرین عدد، خودکار «فروخته‌شده» می‌شود و صفحه و قصه‌اش می‌ماند.',
		'desc_tip'    => true,
	) );
	foreach ( cns_product_fields() as $key => [ $label, $help ] ) {
		woocommerce_wp_text_input( array(
			'id'          => $key,
			'label'       => $label,
			'description' => $help,
			'desc_tip'    => true,
		) );
	}
	woocommerce_wp_textarea_input( array(
		'id'          => '_cn_sources',
		'label'       => 'منبع‌های قصه',
		'description' => 'هر خط یک منبع: عنوان | نشانی',
		'desc_tip'    => true,
	) );
	echo '</div>';
} );

add_action( 'woocommerce_product_options_stock_fields', function () {
	woocommerce_wp_checkbox( array(
		'id'          => CNS_STOCK_CONFIRMED,
		'label'       => 'تعداد تأیید شده',
		'description' => 'تعداد بالا را شمرده‌ام و درست است',
	) );
} );
add_action( 'woocommerce_product_options_inventory_product_data', function () {
	// جای گزینه‌ی «تک‌فروشی» خود ووکامرس را می‌گیرد.
	echo '<style>._sold_individually_field{display:none!important}</style><div class="options_group">';
	woocommerce_wp_checkbox( array(
		'id'          => CNS_MULTI,
		'label'       => 'چند عدد در یک سفارش',
		'description' => 'یک خریدار بتواند بیش از یک عدد بخرد (خاموش: هر سفارش یک عدد)',
	) );
	echo '</div>';
} );

// phpcs:disable WordPress.Security.NonceVerification -- ووکامرس nonce و دسترسی را پیش از این قلاب بررسی کرده است.
add_action( 'woocommerce_admin_process_product_object', function ( WC_Product $product ) {
	if ( ! isset( $_POST[ CNS_STATUS ] ) ) {
		return;
	}
	foreach ( array_keys( cns_product_fields() ) as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			$product->update_meta_data( $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
		}
	}
	if ( isset( $_POST['_cn_sources'] ) ) {
		$product->update_meta_data( '_cn_sources', sanitize_textarea_field( wp_unslash( $_POST['_cn_sources'] ) ) );
	}
	$product->update_meta_data( CNS_STOCK_CONFIRMED, isset( $_POST[ CNS_STOCK_CONFIRMED ] ) ? 'yes' : 'no' );
	$product->update_meta_data( CNS_MULTI, isset( $_POST[ CNS_MULTI ] ) ? 'yes' : 'no' );

	$wanted = sanitize_key( wp_unslash( $_POST[ CNS_STATUS ] ) );
	cns_set_status( $product, $wanted );
	cns_normalize( $product );
	$got = $product->get_meta( CNS_STATUS );
	if ( $got !== $wanted ) {
		$why = array(
			CNS_NOPRICE => 'قیمت خالی است.',
			CNS_SOLD    => 'تعداد موجودی صفر است. برای برگشتن به ویترین، در بخش «موجودی» تعداد را بیشتر از صفر بگذارید.',
			CNS_INQUIRY => 'قیمت گذاشته شد. اگر می‌خواهید آنلاین فروخته شود، وضعیت را «موجود و قابل خرید» کنید.',
		);
		set_transient( 'cns_note_' . get_current_user_id(), sprintf( 'وضعیت این کالا «%s» شد: %s', cns_statuses()[ $got ], $why[ $got ] ?? 'موجودی دوباره گذاشته شد.' ), 60 );
	}
}, 30 );
// phpcs:enable

add_action( 'admin_notices', function () {
	$key  = 'cns_note_' . get_current_user_id();
	$note = get_transient( $key );
	if ( $note ) {
		delete_transient( $key );
		printf( '<div class="notice notice-warning"><p>%s</p></div>', esc_html( $note ) );
	}
} );
