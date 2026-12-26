<?php
/**
 * Template Name: قصه‌ها
 * فهرست قصه‌ها، و با ?story=کد-کالا خود قصه.
 */
defined( 'ABSPATH' ) || exit;
$story = classicnav_current_story();
if ( null === $story ) {
	status_header( 404 );
}
$found = '' === $story ? classicnav_stories() : array( 'ids' => array(), 'pages' => 0 );
$page  = max( 1, (int) get_query_var( 'paged' ) );
classicnav_is_part() || get_header();
?>
<main class="wrap section" id="main-content" tabindex="-1" data-stories><?php if ( $story ) : ?><article class="story-reader"><a class="text-link" href="<?php echo esc_url( classicnav_stories_url() ); ?>">← همهٔ قصه‌ها</a><h1><?php echo esc_html( $story['storyTitle'] ); ?></h1>
        <?php if ( $story['photos'] ) : ?><img class="product-photo" <?php echo classicnav_large_photo( $story['photos'][0] ); // phpcs:ignore ?> sizes="(max-width: 800px) 92vw, 760px" alt="<?php echo esc_attr( $story['name'] ); ?>"><?php endif; ?>
        <?php foreach ( preg_split( '/\n\s*\n/', $story['storyText'] ) as $paragraph ) : ?><p><?php echo esc_html( $paragraph ); ?></p><?php endforeach; ?>
        <?php foreach ( $story['sources'] as [ $title, $url ] ) : ?><p><a class="text-link" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $title ); ?> ←</a></p><?php endforeach; ?>
        <?php if ( classicnav_item_articles( $story['pid'] ) ) : ?><p><?php echo classicnav_item_articles( $story['pid'] ); // phpcs:ignore ?></p><?php endif; ?>
        <?php if ( classicnav_shelf_links( array( $story ) ) ) : ?><p class="story-links"><?php echo classicnav_shelf_links( array( $story ) ); // phpcs:ignore ?></p><?php endif; ?>
        <a class="button button-dark" href="<?php echo esc_url( $story['url'] ); ?>"><?php echo $story['archive'] ? 'مشاهده در آرشیو' : 'بازگشت به کالا'; ?></a></article><?php else : ?><h1><?php echo null === $story ? 'قصه پیدا نشد' : 'قصه‌های سکه و اسکناس'; ?></h1><?php if ( $page > 1 && $found['ids'] ) : ?><p class="cn-before"><a class="text-link" rel="prev" href="<?php echo esc_url( classicnav_paged_link( classicnav_stories_url(), $page - 1 ) ); ?>">قصه‌های قبلی</a></p><?php endif; ?><div class="product-grid" data-part="grid">
        <?php foreach ( classicnav_items( $found['ids'] ) as $i => $item ) : ?><article class="product-card story-card"><a class="card-image-link" href="<?php echo esc_url( classicnav_stories_url( $item['id'] ) ); ?>"><?php echo classicnav_thumbnail( $item, true, $i < 4 && ! classicnav_is_part() ); // phpcs:ignore ?><h2><?php echo esc_html( $item['storyTitle'] ); ?></h2></a><p><?php echo esc_html( $item['name'] ); ?></p></article><?php endforeach; ?></div><div class="cn-more" data-part="more"><?php echo classicnav_more( $page + classicnav_shop_span() - 1, $found['pages'], fn( $n ) => classicnav_paged_link( classicnav_stories_url(), $n ) ); // phpcs:ignore ?></div><?php endif; ?></main>
<?php
classicnav_is_part() || get_footer();
