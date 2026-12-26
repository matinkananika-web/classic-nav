<?php
/**
 * صفحه‌ی کالا: گالری، خرید یا استعلام، شناسنامه، پیش از خرید، توضیح و قصه، کالاهای مشابه.
 * کالای فروخته‌شده همین صفحه را نگه می‌دارد؛ جای خرید، درخواست نمونه‌ی مشابه می‌نشیند.
 *
 * @version 1.6.4
 */
defined( 'ABSPATH' ) || exit;

the_post(); // ووکامرس کالای سراسری ($product) را همین‌جا آماده می‌کند.
global $product;
$product = wc_get_product( get_queried_object_id() );
$item    = classicnav_item( 'pid', get_queried_object_id() );
$item    = classicnav_item_details( $item ? $item : classicnav_build_item( $product ) ); // پیش‌نویس را فقط مدیر در پیش‌نمایش می‌بیند.
$item   += classicnav_product_extra( $product, $item );
classicnav_quiet( 'main', 'product' );
get_header( 'shop' );

$code    = strtoupper( $item['id'] );
$shelf   = classicnav_item_term( $item );
$similar = classicnav_similar_items( $product );
$photos  = $item['photos'];
$many    = count( $photos ) > 1;
$state   = $item['archive'] ? ( $item['sold'] ? 'فروخته شد' : 'فروشی نیست' ) : ( $item['last'] ? 'تنها یک عدد موجود' : ( $item['checkout'] ? 'موجود' : 'موجودی با استعلام' ) );
$about   = $item['price'] ? 'stock' : 'price';
$ask     = array( classicnav_ask_url( $item, $about ), $item['price'] ? 'استعلام موجودی در واتس‌اپ' : 'استعلام قیمت در واتس‌اپ' );

// ردیف‌های شناسنامه: مشخصات پرشده‌ی همین دسته، به ترتیبی که در پیشخوان چیده شده.
$facts = array();
foreach ( $item['specs'] as [ , $label, $value ] ) {
	$facts += array( $label => $value );
}
if ( $item['checkout'] && $item['one'] && ! $item['last'] ) {
	$facts += array( 'سقف سفارش' => 'یک عدد از این نمونه' );
}
$note  = $item['photoNote'] ? $item['photoNote'] : ( 1 === count( $photos ) && $item['twoSided'] ? 'نمای کامل پشت در گالری در دسترس نیست.' : '' );
$flaw  = -1; // عکسی که نامش «ایراد» یا «آسیب» دارد، کنار توضیح ایرادها پیوند می‌گیرد.
foreach ( $photos as $i => $p ) {
	$flaw = $flaw < 0 && preg_match( '/ایراد|آسیب|نقص/u', $p['label'] ) ? $i : $flaw;
}
$trust = $item['archive'] || ! function_exists( 'cns_trust' ) ? array() : cns_trust();
$talk  = array_intersect_key( $trust, array( 'consult' => 1, 'photos' => 1 ) );
$rules = array_diff_key( $trust, $talk );
$era   = '' !== $item['era'] && classicnav_new_home() ? classicnav_era_url( $item['era'] ) : '';
$story = $item['storyTitle'] && $item['storyText'];
$press = classicnav_item_articles( $item['pid'] );
$aisle = classicnav_item_shelf_link( $item );
$crumb = $shelf && $shelf->parent && classicnav_shop_call( 'cns_category_eras', array(), $shelf ) ? get_term( $shelf->parent, 'product_cat' ) : $shelf; // نوع کالا به دسته‌ی اصلی می‌رود، نه زیردسته‌ی دوره.
?>
<main id="main-content" tabindex="-1" class="wrap page-main cn-product"><?php do_action( 'woocommerce_before_main_content' ); ?><nav class="breadcrumbs" aria-label="مسیر صفحه"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span>›</span><a href="<?php echo esc_url( classicnav_shop_url() ); ?>">ویترین کالاها</a><span>›</span><?php if ( $crumb && ! is_wp_error( get_term_link( $crumb ) ) ) : ?><a data-breadcrumb-product href="<?php echo esc_url( get_term_link( $crumb ) ); ?>"><?php echo esc_html( $item['type'] ); ?></a><?php else : ?><span data-breadcrumb-product><?php echo esc_html( $item['type'] ); ?></span><?php endif; ?></nav>
	<?php classicnav_notices(); do_action( 'woocommerce_before_single_product' ); ?>
