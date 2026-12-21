<?php
/**
 * ویترین: دسته‌ها، جست‌وجو، مرتب‌سازی و شبکه‌ی کالاها.
 */
defined( 'ABSPATH' ) || exit;
get_header();

$shop_url = wc_get_page_permalink( 'shop' );
$current  = is_product_category() ? get_queried_object()->slug : '';
$cats     = get_terms( array(
	'taxonomy'   => 'product_cat',
	'hide_empty' => true,
	'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
) );
$search   = get_search_query();
$orderby  = isset( $_GET['orderby'] ) ? wc_clean( wp_unslash( $_GET['orderby'] ) ) : 'menu_order'; // phpcs:ignore WordPress.Security.NonceVerification
$sorts    = array(
	'menu_order' => 'پیشنهادی',
	'date'       => 'تازه‌ترین',
	'price'      => 'ارزان‌تر',
	'price-desc' => 'گران‌تر',
);
$title    = is_product_category() ? single_term_title( '', false ) : ( $search ? 'جست‌وجو: ' . $search : 'ویترین' );
?>
<main id="main-content" tabindex="-1" class="wrap page-main">
	<header class="page-title"><h1><?php echo esc_html( $title ); ?></h1><p>هر قطعه با مشخصات و قیمت خودش.</p></header>

	<?php if ( ! is_wp_error( $cats ) && $cats ) : ?>
		<nav class="cn-filters" aria-label="دسته‌بندی کالاها">
			<a href="<?php echo esc_url( $shop_url ); ?>"<?php echo ( ! $current && ! $search ) ? ' aria-current="page"' : ''; ?>>همه</a>
			<?php foreach ( $cats as $cat ) : ?>
				<a href="<?php echo esc_url( get_term_link( $cat ) ); ?>"<?php echo $current === $cat->slug ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $cat->name ); ?></a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>

	<div class="cn-shop-bar">
		<form method="get" action="<?php echo esc_url( $shop_url ); ?>" role="search">
			<label class="visually-hidden" for="cn-shop-search">جست‌وجو</label>
			<input id="cn-shop-search" type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="نام، دوره، سال یا سریال…">
			<input type="hidden" name="post_type" value="product">
		</form>
		<form method="get">
			<label class="visually-hidden" for="cn-sort">مرتب‌سازی</label>
			<select id="cn-sort" name="orderby" data-autosubmit>
				<?php foreach ( $sorts as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $orderby, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php if ( $search ) : ?><input type="hidden" name="s" value="<?php echo esc_attr( $search ); ?>"><input type="hidden" name="post_type" value="product"><?php endif; ?>
			<noscript><button type="submit">مرتب کن</button></noscript>
		</form>
	</div>

	<?php if ( woocommerce_product_loop() ) : ?>
		<p class="cn-count"><?php echo esc_html( classicnav_fa_digits( (int) $GLOBALS['wp_query']->found_posts ) . ' کالا' ); ?></p>
		<div class="product-grid shop-grid">
			<?php
			while ( have_posts() ) {
				the_post();
				$product = wc_get_product( get_the_ID() );
				if ( $product ) {
					echo classicnav_card( $product ); // phpcs:ignore
				}
			}
			?>
		</div>
		<?php woocommerce_pagination(); ?>
	<?php else : ?>
		<p class="empty-state">کالایی با این جست‌وجو پیدا نشد. <a class="text-link" href="<?php echo esc_url( $shop_url ); ?>">دیدن همه‌ی کالاها</a></p>
	<?php endif; ?>
</main>
<?php
get_footer();
