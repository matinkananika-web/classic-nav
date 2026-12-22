<?php
/**
 * تنظیم‌های ویترین و موجودی کالای تک.
 */

defined( 'ABSPATH' ) || exit;

/**
 * هر قطعه تک است: کالای موجودی که «مدیریت موجودی» ندارد، موقع ذخیره موجودی ۱ می‌گیرد
 * تا بعد از فروش خودکار از ویترین برداشته شود. اگر چند عدد دارید، تعداد را در بخش «موجودی» بنویسید.
 */
add_action( 'woocommerce_admin_process_product_object', function ( WC_Product $product ) {
	if ( $product->is_type( 'simple' ) && ! $product->get_manage_stock() && 'instock' === $product->get_stock_status() ) {
		$product->set_manage_stock( true );
		$product->set_stock_quantity( 1 );
	}
}, 20 );

// هر کالا تک است: از هر نمونه یک عدد در هر سفارش.
add_filter( 'woocommerce_is_sold_individually', '__return_true' );

// کالایی که «فقط استعلام» است با نشانی دستی هم به سبد نمی‌رود.
add_filter( 'woocommerce_is_purchasable', fn( $ok, $product ) => $ok && 'yes' !== $product->get_meta( '_cn_inquiry' ), 10, 2 );

// همه‌ی کالاها در یک صفحه‌اند و فیلترها همان‌جا، بدون بارگذاری دوباره، کار می‌کنند.
add_filter( 'loop_shop_per_page', fn() => -1 );

/** رقم‌های فارسی و عربی را لاتین می‌کند. */
function classicnav_en_digits( $text ) {
	$en   = range( 0, 9 );
	$text = str_replace( array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ), $en, (string) $text );
	return str_replace( array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' ), $en, $text );
}

/** متن جست‌وجوی هر کارت؛ همان یک‌دست‌سازی theme.js. */
function classicnav_search_text( array $item ) {
	$text = implode( ' ', array( $item['name'], $item['ruler'], $item['era'], $item['year'], $item['serial'], $item['type'], $item['description'], $item['id'] ) );
	$text = classicnav_en_digits( mb_strtolower( $text ) );
	return strtr( preg_replace( '/[٬,\x{200C}\s]/u', '', $text ), array( 'ي' => 'ی', 'ك' => 'ک' ) );
}
