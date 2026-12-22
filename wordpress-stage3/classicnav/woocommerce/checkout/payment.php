<?php
/**
 * روش پرداخت و دکمه‌ی ثبت. با یک روش پرداخت چیزی برای انتخاب نشان داده نمی‌شود.
 *
 * @version 11.4.0
 */
defined( 'ABSPATH' ) || exit;

if ( ! wp_doing_ajax() ) {
	do_action( 'woocommerce_review_order_before_payment' );
}
$gateways = WC()->cart->needs_payment() ? $available_gateways : array();
?>
<div id="payment" class="woocommerce-checkout-payment"><?php if ( count( $gateways ) === 1 ) : $gateway = reset( $gateways ); ?><input id="payment_method_<?php echo esc_attr( $gateway->id ); ?>" type="radio" class="input-radio" name="payment_method" value="<?php echo esc_attr( $gateway->id ); ?>" checked hidden><?php elseif ( $gateways ) : ?><fieldset class="pay-ways"><legend>روش پرداخت</legend><?php foreach ( $gateways as $gateway ) : ?><label><input id="payment_method_<?php echo esc_attr( $gateway->id ); ?>" type="radio" class="input-radio" name="payment_method" value="<?php echo esc_attr( $gateway->id ); ?>" <?php checked( $gateway->chosen, true ); ?>> <?php echo esc_html( $gateway->get_title() ); ?></label><?php endforeach; ?></fieldset><?php endif; ?>
<p id="warn" role="status"><?php echo WC()->cart->needs_payment() && ! $gateways ? 'هنوز روش پرداختی فعال نشده است. برای خرید با ما تماس بگیرید.' : 'با ادامه، سفارش و اطلاعات گیرنده برای ارسال در فروشگاه ثبت می‌شود.'; ?></p><?php do_action( 'woocommerce_review_order_before_submit' ); ?><?php echo apply_filters( 'woocommerce_order_button_html', '<button type="submit" name="woocommerce_checkout_place_order" id="place_order" value="' . esc_attr( $order_button_text ) . '" data-value="' . esc_attr( $order_button_text ) . '">' . esc_html( $order_button_text ) . '</button>' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php do_action( 'woocommerce_review_order_after_submit' ); ?><?php wp_nonce_field( 'woocommerce-process_checkout', 'woocommerce-process-checkout-nonce' ); ?></div>
<?php
if ( ! wp_doing_ajax() ) {
	do_action( 'woocommerce_review_order_after_payment' );
}
