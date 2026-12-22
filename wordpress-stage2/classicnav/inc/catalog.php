<?php
/**
 * پیوند قالب با افزونه‌ی «هسته‌ی فروشگاه» و تنظیم‌های نمایشی ویترین.
 * قانون‌های فروش (وضعیت کالا، محدودیت خرید، موجودی) در افزونه است، نه در قالب.
 */

defined( 'ABSPATH' ) || exit;

/** اگر افزونه خاموش باشد، نمی‌دانیم کدام کالا استعلامی است؛ پس تا روشن شدنش هیچ کالایی فروخته نمی‌شود. */
if ( ! function_exists( 'cns_status' ) ) {
	add_filter( 'woocommerce_is_purchasable', '__return_false', 999 );
	add_action( 'admin_notices', function () {
		echo '<div class="notice notice-error"><p>افزونه‌ی «هسته‌ی فروشگاه (کلاسیک ناو)» فعال نیست. تا فعال نشود، هیچ کالایی قابل خرید نیست.</p></div>';
	} );
}

/** وضعیت کالا برای نمایش: buyable، inquiry، noprice یا sold. */
function classicnav_status( WC_Product $product ): string {
	if ( function_exists( 'cns_status' ) ) {
		return cns_status( $product );
	}
	return $product->is_in_stock() ? 'inquiry' : 'sold';
}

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
