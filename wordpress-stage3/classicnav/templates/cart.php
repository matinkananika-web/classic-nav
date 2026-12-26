<?php
/**
 * سبد خرید، مشخصات گیرنده و مرور، و صفحه‌ی سفارش.
 */
defined( 'ABSPATH' ) || exit;

$flow = '';
$step = 1;
if ( ! classicnav_shop_ready() ) {
	$flow = '<div class="bag-empty"><h1>خرید چند دقیقه‌ی دیگر</h1><p>فروشگاه در حال به‌روزرسانی است. سبد شما سر جایش می‌ماند.</p></div>';
} elseif ( is_checkout() && ( is_wc_endpoint_url() || ! WC()->cart->is_empty() ) ) {
	// ووکامرس خودش سفارش، کلید سفارش و روش‌های پرداخت را بررسی می‌کند؛ قالب‌هایش در پوشه‌ی woocommerce است.
	if ( ! is_wc_endpoint_url() ) {
		$step   = 2;
		$alerts = classicnav_alerts_html( classicnav_bag_alerts() );
		WC()->cart->calculate_totals();
	}
	ob_start();
	echo do_shortcode( '[woocommerce_checkout]' );
	$flow = trim( ob_get_clean() );
	if ( 2 === $step ) {
		$flow = classicnav_steps( 2 ) . '<div data-alerts>' . $alerts . '</div>' . $flow;
	}
} else {
	do_action( 'woocommerce_check_cart_items' );
	WC()->cart->calculate_totals();
	$flow = classicnav_steps( 1 ) . '<div id="basket">' . classicnav_basket() . '</div>';
}
wc_clear_notices();
get_header();
?>
<main id="main-content" class="cn-flow" tabindex="-1"><?php echo $flow; // phpcs:ignore WordPress.Security.EscapeOutput ?><p role="status" id="notice" class="flow-toast" hidden></p></main>
<?php
get_footer();
