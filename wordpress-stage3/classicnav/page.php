<?php
defined( 'ABSPATH' ) || exit;
get_header();
$wide = function_exists( 'is_woocommerce' ) && ( is_cart() || is_checkout() || is_account_page() );
?>
<main id="main-content" tabindex="-1" class="wrap page-main">
	<?php while ( have_posts() ) : the_post(); ?>
		<article <?php post_class( $wide ? 'entry entry-wide' : 'entry' ); ?>>
			<h1><?php the_title(); ?></h1>
			<?php the_content(); ?>
		</article>
		<?php
		if ( function_exists( 'cns_page_era' ) && cns_page_era( get_the_ID() ) ) {
			classicnav_era_goods( cns_page_era( get_the_ID() ) );
		}
		?>
	<?php endwhile; ?>
</main>
<?php
get_footer();
