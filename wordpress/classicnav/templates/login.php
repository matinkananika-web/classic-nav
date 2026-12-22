<?php
/**
 * ورود و ساخت حساب. خود فرم از افزونه‌ی «ورود با کد» می‌آید.
 */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main-content" class="wrap" tabindex="-1" style="padding-block:clamp(28px,5vw,64px)"><?php echo do_shortcode( '[woocommerce_my_account]' ); ?></main>
<?php
get_footer();
