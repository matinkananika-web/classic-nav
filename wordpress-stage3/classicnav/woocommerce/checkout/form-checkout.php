<?php
/**
 * مشخصات گیرنده؛ همان فرم سایت.
 *
 * @version 9.4.0
 */
defined( 'ABSPATH' ) || exit;

classicnav_quiet( 'checkout' );
do_action( 'woocommerce_before_checkout_form', $checkout );

if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	printf( '<p>برای ثبت سفارش <a href="%s">وارد حساب خود شوید</a>.</p>', esc_url( classicnav_account_url() ) );
	return;
}
$value = fn( $key ) => esc_attr( (string) $checkout->get_value( $key ) );
?>
<h2>مشخصات گیرنده</h2><form name="checkout" method="post" class="checkout woocommerce-checkout" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data"><?php do_action( 'woocommerce_checkout_before_customer_details' ); do_action( 'woocommerce_before_checkout_billing_form', $checkout ); ?>
 <label>نام<input name="billing_first_name" id="billing_first_name" autocomplete="given-name" required maxlength="40" value="<?php echo $value( 'billing_first_name' ); // phpcs:ignore ?>"></label>
 <label>نام خانوادگی<input name="billing_last_name" id="billing_last_name" autocomplete="family-name" required maxlength="48" value="<?php echo $value( 'billing_last_name' ); // phpcs:ignore ?>"></label>
 <label>استان، شهر، نشانی کامل و پلاک<textarea name="billing_address_1" id="billing_address_1" autocomplete="street-address" required minlength="12" maxlength="450"><?php echo esc_textarea( (string) $checkout->get_value( 'billing_address_1' ) ); ?></textarea></label>
 <label>کد پستی ۱۰ رقمی<input name="billing_postcode" id="billing_postcode" autocomplete="postal-code" inputmode="numeric" required value="<?php echo $value( 'billing_postcode' ); // phpcs:ignore ?>"></label>
 <label>شماره موبایل<input name="billing_phone" id="billing_phone" autocomplete="tel" inputmode="tel" placeholder="۰۹۱۲…" required value="<?php echo $value( 'billing_phone' ); // phpcs:ignore ?>"></label>
 <input type="hidden" name="billing_country" id="billing_country" value="IR">
 <?php
	do_action( 'woocommerce_after_checkout_billing_form', $checkout );
	do_action( 'woocommerce_checkout_billing' );
	do_action( 'woocommerce_checkout_shipping' );
	do_action( 'woocommerce_checkout_after_customer_details' );
	do_action( 'woocommerce_checkout_before_order_review_heading' );
	do_action( 'woocommerce_checkout_before_order_review' );
	do_action( 'woocommerce_checkout_order_review' ); // پرداخت و دکمه‌ی ثبت از همین قلاب می‌آید.
	do_action( 'woocommerce_checkout_after_order_review' );
	?></form><?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
