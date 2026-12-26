<?php
/**
 * روش پرداخت و دکمه‌ی ثبت.
 *
 * @version 11.4.0
 */
defined( 'ABSPATH' ) || exit;

if ( ! wp_doing_ajax() ) {
	do_action( 'woocommerce_review_order_before_payment' );
}
$gateways = WC()->cart->needs_payment() ? $available_gateways : array();
$chosen   = current( array_filter( $gateways, fn( $g ) => $g->chosen ) ) ?: reset( $gateways );
$text     = $chosen ? classicnav_pay_button( $chosen->id ) : $order_button_text;
?>
<div id="payment" class="woocommerce-checkout-payment"><div class="pay-ways" role="radiogroup" aria-label="روش پرداخت"><?php foreach ( $gateways as $gateway ) : ?><label class="pay-way"><input id="payment_method_<?php echo esc_attr( $gateway->id ); ?>" type="radio" class="input-radio" name="payment_method" value="<?php echo esc_attr( $gateway->id ); ?>" data-order_button_text="<?php echo esc_attr( classicnav_pay_button( $gateway->id ) ); ?>" <?php checked( $gateway === $chosen ); ?>><span><strong><?php echo esc_html( $gateway->get_title() ); ?><?php if ( 'cnzb' === $gateway->id && count( $gateways ) > 1 ) : ?><small>پیشنهاد ما</small><?php endif; ?></strong><?php echo esc_html( wp_strip_all_tags( $gateway->get_description() ) ); ?></span></label><?php endforeach; ?></div>
<p class="pay-final"><span>مبلغ نهایی</span><strong><?php echo esc_html( classicnav_money( WC()->cart->get_total( 'edit' ) ) ); ?></strong></p><p id="warn" role="alert"><?php echo WC()->cart->needs_payment() && ! $gateways ? 'هنوز روش پرداختی فعال نشده است. برای خرید با ما تماس بگیرید.' : ''; ?></p><?php do_action( 'woocommerce_review_order_before_submit' ); ?><div class="flow-next"><?php echo apply_filters( 'woocommerce_order_button_html', '<button type="submit" class="button button-dark" name="woocommerce_checkout_place_order" id="place_order" value="' . esc_attr( $text ) . '" data-value="' . esc_attr( $text ) . '">' . esc_html( $text ) . '</button>' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div><p class="flow-note">با ثبت سفارش، اطلاعات گیرنده برای ارسال در فروشگاه ثبت می‌شود و کالا تا پایان مهلت پرداخت برای شما کنار گذاشته می‌شود.</p><?php do_action( 'woocommerce_review_order_after_submit' ); ?><?php wp_nonce_field( 'woocommerce-process_checkout', 'woocommerce-process-checkout-nonce' ); ?></div>
<?php
if ( ! wp_doing_ajax() ) {
	do_action( 'woocommerce_review_order_after_payment' );
}
