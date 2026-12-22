<?php
/**
 * موجودی: تک‌نسخه‌ای یا چندعددی، بدون فروش بیشتر از موجودی.
 */

defined( 'ABSPATH' ) || exit;

const CNS_STOCK_CONFIRMED = '_cn_stock_confirmed'; // آیا مدیر تعداد را تأیید کرده است؟
const CNS_MULTI           = '_cn_multi';           // آیا یک خریدار می‌تواند بیش از یک عدد بخرد؟

// پیش‌فرض سایت: از هر نمونه یک عدد در هر سفارش. مدیر می‌تواند برای هر کالا بازش کند.
add_filter( 'woocommerce_is_sold_individually', fn( $one, $product ) => 'yes' !== $product->get_meta( CNS_MULTI ), 10, 2 );

// پیش‌فروش و سفارش بیشتر از موجودی هیچ‌وقت مجاز نیست.
add_filter( 'woocommerce_product_backorders_allowed', '__return_false', 999 );
add_filter( 'woocommerce_product_get_backorders', fn() => 'no', 999 );

// قفل کوتاه موجودی هنگام ثبت سفارش نباید خاموش شود، وگرنه دو نفر هم‌زمان یک قطعه را می‌خرند.
add_filter( 'woocommerce_order_hold_stock_minutes', fn( $minutes ) => max( 10, (int) $minutes ), 999 );

/** سفارشی که مدیر دستی می‌سازد هم بیشتر از موجودی نمی‌شود. */
add_filter( 'woocommerce_ajax_add_order_item_validation', function ( WP_Error $errors, $product, $order, $qty ) {
	if ( CNS_SOLD === cns_status( $product ) || ( $product->managing_stock() && $qty > $product->get_stock_quantity() ) ) {
		$errors->add( 'cns_stock', 'از «' . $product->get_name() . '» به این تعداد موجود نیست.' );
	}
	return $errors;
}, 10, 4 );
