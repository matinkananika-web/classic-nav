<?php
/**
 * سبد خرید، مشخصات گیرنده، پرداخت و وضعیت سفارش.
 */
defined( 'ABSPATH' ) || exit;

$on_checkout = is_checkout() && ! is_wc_endpoint_url();
$flow        = '';
if ( is_checkout() ) {
	// ووکامرس خودش سفارش، کلید سفارش و روش‌های پرداخت را بررسی می‌کند؛ قالب‌هایش در پوشه‌ی woocommerce است.
	ob_start();
	if ( ! $on_checkout || ! WC()->cart->is_empty() ) {
		echo do_shortcode( '[woocommerce_checkout]' );
	}
	$flow = trim( ob_get_clean() );
} else {
	do_action( 'woocommerce_check_cart_items' );
}
$notices = implode( ' ', array_map( fn( $n ) => wp_strip_all_tags( $n['notice'] ), wc_get_notices( 'error' ) ) );
wc_clear_notices();
WC()->cart->calculate_totals();
get_header();
?>
<main id="main-content" class="checkout" tabindex="-1"><a data-continue-shopping href="<?php echo esc_url( classicnav_shop_url() ); ?>">‹ ادامه خرید از ویترین</a><h1>سبد خرید</h1><section id="basket"><?php echo classicnav_basket(); // phpcs:ignore ?></section><section id="flow"<?php echo $on_checkout && $flow ? ' data-focus' : ''; ?>><?php echo $flow; // phpcs:ignore ?></section><p role="status" id="notice"><?php echo esc_html( $notices ); ?></p></main>
<?php
get_footer();