<section class="product-detail" aria-label="<?php echo esc_attr( $item['name'] ); ?>">
	<div class="detail-gallery" data-gallery>
		<div class="gallery-stage">
			<?php if ( $photos ) : ?>
			<div class="gallery-strip" data-strip tabindex="<?php echo $many ? 0 : -1; ?>" role="group" aria-roledescription="گالری" aria-label="<?php echo esc_attr( 'عکس‌های ' . $item['name'] ); ?>">
				<?php foreach ( $photos as $i => $p ) : ?>
				<figure class="gallery-slide" data-slide data-full="<?php echo esc_url( $p['src'] ); ?>" data-original="<?php echo esc_url( $p['original'] ); ?>" data-label="<?php echo esc_attr( $p['label'] ); ?>" style="--ratio:<?php echo esc_attr( round( $p['width'] / max( 1, $p['height'] ), 4 ) ); ?>"><img <?php echo $i ? 'src="' . esc_url( $p['small'] ) . '" data-srcset="' . esc_attr( $p['srcset'] ? $p['srcset'] : $p['src'] ) . '"' : classicnav_large_photo( $p ); // phpcs:ignore -- عکس‌های بعدی تا آمدن عکس اول کوچک می‌مانند. ?> sizes="(max-width: 800px) 82vw, 44vw" width="<?php echo (int) $p['width']; ?>" height="<?php echo (int) $p['height']; ?>" alt="<?php echo esc_attr( $p['alt'] ); ?>" decoding="async" draggable="false" <?php echo $i ? 'loading="lazy"' : 'fetchpriority="high"'; ?>></figure>
				<?php endforeach; ?>
			</div>
			<span class="loupe-lens" data-lens aria-hidden="true"></span>
			<?php if ( $many ) : ?><button class="round-button gallery-flip" type="button" data-flip aria-label="<?php echo $item['twoSided'] && 2 === count( $photos ) ? 'نمایش روی دیگر' : 'عکس بعدی'; ?>"><?php echo classicnav_line_icon( 'flip' ); // phpcs:ignore ?></button><?php endif; ?>
			<div class="gallery-tools"><button class="round-button" type="button" data-loupe-toggle aria-pressed="false" aria-label="ذره‌بین"><?php echo classicnav_line_icon( 'loupe' ); // phpcs:ignore ?></button><button class="round-button" type="button" data-zoom aria-label="نمای بزرگ، تمام‌صفحه"><?php echo classicnav_line_icon( 'expand' ); // phpcs:ignore ?></button></div>
			<span class="gallery-caption" data-caption><?php echo esc_html( $photos[0]['label'] ); ?></span>
			<?php else : ?>
			<div class="no-photo"><?php echo classicnav_no_photo( classicnav_shape( $shelf ) ); // phpcs:ignore ?><p>عکس این نمونه در دسترس نیست</p></div>
			<?php endif; ?>
			<?php if ( $item['sold'] ) : ?><span class="sold-mark">فروخته شد</span><?php endif; ?>
		</div>
		<?php if ( $many ) : ?>
		<div class="gallery-thumbs" role="group" aria-label="انتخاب عکس">
			<?php foreach ( $photos as $i => $p ) : ?><button type="button" data-side aria-pressed="<?php echo $i ? 'false' : 'true'; ?>"><img src="<?php echo esc_url( $p['small'] ); ?>" alt="" width="56" height="44" loading="lazy" decoding="async"><span><?php echo esc_html( $p['label'] ); ?></span></button><?php endforeach; ?>
		</div>
		<?php endif; ?>
		<?php do_action( 'woocommerce_product_thumbnails' ); ?>
		<?php if ( $note ) : ?><p class="photo-note"><?php echo esc_html( $note ); ?></p><?php endif; ?>
		<?php do_action( 'woocommerce_before_single_product_summary' ); ?>
	</div>

	<div class="detail-info">
		<h1 data-detail-title><?php echo esc_html( $item['name'] ); ?></h1>
		<?php do_action( 'woocommerce_product_meta_start' ); ?><div class="item-code"><span>کد کالا</span> <bdi dir="ltr" data-order-code><?php echo esc_html( $code ); ?></bdi> <button type="button" data-copy-code>کپی</button><span class="visually-hidden" role="status" data-code-status></span></div><?php do_action( 'woocommerce_product_meta_end' ); ?>
		<div class="item-state<?php echo $item['checkout'] ? ' is-ready' : ( $item['archive'] ? ' is-gone' : '' ); ?>"><strong><?php echo esc_html( $state ); ?></strong><?php if ( $item['unique'] ) : ?><span>تک‌نسخه</span><?php endif; ?></div>
		<?php if ( ! $item['archive'] ) : ?><div class="item-price" data-detail-price><?php echo esc_html( classicnav_price_label( $item ) ); ?></div><?php endif; ?>
		<div class="item-buy" data-buy-area>
		<?php if ( $item['checkout'] ) : ?>
			<?php do_action( 'woocommerce_before_add_to_cart_form' ); do_action( 'woocommerce_before_add_to_cart_button' ); do_action( 'woocommerce_before_add_to_cart_quantity' ); echo classicnav_quantity( $item, classicnav_bag_quantity( $item['pid'] ) ); /* phpcs:ignore */ do_action( 'woocommerce_after_add_to_cart_quantity' ); ?><button class="button button-dark order-button" type="button" data-buy="<?php echo esc_attr( $item['id'] ); ?>" data-title="<?php echo esc_attr( $item['name'] ); ?>">افزودن به سبد خرید</button><?php do_action( 'woocommerce_after_add_to_cart_button' ); do_action( 'woocommerce_after_add_to_cart_form' ); ?>
		<?php elseif ( ! $item['archive'] ) : ?>
			<a class="button button-dark ask-button" href="<?php echo esc_url( $ask[0] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo classicnav_icon( 'whatsapp' ), esc_html( $ask[1] ); // phpcs:ignore ?></a>
			<p class="ask-other"><a class="text-link" href="<?php echo esc_url( classicnav_ask_url( $item, $about, 'telegram' ) ); ?>" target="_blank" rel="noopener noreferrer">یا در تلگرام بپرسید</a></p>
		<?php elseif ( $item['sold'] ) : ?>
			<?php echo classicnav_wanted_form( $item ); // phpcs:ignore ?>
		<?php endif; ?>
		</div>
		<div class="item-actions"><button type="button" data-save="<?php echo esc_attr( $item['id'] ); ?>" aria-label="افزودن به علاقه‌مندی‌ها" aria-pressed="false"><?php echo classicnav_icon( 'saved' ); // phpcs:ignore ?><span class="when-off">ذخیره</span><span class="when-on">ذخیره شد</span></button><button type="button" data-share="<?php echo esc_url( $item['url'] ); ?>" data-title="<?php echo esc_attr( $item['name'] ); ?>"><?php echo classicnav_line_icon( 'share' ); // phpcs:ignore ?><span aria-live="polite">اشتراک‌گذاری</span></button></div>
		<?php if ( $item['checkout'] ) : ?><p class="shipping-note">ارسال به سراسر ایران · ادامه سفارش از سبد خرید بالای صفحه.</p><?php endif; ?>
		<?php if ( '' !== $item['description'] ) : ?><p class="item-brief" data-detail-description><?php echo esc_html( $item['description'] ); ?></p><?php endif; ?>
		<?php if ( $facts ) : ?><h2 class="spec-heading">شناسنامهٔ کالا</h2><dl class="spec-list" data-spec-list><?php foreach ( $facts as $label => $value ) : ?><div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
		<?php do_action( 'woocommerce_single_product_summary' ); do_action( 'woocommerce_share' ); ?>
	</div>
