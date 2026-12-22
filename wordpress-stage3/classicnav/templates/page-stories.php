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
get_header();
?>
<main class="wrap section" id="main-content" tabindex="-1" data-stories><?php if ( $story ) : ?><article class="story-reader"><a class="text-link" href="<?php echo esc_url( classicnav_stories_url() ); ?>">← همهٔ قصه‌ها</a><h1><?php echo esc_html( $story['storyTitle'] ); ?></h1>
        <?php if ( $story['photos'] ) : ?><img class="product-photo" src="<?php echo esc_url( $story['photos'][0]['src'] ); ?>" alt="<?php echo esc_attr( $story['name'] ); ?>"><?php endif; ?>
        <?php foreach ( preg_split( '/\n\s*\n/', $story['storyText'] ) as $paragraph ) : ?><p><?php echo esc_html( $paragraph ); ?></p><?php endforeach; ?>
        <?php foreach ( $story['sources'] as [ $title, $url ] ) : ?><p><a class="text-link" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $title ); ?> ←</a></p><?php endforeach; ?>
        <a class="button button-dark" href="<?php echo esc_url( $story['url'] ); ?>"><?php echo $story['archive'] ? 'مشاهده در آرشیو' : 'بازگشت به کالا'; ?></a></article><?php else : ?><h1><?php echo null === $story ? 'قصه پیدا نشد' : 'قصه‌های سکه و اسکناس'; ?></h1><div class="product-grid">
        <?php foreach ( classicnav_items() as $item ) : if ( ! $item['storyTitle'] ) { continue; } ?><article class="product-card story-card"><a class="card-image-link" href="<?php echo esc_url( classicnav_stories_url( $item['id'] ) ); ?>"><?php echo classicnav_thumbnail( $item, true ); // phpcs:ignore ?><h2><?php echo esc_html( $item['storyTitle'] ); ?></h2></a><p><?php echo esc_html( $item['name'] ); ?></p></article><?php endforeach; ?></div><?php endif; ?></main>
<?php
get_footer();
