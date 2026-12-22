<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main-content" tabindex="-1" class="wrap page-main">
	<?php if ( have_posts() ) : ?>
		<?php while ( have_posts() ) : the_post(); ?>
			<article <?php post_class( 'entry' ); ?>>
				<h1><?php the_title(); ?></h1>
				<?php the_content(); ?>
			</article>
		<?php endwhile; ?>
	<?php else : ?>
		<div class="entry"><h1>چیزی پیدا نشد</h1><p>از فهرست بالا به ویترین یا قصه‌ها بروید.</p></div>
	<?php endif; ?>
</main>
<?php
get_footer();