</section>

<?php if ( $trust ) : ?>
<section class="cn-assure" aria-labelledby="assure-title"><h2 id="assure-title">پیش از خرید</h2>
	<?php if ( $rules ) : ?><dl><?php foreach ( $rules as $row ) : ?><div><dt><?php echo esc_html( $row['title'] ); ?><?php if ( ! empty( $row['draft'] ) ) : ?> <small>پیش‌نویس، فقط شما می‌بینید</small><?php endif; ?></dt><dd><?php echo esc_html( $row['text'] ); ?><?php if ( $row['url'] ) : ?> <a href="<?php echo esc_url( $row['url'] ); ?>"><?php echo esc_html( $row['link'] ); ?></a><?php endif; ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
	<?php foreach ( $talk as $key => $row ) : $about = 'photos' === $key ? 'photos' : 'question'; ?><div class="ask-row"><p><strong><?php echo esc_html( $row['title'] ); ?></strong><span><?php echo esc_html( $row['text'] ); ?></span></p><?php foreach ( array( 'whatsapp' => 'واتس‌اپ', 'telegram' => 'تلگرام' ) as $app => $label ) : ?><a href="<?php echo esc_url( classicnav_ask_url( $item, $about, $app ) ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr( $row['title'] . ' در ' . $label ); ?>"><?php echo classicnav_icon( $app ), esc_html( $label ); // phpcs:ignore ?></a><?php endforeach; ?></div><?php endforeach; ?>
