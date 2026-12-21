<?php
/**
 * صفحه‌ی کالا: گالری رو و پشت، شناسنامه، قیمت، خرید یا پرسیدن، و قصه‌ی کامل.
 */
defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	global $product;
	$product = wc_get_product( get_the_ID() );
	if ( ! $product ) {
		continue;
	}
	$shop_url  = wc_get_page_permalink( 'shop' );
	$ids       = array_values( array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) ) );
	$labels    = array( 'رو', 'پشت' );
	$cats      = wc_get_product_terms( $product->get_id(), 'product_cat', array( 'fields' => 'all' ) );
	$cat       = $cats ? $cats[0] : null;
	$has_price = (float) $product->get_price() > 0;
	$buyable   = $has_price && $product->is_purchasable() && $product->is_in_stock();
	$story     = $product->get_description();
	$story_t   = $product->get_meta( '_cn_story_title' );
	$era_line  = trim( $product->get_meta( '_cn_era' ) . ( $product->get_meta( '_cn_year' ) ? '، ' . $product->get_meta( '_cn_year' ) : '' ), '، ' );
	?>
	<main id="main-content" tabindex="-1" class="wrap page-main">
		<nav class="breadcrumbs" aria-label="مسیر"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span>›</span><a href="<?php echo esc_url( $shop_url ); ?>">ویترین کالاها</a><?php if ( $cat ) : ?><span>›</span><a href="<?php echo esc_url( get_term_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a><?php endif; ?></nav>
		<?php woocommerce_output_all_notices(); ?>

		<section class="product-detail">
			<div class="detail-gallery">
				<div class="detail-image<?php echo $ids ? ' has-photo' : ' no-product-photo'; ?>" data-gallery>
					<?php if ( $ids ) : ?>
						<?php $first = wp_get_attachment_image_src( $ids[0], 'woocommerce_single' ); ?>
						<img class="detail-photo" data-product-photo src="<?php echo esc_url( $first[0] ); ?>" alt="<?php echo esc_attr( 'رو، ' . $product->get_name() ); ?>">
						<?php if ( count( $ids ) > 1 ) : ?><button class="image-zoom" type="button" aria-label="نمایش روی دیگر" data-flip>↻</button><?php endif; ?>
						<button type="button" class="photo-zoom" data-zoom>نمای بزرگ</button>
						<span class="image-caption">رو</span>
					<?php else : ?>
						<span class="image-caption">عکس این نمونه هنوز اضافه نشده است</span>
					<?php endif; ?>
				</div>
				<?php if ( count( $ids ) > 1 ) : ?>
					<div class="gallery-controls">
						<?php foreach ( $ids as $i => $id ) :
							$label = $labels[ $i ] ?? 'عکس ' . classicnav_fa_digits( $i + 1 );
							$mid   = wp_get_attachment_image_src( $id, 'woocommerce_single' );
							$full  = wp_get_attachment_image_src( $id, 'full' );
							$thumb = wp_get_attachment_image_src( $id, 'woocommerce_gallery_thumbnail' );
							?>
							<button type="button" class="gallery-side" aria-pressed="<?php echo 0 === $i ? 'true' : 'false'; ?>" data-side-src="<?php echo esc_url( $mid[0] ); ?>" data-side-full="<?php echo esc_url( $full[0] ); ?>" data-side-label="<?php echo esc_attr( $label ); ?>" data-side-alt="<?php echo esc_attr( $label . '، ' . $product->get_name() ); ?>"><img src="<?php echo esc_url( $thumb[0] ); ?>" alt=""> <span><?php echo esc_html( $label ); ?></span></button>
						<?php endforeach; ?>
					</div>
				<?php elseif ( $ids ) : ?>
					<?php $full = wp_get_attachment_image_src( $ids[0], 'full' ); ?>
					<span hidden data-side-src="<?php echo esc_url( $first[0] ); ?>" data-side-full="<?php echo esc_url( $full[0] ); ?>" data-side-label="رو" data-side-alt="<?php echo esc_attr( 'رو، ' . $product->get_name() ); ?>"></span>
				<?php endif; ?>
			</div>

			<div class="detail-info">
				<?php if ( $era_line ) : ?><p class="detail-era"><?php echo esc_html( $era_line ); ?></p><?php endif; ?>
				<h1><?php echo esc_html( $product->get_name() ); ?></h1>
				<?php if ( $product->get_short_description() ) : ?><p><?php echo wp_kses_post( $product->get_short_description() ); ?></p><?php endif; ?>

				<?php $rows = classicnav_spec_rows( $product ); if ( $rows ) : ?>
					<h2 class="spec-heading">شناسنامه‌ی کالا</h2>
					<dl class="spec-list"><?php foreach ( $rows as $k => $v ) : ?><div><dt><?php echo esc_html( $k ); ?></dt><dd><?php echo esc_html( $v ); ?></dd></div><?php endforeach; ?></dl>
				<?php endif; ?>

				<div class="detail-price">
					<div><span class="price-kicker">قیمت این نمونه</span><strong><?php echo esc_html( $product->is_in_stock() ? classicnav_price_label( $product ) : 'فروخته شد' ); ?></strong></div>
				</div>

				<?php if ( $buyable ) : ?>
					<?php woocommerce_template_single_add_to_cart(); ?>
					<p class="shipping-note">ارسال رایگان با پست پیشتاز به سراسر ایران؛ پرداخت با درگاه یا کارت به کارت.</p>
				<?php elseif ( $product->is_in_stock() ) : ?>
					<p class="shipping-note">قیمت این نمونه را بپرسید:</p>
					<?php echo classicnav_ask_links( $product->get_name() ); // phpcs:ignore ?>
				<?php else : ?>
					<p class="shipping-note">این نمونه فروخته شده است. اگر نمونه‌ی مشابه می‌خواهید، بپرسید:</p>
					<?php echo classicnav_ask_links( $product->get_name() ); // phpcs:ignore ?>
				<?php endif; ?>
			</div>
		</section>

		<?php if ( $story ) : ?>
			<section class="cn-story-full" id="story" aria-labelledby="story-title">
				<h2 id="story-title"><?php echo esc_html( $story_t ? $story_t : 'قصه‌ی این قطعه' ); ?></h2>
				<?php echo wp_kses_post( wpautop( $story ) ); ?>
			</section>
		<?php endif; ?>

		<?php if ( $ids ) : ?>
			<dialog id="photo-viewer" aria-label="نمای بزرگ عکس کالا"><form method="dialog"><button autofocus>بستن</button><button type="button" data-enlarge aria-pressed="false">بزرگ‌نمایی</button></form><div class="photo-viewport"><img alt=""></div></dialog>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
