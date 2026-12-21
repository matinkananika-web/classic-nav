<?php
/**
 * فیلدهای اختصاصی کالا: دوره، شاه، سال، سریال و عنوان قصه.
 * مشخصات فنی (جنس، وزن، کاتالوگ و…) در بخش «ویژگی‌ها»ی خود ووکامرس وارد می‌شوند.
 */

defined( 'ABSPATH' ) || exit;

function classicnav_product_fields() {
	return array(
		'_cn_era'         => array( 'دوره', 'مثل پهلوی اول، قاجار، جمهوری اسلامی' ),
		'_cn_ruler'       => array( 'شاه', 'اختیاری' ),
		'_cn_year'        => array( 'سال', 'مثل ۱۳۰۸ شمسی' ),
		'_cn_serial'      => array( 'سریال', 'فقط برای اسکناس' ),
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
	echo '</div>';
} );

add_action( 'woocommerce_admin_process_product_object', function ( WC_Product $product ) {
	foreach ( array_keys( classicnav_product_fields() ) as $key ) {
		if ( isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- ووکامرس nonce را پیش‌تر بررسی کرده است.
			$product->update_meta_data( $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
	}
} );

/** ردیف‌های «شناسنامه‌ی کالا». */
function classicnav_spec_rows( WC_Product $product ) {
	$rows = array();
	foreach ( array( '_cn_era' => 'دوره', '_cn_ruler' => 'شاه', '_cn_year' => 'سال', '_cn_serial' => 'سریال' ) as $key => $label ) {
		$value = $product->get_meta( $key );
		if ( $value ) {
			$rows[ $label ] = $value;
		}
	}
	foreach ( $product->get_attributes() as $attribute ) {
		if ( ! $attribute->get_visible() ) {
			continue;
		}
		$name  = wc_attribute_label( $attribute->get_name(), $product );
		$value = $attribute->is_taxonomy()
			? implode( '، ', wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) ) )
			: implode( '، ', $attribute->get_options() );
		if ( $value ) {
			$rows[ $name ] = $value;
		}
	}
	return $rows;
}
