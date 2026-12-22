<?php
/**
 * فیلدهای اختصاصی کالا: دوره، شاه، سال، سریال، نوع، کشور، عکس‌ها، قصه و منبع‌ها.
 * مشخصات فنی (جنس، وزن، کاتالوگ و…) در بخش «ویژگی‌ها»ی خود ووکامرس وارد می‌شوند.
 */

defined( 'ABSPATH' ) || exit;

function classicnav_product_fields() {
	return array(
		'_cn_era'         => array( 'دوره', 'مثل پهلوی اول، قاجار، جمهوری اسلامی' ),
		'_cn_ruler'       => array( 'شاه', 'اختیاری' ),
		'_cn_year'        => array( 'سال', 'مثل ۱۳۰۸ شمسی' ),
		'_cn_serial'      => array( 'سریال', 'فقط برای اسکناس' ),
		'_cn_type'        => array( 'نوع', 'مثل سکه‌ی نقره؛ خالی بماند، نام دسته نوشته می‌شود.' ),
		'_cn_country'     => array( 'کشور', 'خالی بماند، ایران نوشته می‌شود.' ),
		'_cn_photo_labels' => array( 'نام عکس‌ها', 'به ترتیب عکس محصول و گالری، با | جدا کنید. خالی بماند: رو | پشت' ),
		'_cn_photo_note'  => array( 'توضیح عکس‌ها', 'اختیاری؛ زیر مشخصات نوشته می‌شود.' ),
		'_cn_story_title' => array( 'عنوان قصه', 'متن قصه همان «توضیحات» کالاست.' ),
	);
}

add_action( 'woocommerce_product_options_general_product_data', function () {
	echo '<div class="options_group">';
	foreach ( classicnav_product_fields() as $key => [ $label, $help ] ) {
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
	woocommerce_wp_checkbox( array(
		'id'          => '_cn_inquiry',
		'label'       => 'فقط استعلام',
		'description' => 'قیمت دیده شود ولی خرید آنلاین نداشته باشد',
	) );
	echo '</div>';
} );

add_action( 'woocommerce_admin_process_product_object', function ( WC_Product $product ) {
	foreach ( array_keys( classicnav_product_fields() ) as $key ) {
		if ( isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- ووکامرس nonce را پیش‌تر بررسی کرده است.
			$product->update_meta_data( $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
	}
	// phpcs:disable WordPress.Security.NonceVerification
	if ( isset( $_POST['_cn_sources'] ) ) {
		$product->update_meta_data( '_cn_sources', sanitize_textarea_field( wp_unslash( $_POST['_cn_sources'] ) ) );
		$product->update_meta_data( '_cn_inquiry', isset( $_POST['_cn_inquiry'] ) ? 'yes' : 'no' );
	}
	// phpcs:enable
} );
