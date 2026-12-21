<?php defined( 'ABSPATH' ) || exit; ?>
<footer class="site-footer">
	<div class="wrap footer-top">
		<a class="footer-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo esc_url( get_template_directory_uri() . '/assets/coin-scene/logo.webp' ); ?>" alt="کلاسیک ناو، سکه و اسکناس ایران" width="900" height="253"></a>
		<p>نقره، اسکناس، سکه، اشیای کلکسیونی و آنتیک</p>
		<div class="footer-social">
			<?php if ( $wa = classicnav_whatsapp_url() ) : ?><a href="<?php echo esc_url( $wa ); ?>" target="_blank" rel="noopener noreferrer" aria-label="واتس‌اپ کلاسیک ناو"><?php echo classicnav_icon( 'whatsapp' ); // phpcs:ignore ?></a><?php endif; ?>
			<?php if ( $tg = classicnav_telegram_url() ) : ?><a href="<?php echo esc_url( $tg ); ?>" target="_blank" rel="noopener noreferrer" aria-label="تلگرام کلاسیک ناو"><?php echo classicnav_icon( 'telegram' ); // phpcs:ignore ?></a><?php endif; ?>
			<a href="<?php echo esc_url( classicnav_contact_url() ); ?>" aria-label="فرم تماس با کلاسیک ناو"><?php echo classicnav_icon( 'mail' ); // phpcs:ignore ?></a>
		</div>
	</div>
	<div class="wrap footer-nav"><?php classicnav_nav(); ?></div>
	<div class="wrap footer-bottom"><p>کلاسیک ناو فقط فروشنده است و از مردم سکه نمی‌خرد.</p><span>قصه‌ی هر قطعه، بخشی از ارزش آن است.</span></div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
