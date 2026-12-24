<?php
/**
 * صفحه‌ی کالا.
 *
 * @version 1.6.4
 */
defined( 'ABSPATH' ) || exit;

the_post(); // ووکامرس کالای سراسری ($product) را همین‌جا آماده می‌کند.
global $product;
$product = wc_get_product( get_queried_object_id() );
$item    = classicnav_item( 'pid', get_queried_object_id() );
$item    = classicnav_item_details( $item ? $item : classicnav_build_item( $product ) ); // پیش‌نویس را فقط مدیر در پیش‌نمایش می‌بیند.
classicnav_quiet( 'main', 'product' );
get_header( 'shop' );

$code    = strtoupper( $item['id'] );
$shelf   = classicnav_item_term( $item );
$similar = classicnav_similar_items( $product );
$photos  = $item['photos'];

// ردیف‌های شناسنامه: مشخصات همین دسته، به ترتیبی که در پیشخوان چیده شده. سقف سفارش پس از وضعیت ظاهری می‌آید.
$facts = array();
$cap   = $item['checkout'] && $item['one'] ? array( 'سقف سفارش' => 'یک عدد از این نمونه' ) : array();
foreach ( $item['specs'] as [ $key, $label, $value ] ) {
	$facts += array( $label => $value );
	$facts += 'condition' === $key ? $cap : array();
}
$facts         += $cap;
$first_sentence = explode( '.', $item['storyText'] )[0] . '.';
$note           = $item['photoNote'] ? $item['photoNote'] : 'نمای کامل پشت در گالری در دسترس نیست.';
$note_hidden    = ! $item['photoNote'] && ( 1 !== count( $photos ) || ! $item['twoSided'] );
?>
<main id="main-content" tabindex="-1" class="wrap page-main"><?php do_action( 'woocommerce_before_main_content' ); ?><nav class="breadcrumbs"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span>›</span><a href="<?php echo esc_url( classicnav_shop_url() ); ?>">ویترین کالاها</a><span>›</span><?php if ( $shelf && ! is_wp_error( get_term_link( $shelf ) ) ) : ?><a data-breadcrumb-product href="<?php echo esc_url( get_term_link( $shelf ) ); ?>"><?php echo esc_html( $item['type'] ); ?></a><?php else : ?><span data-breadcrumb-product><?php echo esc_html( $item['type'] ); ?></span><?php endif; ?></nav>
  <?php classicnav_notices(); do_action( 'woocommerce_before_single_product' ); ?><section class="product-detail"><div class="detail-gallery"><div class="detail-image <?php echo $photos ? 'has-photo' : 'no-product-photo'; ?>" data-coin-image><img class="detail-photo" data-product-photo<?php echo $photos ? ' ' . classicnav_large_photo( $photos[0] ) . ' sizes="(max-width: 800px) 82vw, 44vw" fetchpriority="high"' : ' hidden'; // phpcs:ignore ?> alt="<?php echo $photos ? esc_attr( $photos[0]['label'] . ' — ' . $item['name'] ) : ''; ?>"><span class="detail-period" data-detail-period><?php echo esc_html( $item['year'] ); ?></span><button class="image-zoom" type="button" aria-label="<?php echo $item['twoSided'] ? 'نمایش روی دیگر سکه' : 'نمایش عکس بعدی'; ?>" data-flip<?php echo count( $photos ) < 2 ? ' hidden' : ''; ?>>↻</button><button type="button" class="photo-zoom" data-zoom<?php echo $photos ? '' : ' hidden'; ?>>نمای بزرگ</button><span class="image-caption"><?php echo esc_html( $photos ? $photos[0]['label'] . ( 1 === count( $photos ) ? ' · یک عکس در دسترس' : '' ) : 'عکس این نمونه در دسترس نیست' ); ?></span></div><div class="gallery-controls"><?php foreach ( $photos as $i => $p ) : ?><button type="button" class="gallery-side" data-src="<?php echo esc_url( $p['src'] ); ?>" data-srcset="<?php echo esc_attr( $p['srcset'] ); ?>" data-label="<?php echo esc_attr( $p['label'] ); ?>" aria-pressed="<?php echo $i ? 'false' : 'true'; ?>"><img src="<?php echo esc_url( $p['small'] ); ?>" alt=""> <span><?php echo esc_html( $p['label'] ); ?></span></button><?php endforeach; ?><?php do_action( 'woocommerce_product_thumbnails' ); ?></div><?php do_action( 'woocommerce_before_single_product_summary' ); ?></div>
  <div class="detail-info"><span class="eyebrow"><i></i> <span data-detail-era><?php echo esc_html( implode( ' · ', array_filter( array( $item['era'], $item['year'] ) ) ) ); ?></span></span><h1 data-detail-title><?php echo esc_html( $item['name'] ); ?></h1><p data-detail-description><?php echo esc_html( $item['description'] ); ?></p><h2 class="spec-heading">شناسنامهٔ کالا</h2><dl class="spec-list" data-spec-list><?php foreach ( $facts as $label => $value ) : ?><div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div><?php endforeach; ?></dl><div class="detail-price"><div><span class="price-kicker">قیمت این نمونه</span><strong data-detail-price><?php echo esc_html( classicnav_price_label( $item ) ); ?></strong></div><span class="availability"><?php echo $item['checkout'] ? '<i></i> نمونه کلکسیونی' : ( $item['archive'] ? 'فروشی نیست' : 'استعلام موجودی از فروشگاه' ); ?></span></div><?php if ( $item['checkout'] ) : ?><?php do_action( 'woocommerce_before_add_to_cart_form' ); do_action( 'woocommerce_before_add_to_cart_button' ); do_action( 'woocommerce_before_add_to_cart_quantity' ); echo classicnav_quantity( $item, classicnav_bag_quantity( $item['pid'] ) ); /* phpcs:ignore */ do_action( 'woocommerce_after_add_to_cart_quantity' ); ?><button class="button button-dark order-button" type="button" data-buy="<?php echo esc_attr( $item['id'] ); ?>" data-title="<?php echo esc_attr( $item['name'] ); ?>">افزودن به سبد خرید</button><?php do_action( 'woocommerce_after_add_to_cart_button' ); do_action( 'woocommerce_after_add_to_cart_form' ); ?><?php endif; ?><?php do_action( 'woocommerce_product_meta_start' ); ?><div class="product-code shipping-note" hidden><span>کد کالا <bdi dir="ltr" data-order-code><?php echo esc_html( $code ); ?></bdi></span><button type="button" data-copy-code>کپی کد</button><span class="visually-hidden" role="status" data-code-status></span></div><?php do_action( 'woocommerce_product_meta_end' ); ?><?php if ( $item['checkout'] ) : ?><p class="shipping-note">ارسال به سراسر ایران · ادامه سفارش از سبد خرید بالای صفحه.</p><?php elseif ( ! $item['archive'] ) : ?><p class="shipping-note"><a class="text-link" href="<?php echo esc_url( classicnav_whatsapp_url( "سلام، قیمت و موجودی «{$item['name']}» (کد {$code}) را می‌خواستم." ) ); ?>" target="_blank" rel="noopener noreferrer">استعلام قیمت در واتس‌اپ ←</a></p><?php endif; ?><?php if ( ! $item['archive'] ) : ?><div class="ask-row"><span>سؤال درباره‌ی این کالا</span><a href="<?php echo esc_url( classicnav_whatsapp_url( "سلام، درباره‌ی «{$item['name']}» (کد {$code}) سؤال دارم.\n{$item['url']}" ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo classicnav_icon( 'whatsapp' ); // phpcs:ignore ?>واتس‌اپ</a><a href="<?php echo esc_url( classicnav_telegram_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php echo classicnav_icon( 'telegram' ); // phpcs:ignore ?>تلگرام</a></div><?php endif; ?><p class="product-image-note"<?php echo $note_hidden ? ' hidden' : ''; ?>><?php echo esc_html( $note ); ?></p><?php do_action( 'woocommerce_single_product_summary' ); do_action( 'woocommerce_share' ); ?></div></section>
  <?php if ( $item['storyTitle'] && $item['storyText'] ) : ?><section class="detail-story"><div><h2><?php echo esc_html( $item['storyTitle'] ); ?></h2><p><?php echo esc_html( $first_sentence ); ?></p>
      <a class="text-link" href="<?php echo esc_url( classicnav_stories_url( $item['id'] ) ); ?>">خواندن قصهٔ کامل ←</a></div></section><?php endif; ?>
<?php if ( $similar ) : ?><section class="cn-similar" aria-labelledby="similar-title"><h2 id="similar-title"><?php echo $item['archive'] ? 'نمونه‌های مشابه در ویترین' : 'کالاهای مشابه'; ?></h2><div class="product-grid"><?php foreach ( $similar as $one ) { echo classicnav_card( $one ); } // phpcs:ignore ?></div></section><?php endif; ?>
<?php do_action( 'woocommerce_after_single_product_summary' ); do_action( 'woocommerce_after_single_product' ); do_action( 'woocommerce_after_main_content' ); ?><dialog id="photo-viewer" aria-label="نمای بزرگ عکس کالا"><form method="dialog"><button autofocus>بستن</button><button type="button" data-enlarge aria-pressed="false">بزرگ‌نمایی</button></form><div class="photo-viewport"><img alt=""></div></dialog></main>
<?php
do_action( 'woocommerce_sidebar' );
get_footer( 'shop' );
