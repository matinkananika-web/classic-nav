<?php
/**
 * یک نوشته‌ی مجله: نویسنده، تاریخ انتشار و آخرین ویرایش، فهرست مطالب، منبع‌ها، کالاها و نوشته‌های مرتبط.
 */
defined( 'ABSPATH' ) || exit;
the_post();
$id               = get_the_ID();
[ $body, $parts ] = classicnav_article_body( get_post() );
$topic            = classicnav_topic( $id );
$home             = classicnav_shop_call( 'cns_journal_url', '' );
$author           = classicnav_author( $id );
$made             = (int) get_post_time( 'U', true );
$changed          = (int) get_post_modified_time( 'U', true );
$sources          = classicnav_shop_call( 'cns_post_sources', array(), $id );
$items            = classicnav_items( classicnav_shop_call( 'cns_post_items', array(), $id ) );
$related          = classicnav_related_posts( $id );
get_header();
?>
<main class="wrap section" id="main-content" tabindex="-1"><nav class="breadcrumbs" aria-label="مسیر صفحه"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><?php if ( $home ) : ?><span>›</span><a href="<?php echo esc_url( $home ); ?>"><?php echo esc_html( get_the_title( (int) get_option( 'page_for_posts' ) ) ); ?></a><?php endif; ?><?php if ( $topic ) : ?><span>›</span><a href="<?php echo esc_url( (string) get_term_link( $topic ) ); ?>"><?php echo esc_html( $topic->name ); ?></a><?php endif; ?></nav>
<article <?php post_class( 'story-reader cn-article' ); ?>>
	<h1><?php the_title(); ?></h1>
	<p class="article-by"><?php echo esc_html( $author ? 'نوشته‌ی ' . $author : 'کلاسیک ناو' ); ?> · <time datetime="<?php echo esc_attr( gmdate( DATE_W3C, $made ) ); ?>"><?php echo esc_html( cns_jalali( $made, false ) ); ?></time><?php if ( $changed - $made > DAY_IN_SECONDS ) : ?> · آخرین ویرایش <time datetime="<?php echo esc_attr( gmdate( DATE_W3C, $changed ) ); ?>"><?php echo esc_html( cns_jalali( $changed, false ) ); ?></time><?php endif; ?></p>
	<?php if ( has_post_thumbnail() ) : ?><?php echo get_the_post_thumbnail( null, 'large', array( 'class' => 'product-photo', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width: 800px) 92vw, 760px' ) ); ?><?php endif; ?>
	<?php if ( $parts ) : ?><nav class="article-parts" aria-labelledby="parts-title"><strong id="parts-title">در این نوشته</strong><ol><?php foreach ( $parts as [ $level, $anchor, $name ] ) : ?><li<?php echo 3 === $level ? ' class="is-sub"' : ''; ?>><a href="#<?php echo esc_attr( $anchor ); ?>"><?php echo esc_html( $name ); ?></a></li><?php endforeach; ?></ol></nav><?php endif; ?>
	<div class="article-body"><?php echo $body; // phpcs:ignore WordPress.Security.EscapeOutput -- خروجی the_content. ?></div>
	<?php if ( $sources ) : ?><section class="article-from"><h2>منبع‌ها</h2><ul><?php foreach ( $sources as [ $name, $url ] ) : ?><li><?php if ( $url ) : ?><a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $name ); ?></a><?php else : ?><?php echo esc_html( $name ); ?><?php endif; ?></li><?php endforeach; ?></ul></section><?php endif; ?>
</article>
<?php if ( $items ) : ?><section class="cn-similar" aria-labelledby="items-title"><h2 id="items-title">قطعه‌های این نوشته</h2><div class="product-grid"><?php foreach ( $items as $item ) { echo classicnav_card( $item ); } // phpcs:ignore ?></div><?php if ( classicnav_shelf_links( $items ) ) : ?><p class="story-links"><?php echo classicnav_shelf_links( $items ); // phpcs:ignore ?></p><?php endif; ?></section><?php endif; ?>
<?php if ( $related ) : ?><section class="cn-similar" aria-labelledby="related-title"><h2 id="related-title">نوشته‌های مرتبط</h2><div class="product-grid"><?php foreach ( $related as $one ) { echo str_replace( array( '<h2>', '</h2>' ), array( '<h3>', '</h3>' ), classicnav_article_card( $one ) ); } // phpcs:ignore ?></div></section><?php endif; ?>
</main>
<?php
get_footer();
