<?php
defined( 'ABSPATH' ) || exit;
get_header();
$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
?>
<main id="main-content" tabindex="-1" class="wrap page-main">
	<div class="entry" style="text-align:center">
		<h1>این صفحه پیدا نشد</h1>
		<p>شاید نشانی عوض شده باشد. کالاها همه در ویترین هستند.</p>
		<a class="button button-dark" href="<?php echo esc_url( $shop ); ?>">رفتن به ویترین</a>
	</div>
</main>
<?php
get_footer();
