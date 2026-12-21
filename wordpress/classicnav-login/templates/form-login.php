<?php
/**
 * فرم ورود و ثبت‌نام با کد، به‌جای myaccount/form-login.php ووکامرس.
 */

defined( 'ABSPATH' ) || exit;

$phone_on = cnl_phone_ready();
$email_on = cnl_email_ready();
$first    = $phone_on ? 'phone' : 'email';
$redirect = isset( $_GET['redirect_to'] ) ? esc_url( wp_unslash( $_GET['redirect_to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

do_action( 'woocommerce_before_customer_login_form' );
?>
<section class="cnl" data-cnl data-redirect="<?php echo esc_attr( $redirect ); ?>" aria-labelledby="cnl-title">
	<div class="cnl-card">
		<h1 id="cnl-title">ورود یا ثبت‌نام</h1>
		<p class="cnl-intro">با <?php echo $phone_on && $email_on ? 'شماره‌ی موبایل یا ایمیل' : ( $phone_on ? 'شماره‌ی موبایل' : 'ایمیل' ); ?> وارد شوید. اگر بار اول است، حسابتان همین‌جا ساخته می‌شود.</p>

		<?php if ( $phone_on && $email_on ) : ?>
			<div class="cnl-tabs" role="tablist" aria-label="روش ورود" data-on="phone">
				<button type="button" role="tab" id="cnl-tab-phone" aria-selected="true" aria-controls="cnl-send" data-method="phone">شماره‌ی موبایل</button>
				<button type="button" role="tab" id="cnl-tab-email" aria-selected="false" aria-controls="cnl-send" data-method="email" tabindex="-1">ایمیل</button>
				<i class="cnl-tabs-ink" aria-hidden="true"></i>
			</div>
		<?php endif; ?>

		<form id="cnl-send" class="cnl-form" data-send data-method="<?php echo esc_attr( $first ); ?>" novalidate <?php echo $phone_on && $email_on ? 'role="tabpanel" aria-labelledby="cnl-tab-phone"' : ''; ?>>
			<?php if ( $phone_on ) : ?>
				<label class="cnl-field" data-field="phone">
					<span>شماره‌ی موبایل</span>
					<span class="cnl-input"><input name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="۰۹۱۲ ۳۴۵ ۶۷۸۹" dir="ltr"></span>
				</label>
			<?php endif; ?>
			<?php if ( $email_on ) : ?>
				<label class="cnl-field" data-field="email" <?php echo $phone_on ? 'hidden' : ''; ?>>
					<span>ایمیل</span>
					<span class="cnl-input"><input name="email" type="email" inputmode="email" autocomplete="email" placeholder="name@example.com" dir="ltr"></span>
				</label>
			<?php endif; ?>
			<button class="button button-dark cnl-submit" type="submit">فرستادن کد ورود</button>
		</form>

		<form class="cnl-form" data-verify novalidate hidden>
			<p class="cnl-sent">کد ۶ رقمی برای <bdi dir="ltr" data-sent-to></bdi> فرستاده شد.</p>
			<label class="cnl-field">
				<span>کد ورود</span>
				<span class="cnl-input"><input name="code" class="cnl-code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="––––––" dir="ltr"></span>
			</label>
			<button class="button button-dark cnl-submit" type="submit">ورود</button>
			<div class="cnl-again"><button type="button" data-change>تغییر <?php echo $phone_on && $email_on ? 'شماره یا ایمیل' : ( $phone_on ? 'شماره' : 'ایمیل' ); ?></button><button type="button" data-resend disabled>فرستادن دوباره <span data-timer></span></button></div>
		</form>

		<p class="cnl-message" data-message role="status" aria-live="polite"></p>
		<p class="cnl-privacy">شماره و ایمیل شما فقط برای ورود و پیگیری سفارش استفاده می‌شود.</p>
	</div>
</section>
<?php
do_action( 'woocommerce_after_customer_login_form' );
