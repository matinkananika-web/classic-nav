<?php
/**
 * مشخصات گیرنده، مرور و پرداخت. هر دو بخش در همین صفحه‌اند؛ با جاوااسکریپت یکی‌یکی دیده می‌شوند و بدون آن زیر هم.
 *
 * @version 9.4.0
 */
defined( 'ABSPATH' ) || exit;

classicnav_quiet( 'checkout' );
do_action( 'woocommerce_before_checkout_form', $checkout );

if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	printf( '<div class="bag-empty"><h1>مشخصات گیرنده</h1><p>برای ثبت سفارش <a href="%s">وارد حساب خود شوید</a>.</p></div>', esc_url( classicnav_account_url() ) );
	return;
}
$value = fn( $key ) => (string) $checkout->get_value( $key );
/** یک خانه‌ی فرم؛ خطا زیر همان خانه می‌آید. */
$field = function ( string $name, string $label, string $attrs, string $class = '' ) use ( $value ) {
	printf( '<label class="field %1$s"><span>%2$s</span><input name="%3$s" id="%3$s" value="%4$s" aria-describedby="%3$s-error" %5$s><em id="%3$s-error" role="alert"></em></label>', esc_attr( $class ), esc_html( $label ), esc_attr( $name ), esc_attr( $value( $name ) ), $attrs ); // phpcs:ignore WordPress.Security.EscapeOutput
};
$user  = get_current_user_id();
$book  = cns_book( $user );
$state = $value( 'billing_state' );
$state = isset( cns_states()[ $state ] ) ? $state : '';
$other = '' !== $value( 'cns_other' );
?>
<form name="checkout" method="post" class="checkout woocommerce-checkout cn-form" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" novalidate data-cities="<?php echo esc_url( cns_cities_url() ); ?>">
<?php echo cns_once_field(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
<input type="hidden" name="billing_country" id="billing_country" value="IR">
<div class="flow-grid"><div class="flow-main">

<section class="form-step" data-part="who" aria-labelledby="who-title">
	<h1 id="who-title" tabindex="-1">مشخصات گیرنده</h1>
	<?php do_action( 'woocommerce_checkout_before_customer_details' ); do_action( 'woocommerce_before_checkout_billing_form', $checkout ); ?>
	<?php if ( $book ) : ?>
	<fieldset class="book" data-book hidden><legend>نشانی‌های شما</legend>
		<?php foreach ( $book as $i => $a ) : ?>
		<label class="book-card"><input type="radio" name="cns_book" value="<?php echo esc_attr( $a['id'] ); ?>" data-address="<?php echo esc_attr( wp_json_encode( $a, JSON_UNESCAPED_UNICODE ) ); ?>"><span><strong><?php echo esc_html( $a['to_first'] ? $a['to_first'] . ' ' . $a['to_last'] : 'برای خودم' ); ?></strong><?php echo esc_html( cns_book_line( $a ) ); ?></span></label>
		<?php endforeach; ?>
		<label class="book-card"><input type="radio" name="cns_book" value=""><span><strong>نشانی تازه</strong>خانه‌های زیر را خودم پر می‌کنم</span></label>
	</fieldset>
	<?php endif; ?>
	<fieldset class="fields"><legend>سفارش‌دهنده</legend>
		<?php
		$field( 'billing_first_name', 'نام', 'autocomplete="given-name" required maxlength="40"' );
		$field( 'billing_last_name', 'نام خانوادگی', 'autocomplete="family-name" required maxlength="48"' );
		$field( 'billing_phone', 'شماره موبایل', 'autocomplete="tel" inputmode="tel" placeholder="۰۹۱۲…" required maxlength="20"', 'is-wide' );
		?>
		<p class="field-note is-wide">خبرهای سفارش به همین شماره پیامک می‌شود. شماره‌ی ورود به حساب شما عوض نمی‌شود.</p>
		<label class="tick is-wide"><input type="checkbox" name="cns_other" id="cns_other" value="1" <?php checked( $other ); ?>><span>سفارش را برای شخص دیگری می‌فرستم</span></label>
	</fieldset>
	<fieldset class="fields" data-other><legend>تحویل‌گیرنده</legend>
		<?php
		$field( 'cns_to_first', 'نام گیرنده', 'autocomplete="off" maxlength="40"' );
		$field( 'cns_to_last', 'نام خانوادگی گیرنده', 'autocomplete="off" maxlength="48"' );
		$field( 'cns_to_phone', 'موبایل گیرنده', 'autocomplete="off" inputmode="tel" placeholder="۰۹۱۲…" maxlength="20"', 'is-wide' );
		?>
	</fieldset>
	<fieldset class="fields"><legend>نشانی تحویل</legend>
		<label class="field"><span>استان</span><select name="billing_state" id="billing_state" autocomplete="address-level1" required aria-describedby="billing_state-error"><option value="">انتخاب استان</option><?php foreach ( cns_states() as $key => $label ) : ?><option value="<?php echo esc_attr( $key ); ?>" <?php selected( $state, $key ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select><em id="billing_state-error" role="alert"></em></label>
		<?php $field( 'billing_city', 'شهر', 'autocomplete="address-level2" required maxlength="60"' ); ?>
		<label class="field is-wide"><span>نشانی کامل</span><textarea name="billing_address_1" id="billing_address_1" autocomplete="street-address" rows="2" required maxlength="450" placeholder="محله، خیابان، کوچه" aria-describedby="billing_address_1-error"><?php echo esc_textarea( $value( 'billing_address_1' ) ); ?></textarea><em id="billing_address_1-error" role="alert"></em></label>
		<?php
		$field( 'billing_plaque', 'پلاک', 'autocomplete="off" required maxlength="20"' );
		$field( 'billing_unit', 'واحد (اختیاری)', 'autocomplete="off" maxlength="20"' );
		$field( 'billing_postcode', 'کد پستی ۱۰ رقمی', 'autocomplete="postal-code" inputmode="numeric" required maxlength="20"', 'is-wide' );
		?>
		<?php if ( $user ) : ?><label class="tick is-wide"><input type="checkbox" name="cns_save" value="1" <?php checked( '' !== $value( 'cns_save' ) ); ?>><span>این نشانی را برای خریدهای بعدی ذخیره کن</span></label><?php endif; ?>
		<label class="field is-wide"><span>توضیح سفارش (اختیاری)</span><textarea name="order_comments" id="order_comments" rows="2" maxlength="500"><?php echo esc_textarea( $value( 'order_comments' ) ); ?></textarea></label>
	</fieldset>
	<?php
	do_action( 'woocommerce_after_checkout_billing_form', $checkout );
	do_action( 'woocommerce_checkout_billing' );
	do_action( 'woocommerce_checkout_shipping' );
	do_action( 'woocommerce_checkout_after_customer_details' );
	?>
	<div class="flow-next" data-js hidden><button type="button" class="button button-dark" data-to="review">ادامه و مرور سفارش</button><a class="text-link" href="<?php echo esc_url( wc_get_cart_url() ); ?>">بازگشت به سبد</a></div>
</section>

<section class="form-step" data-part="review" aria-labelledby="review-title">
	<h2 id="review-title" class="step-title" tabindex="-1">مرور سفارش</h2>
	<div class="review-block"><div class="review-head"><h3>کالاها</h3><a class="text-link" href="<?php echo esc_url( wc_get_cart_url() ); ?>">ویرایش سبد</a></div><?php echo classicnav_review_list(); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
	<div class="review-block" data-js hidden><div class="review-head"><h3>گیرنده و نشانی</h3><button type="button" class="text-link" data-to="who">ویرایش</button></div><p data-review-who></p><p data-review-where></p><p data-review-note hidden></p></div>
	<div class="review-block"><div class="review-head"><h3>ارسال</h3></div><?php echo classicnav_review_ship(); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
	<div class="review-block"><div class="review-head"><h3>روش پرداخت</h3></div>
	<?php
	do_action( 'woocommerce_checkout_before_order_review_heading' );
	do_action( 'woocommerce_checkout_before_order_review' );
	do_action( 'woocommerce_checkout_order_review' ); // پرداخت و دکمه‌ی ثبت از همین قلاب می‌آید.
	do_action( 'woocommerce_checkout_after_order_review' );
	?>
	</div>
</section>

</div><aside class="flow-side"><div class="flow-sum"><h2>خلاصه‌ی سفارش</h2><?php echo classicnav_sum_list(), classicnav_totals(); // phpcs:ignore WordPress.Security.EscapeOutput ?></div></aside></div>
</form>
<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
