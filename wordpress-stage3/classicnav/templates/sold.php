<?php
/**
 * آرشیو فروخته‌شده‌ها: عکس، شناسنامه و قصه‌ی هر قطعه می‌ماند.
 */
defined( 'ABSPATH' ) || exit;
$found = cns_sold_found();
classicnav_prime( $found['ids'] );
get_header();
?>
<main class="wrap section" id="main-content" tabindex="-1"><nav class="breadcrumbs" aria-label="مسیر صفحه"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span>›</span><a href="<?php echo esc_url( classicnav_shop_url() ); ?>">ویترین کالاها</a><span>›</span><span>فروخته‌شده‌ها</span></nav>
	<header class="page-title"><h1>فروخته‌شده‌ها</h1><p>این قطعه‌ها صاحب تازه‌ای پیدا کرده‌اند؛ عکس‌ها و شناسنامه‌شان این‌جا می‌ماند.</p></header>
	<h2 class="visually-hidden">فهرست قطعه‌ها</h2>
	<div class="product-grid"><?php foreach ( classicnav_items( $found['ids'] ) as $i => $item ) { echo classicnav_card( $item, $i < 4 ); } // phpcs:ignore ?></div>
	<div class="cn-more"><?php echo classicnav_more( max( 1, (int) get_query_var( 'paged' ) ), $found['pages'], fn( $n ) => classicnav_paged_link( cns_sold_url(), $n ) ); // phpcs:ignore ?></div>
</main>
<?php
get_footer();
