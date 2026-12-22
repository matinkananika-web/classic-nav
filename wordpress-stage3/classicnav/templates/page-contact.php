<?php
/**
 * Template Name: تماس
 */
defined( 'ABSPATH' ) || exit;
get_header();
$about  = isset( $_GET['about'] ) ? sanitize_text_field( wp_unslash( $_GET['about'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$sent   = isset( $_GET['sent'] ); // phpcs:ignore WordPress.Security.NonceVerification
// نام error نباشد؛ وردپرس آن را از نشانی پاک می‌کند و پیام دیده نمی‌شود.
$issue  = isset( $_GET['problem'] ) ? sanitize_key( $_GET['problem'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$errors = array(
	'missing' => 'نام، راه پاسخ و متن پیام را بنویسید.',
	'expired' => 'فرم منقضی شده بود. صفحه را تازه کنید و دوباره بفرستید.',
	'long'    => 'متن خیلی بلند است. کوتاه‌تر بنویسید.',
	'spam'    => 'پیام فرستاده نشد. پیوندها را بردارید یا در واتس‌اپ یا تلگرام پیام بدهید.',
	'many'    => 'پیام‌های زیادی فرستاده شده است. کمی بعد دوباره امتحان کنید یا در واتس‌اپ یا تلگرام پیام بدهید.',
	'mail'    => 'پیام فرستاده نشد. با واتس‌اپ یا تلگرام پیام بدهید.',
);
?>
<main id="main-content" tabindex="-1" class="wrap page-main">
	<header class="page-title"><h1>تماس با کلاسیک ناو</h1><p>درباره‌ی قیمت، موجودی یا سفارش بپرسید.</p></header>

	<?php if ( $sent ) : ?>
		<p class="cn-notice" role="status">پیامتان رسید. از همان راهی که نوشتید جواب می‌دهیم.</p>
	<?php elseif ( isset( $errors[ $issue ] ) ) : ?>
		<p class="cn-notice is-error" role="alert"><?php echo esc_html( $errors[ $issue ] ); ?></p>
	<?php endif; ?>

	<div class="cn-contact">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="cn_contact">
			<?php wp_nonce_field( 'cn_contact', 'cn_contact_nonce' ); ?>
			<input type="hidden" name="cn_time" value="<?php echo esc_attr( classicnav_contact_stamp() ); ?>">
			<label>نام<input type="text" name="cn_name" maxlength="80" required autocomplete="name"></label>
			<label>شماره یا ایمیل برای جواب<input type="text" name="cn_reply" maxlength="120" required autocomplete="tel"></label>
			<label>درباره‌ی کدام کالا (اختیاری)<input type="text" name="cn_about" maxlength="150" value="<?php echo esc_attr( $about ); ?>"></label>
			<label>پیام<textarea name="cn_message" maxlength="3000" required></textarea></label>
			<label class="cn-hp" aria-hidden="true">وب‌سایت<input type="text" name="cn_website" tabindex="-1" autocomplete="off"></label>
			<button class="button button-dark" type="submit">فرستادن پیام</button>
		</form>
		<aside>
			<h2>سریع‌تر جواب بگیرید</h2>
			<p>برای سؤال کوتاه درباره‌ی یک کالا، در واتس‌اپ یا تلگرام پیام بدهید.</p>
			<?php echo classicnav_ask_links(); // phpcs:ignore ?>
		</aside>
	</div>
</main>
<?php
get_footer();
