<?php
/**
 * فهرست مجله و موضوع‌هایش.
 */
defined( 'ABSPATH' ) || exit;
global $wp_query;
$topic = is_category() ? get_queried_object() : null;
$home  = classicnav_shop_call( 'cns_journal_url', '' );
$page  = max( 1, (int) get_query_var( 'paged' ) );
$name  = get_the_title( (int) get_option( 'page_for_posts' ) );
$all   = get_categories( array( 'exclude' => array( (int) get_option( 'default_category' ) ) ) );
get_header();
?>
<main class="wrap section" id="main-content" tabindex="-1"><?php if ( $topic ) : ?><nav class="breadcrumbs" aria-label="مسیر صفحه"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><?php if ( $home ) : ?><span>›</span><a href="<?php echo esc_url( $home ); ?>"><?php echo esc_html( $name ); ?></a><?php endif; ?><span>›</span><span><?php echo esc_html( $topic->name ); ?></span></nav><?php endif; ?>
	<header class="page-title"><h1><?php echo esc_html( $topic ? $topic->name : $name ); ?></h1><?php if ( $topic && $topic->description ) : ?><p><?php echo esc_html( wp_strip_all_tags( $topic->description ) ); ?></p><?php endif; ?></header>
	<?php if ( ! $topic && count( $all ) > 1 ) : ?><nav class="cn-topics" aria-label="موضوع‌ها"><?php foreach ( $all as $one ) : ?><a class="text-link" href="<?php echo esc_url( (string) get_term_link( $one ) ); ?>"><?php echo esc_html( $one->name ); ?></a><?php endforeach; ?></nav><?php endif; ?>
	<?php if ( have_posts() ) : ?>
	<div class="product-grid"><?php foreach ( $wp_query->posts as $i => $post ) { echo classicnav_article_card( $post, $i < 4 ); } // phpcs:ignore ?></div>
	<div class="cn-more"><?php echo classicnav_more( $page, (int) $wp_query->max_num_pages, fn( $n ) => classicnav_paged_link( classicnav_list_page()[1], $n ) ); // phpcs:ignore ?></div>
	<?php else : ?><p class="cn-before">هنوز نوشته‌ای منتشر نشده است.</p><?php endif; ?>
</main>
<?php
get_footer();