</section>
<?php endif; ?>

<?php if ( $item['expert'] || $item['defects'] || $story || $era || $press || $aisle ) : ?>
<div class="cn-notes">
	<?php if ( $item['expert'] ) : ?><section><h2>توضیح تخصصی</h2><div><?php echo classicnav_read_more( $item['expert'], 'ادامه‌ی توضیح' ); // phpcs:ignore ?></div></section><?php endif; ?>
	<?php if ( $item['defects'] ) : ?><section><h2>وضعیت فیزیکی و ایرادها</h2><div><?php echo classicnav_read_more( $item['defects'], 'ادامه‌ی توضیح' ); // phpcs:ignore ?><?php if ( $flaw >= 0 ) : ?><p class="note-links"><button type="button" class="text-link" data-show-photo="<?php echo (int) $flaw; ?>">دیدن عکس «<?php echo esc_html( $photos[ $flaw ]['label'] ); ?>»</button></p><?php endif; ?></div></section><?php endif; ?>
	<?php if ( $story ) : ?><section class="detail-story"><h2><?php echo esc_html( $item['storyTitle'] ); ?></h2><div><?php echo classicnav_read_more( $item['storyText'], 'خواندن ادامه‌ی قصه' ); // phpcs:ignore ?>
		<?php if ( $item['sources'] ) : ?><div class="note-sources"><h3>منبع‌ها</h3><ul><?php foreach ( $item['sources'] as [ $title, $url ] ) : ?><li><a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $title ); ?></a></li><?php endforeach; ?></ul></div><?php endif; ?>
		<p class="note-links"><a class="text-link" href="<?php echo esc_url( classicnav_stories_url( $item['id'] ) ); ?>">همین قصه در صفحه‌ی قصه‌ها <span>←</span></a><?php echo $aisle; // phpcs:ignore ?><?php if ( $era ) : ?><a class="text-link" href="<?php echo esc_url( $era ); ?>">دوره‌ی <?php echo esc_html( $item['era'] ); ?> <span>←</span></a><?php endif; ?></p></div></section>
	<?php elseif ( $era || $aisle ) : ?><p class="note-links"><?php echo $aisle; // phpcs:ignore ?><?php if ( $era ) : ?><a class="text-link" href="<?php echo esc_url( $era ); ?>">دوره‌ی <?php echo esc_html( $item['era'] ); ?> <span>←</span></a><?php endif; ?></p><?php endif; ?>
	<?php if ( $press ) : ?><p class="note-links"><?php echo $press; // phpcs:ignore ?></p><?php endif; ?>
