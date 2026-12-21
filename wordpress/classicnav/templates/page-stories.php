<?php
/**
 * Template Name: قصه‌ها
 * فهرست قصه‌ی کالاها؛ هر کارت به بخش قصه در صفحه‌ی همان کالا می‌رود.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$items = function_exists( 'wc_get_products' ) ? wc_get_products( array(
	'status'  => 'publish',
	'limit'   => -1,
	'orderby' => 'date',
	'order'   => 'DESC',
) ) : array();
$items = array_filter( $items, fn( $p ) => $p->get_meta( '_cn_story_title' ) && $p->get_description() );
?>
<main id="main-content" tabindex="-1" class="wrap page-main cn-stories">
	<header class="page-title"><h1>قصه‌های سکه و اسکناس</h1><p>پشت هر قطعه، روزگاری که در آن دست‌به‌دست می‌شد.</p></header>
	<div class="product-grid">
		<?php foreach ( $items as $p ) : ?>
			<article class="product-card story-card">
				<a class="card-image-link" href="<?php echo esc_url( get_permalink( $p->get_id() ) . '#story' ); ?>"><?php echo classicnav_card_image( $p ); // phpcs:ignore ?></a>
				<h2><a href="<?php echo esc_url( get_permalink( $p->get_id() ) . '#story' ); ?>"><?php echo esc_html( $p->get_meta( '_cn_story_title' ) ); ?></a></h2>
				<p><?php echo esc_html( $p->get_name() ); ?></p>
			</article>
		<?php endforeach; ?>
	</div>
</main>
<?php
get_footer();
