<?php
/**
 * Template Name: موزه کلاسیک ناو
 * داستان سه‌بعدی پنج فصل، و هر بخشی که در «نمایش › صفحه‌ی اصلی» به موزه برده شده باشد. فایل‌های سنگین فیلم فقط این‌جا
 * بارگذاری می‌شوند.
 */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main-content" tabindex="-1">
<?php
get_template_part( 'parts/film', null, array( 'free' => true ) );
if ( classicnav_new_home() ) {
	foreach ( cns_home_sections( 'museum' ) as $section ) {
		classicnav_home_section( $section );
	}
}
while ( have_posts() ) {
	the_post();
	if ( '' !== trim( get_the_content() ) ) {
		echo '<div class="wrap entry">';
		the_content();
		echo '</div>';
	}
}
?>
</main>
<?php
get_footer();
