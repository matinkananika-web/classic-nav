<?php
/**
 * Template Name: درباره‌ی ما
 */
defined( 'ABSPATH' ) || exit;
get_header();
$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
?>
<main id="main-content" tabindex="-1" class="wrap page-main">
	<section class="about-hero">
		<h1>جمع‌آوریِ پول،<br><em>گردآوریِ قصه‌هاست.</em></h1>
		<p>کلاسیک ناو ویترینی از سکه، اسکناس، مدال و اشیای کلکسیونی و آنتیک ایرانی است؛ همراه با قصه‌ی کوتاهی از روزگاری که هر قطعه در آن به گردش بود.</p>
		<a class="button button-dark" href="<?php echo esc_url( $shop ); ?>">رفتن به ویترین</a>
	</section>

	<section class="about-columns">
		<article><h2>خرید از ویترین</h2><p>هر قطعه تک است و با عکس رو و پشت، مشخصات و قیمت در ویترین آمده. کالا را به سبد اضافه کنید و پرداخت را در سایت انجام دهید.</p></article>
		<article><h2>یک نکته‌ی روشن</h2><p>کلاسیک ناو فقط فروشنده است و از مردم سکه یا اسکناس نمی‌خرد.</p></article>
		<article><h2>ارسال و تماس</h2><p>ارسال با پست پیشتاز به سراسر ایران و رایگان است. برای هر سؤالی از واتس‌اپ، تلگرام یا فرم تماس استفاده کنید.</p><?php echo classicnav_ask_links(); // phpcs:ignore ?></article>
	</section>

	<?php while ( have_posts() ) : the_post(); ?>
		<?php if ( get_the_content() ) : ?><div class="entry"><?php the_content(); ?></div><?php endif; ?>
	<?php endwhile; ?>

	<?php get_template_part( 'templates/parts/faq' ); ?>
</main>
<?php
get_footer();