</div>
<?php endif; ?>
<?php if ( $similar ) : ?><section class="cn-similar" aria-labelledby="similar-title"><h2 id="similar-title"><?php echo $item['archive'] ? 'نمونه‌های مشابه در ویترین' : 'کالاهای مشابه'; ?></h2><div class="product-grid"><?php foreach ( $similar as $one ) { echo classicnav_card( $one ); } // phpcs:ignore ?></div></section><?php endif; ?>
<?php do_action( 'woocommerce_after_single_product_summary' ); do_action( 'woocommerce_after_single_product' ); do_action( 'woocommerce_after_main_content' ); ?>
<?php if ( ! $item['archive'] || $item['sold'] ) : ?>
<div class="cn-buybar" data-buybar inert><p><?php if ( $item['archive'] ) : ?><strong>فروخته شد</strong><?php else : ?><strong><?php echo esc_html( classicnav_price_label( $item ) ); ?></strong><?php endif; ?><span><?php echo esc_html( $item['archive'] ? 'نمونه‌ی مشابه رسید؟' : $state ); ?></span></p><?php if ( $item['checkout'] ) : ?><button class="button button-dark" type="button" data-buy="<?php echo esc_attr( $item['id'] ); ?>" data-title="<?php echo esc_attr( $item['name'] ); ?>">افزودن به سبد خرید</button><?php elseif ( $item['sold'] ) : ?><a class="button button-dark" href="#wanted">خبرم کنید</a><?php else : ?><a class="button button-dark" href="<?php echo esc_url( $ask[0] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo classicnav_icon( 'whatsapp' ); // phpcs:ignore ?>استعلام</a><?php endif; ?></div>
<?php endif; ?>
<?php if ( $photos ) : ?>
<dialog class="photo-viewer" id="photo-viewer" aria-label="<?php echo esc_attr( 'نمای بزرگ عکس‌های ' . $item['name'] ); ?>">
	<div class="viewer-stage" data-viewer-stage><img alt="" draggable="false"></div>
	<p class="viewer-label" aria-live="polite"><strong data-viewer-label></strong><?php if ( $many ) : ?><span data-viewer-count></span><?php endif; ?></p>
	<button class="round-button viewer-close" type="button" data-viewer-close aria-label="بستن" autofocus><?php echo classicnav_line_icon( 'close' ); // phpcs:ignore ?></button>
	<div class="viewer-tools"><?php if ( $many ) : ?><button class="round-button" type="button" data-viewer-prev aria-label="عکس قبلی"><?php echo classicnav_line_icon( 'prev' ); // phpcs:ignore ?></button><?php endif; ?><button class="round-button" type="button" data-viewer-out aria-label="کوچک‌نمایی"><?php echo classicnav_line_icon( 'minus' ); // phpcs:ignore ?></button><button class="round-button" type="button" data-viewer-in aria-label="بزرگ‌نمایی"><?php echo classicnav_line_icon( 'plus' ); // phpcs:ignore ?></button><?php if ( $many ) : ?><button class="round-button" type="button" data-viewer-next aria-label="عکس بعدی"><?php echo classicnav_line_icon( 'next' ); // phpcs:ignore ?></button><?php endif; ?></div>
</dialog>
<?php endif; ?>
</main>
<?php
do_action( 'woocommerce_sidebar' );
get_footer( 'shop' );
