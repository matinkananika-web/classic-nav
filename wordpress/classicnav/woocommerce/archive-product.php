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
$f        = classicnav_catalog_filters();
$active   = count( array_filter( array( $f['era'], $f['ruler'], $f['min'] || $f['max'] ) ) );
$action   = is_product_category() ? get_term_link( get_queried_object() ) : $shop_url;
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

	<form class="cn-catalog" method="get" action="<?php echo esc_url( $action ); ?>" role="search" data-catalog-form>
		<div class="catalog-bar">
			<label class="catalog-field catalog-search"><span class="visually-hidden">جست‌وجو</span><input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="نام، دوره، سال یا سریال…"></label>
			<input type="hidden" name="post_type" value="product">
			<details class="catalog-more"><summary>فیلتر<?php echo $active ? ' (' . esc_html( classicnav_fa_digits( $active ) ) . ')' : ''; ?></summary>
				<div class="catalog-panel">
					<?php foreach ( array( 'era' => array( 'دوره', '_cn_era', 'همه‌ی دوره‌ها' ), 'ruler' => array( 'شاه', '_cn_ruler', 'همه‌ی شاهان' ) ) as $name => [ $label, $key, $all ] ) : ?>
						<label class="catalog-field"><span><?php echo esc_html( $label ); ?></span><select name="cn_<?php echo esc_attr( $name ); ?>">
							<option value=""><?php echo esc_html( $all ); ?></option>
							<?php foreach ( classicnav_meta_values( $key ) as $value ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $f[ $name ], $value ); ?>><?php echo esc_html( $value ); ?></option>
							<?php endforeach; ?>
						</select></label>
					<?php endforeach; ?>
					<fieldset class="price-range"><legend>بازه‌ی قیمت (تومان)</legend>
						<input type="text" inputmode="numeric" name="cn_min" aria-label="حداقل قیمت" placeholder="از" value="<?php echo $f['min'] ? esc_attr( classicnav_fa_digits( $f['min'] ) ) : ''; ?>"><span aria-hidden="true">تا</span><input type="text" inputmode="numeric" name="cn_max" aria-label="حداکثر قیمت" placeholder="تا" value="<?php echo $f['max'] ? esc_attr( classicnav_fa_digits( $f['max'] ) ) : ''; ?>">
					</fieldset>
					<button class="button button-dark" type="submit">نمایش کالاها</button>
				</div>
			</details>
			<label class="catalog-field catalog-sort"><span class="visually-hidden">مرتب‌سازی</span><select name="orderby" data-autosubmit>
				<?php foreach ( $sorts as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $orderby, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select></label>
		</div>
	</form>
	<?php if ( $active || $search ) : ?><p class="cn-clear"><a class="text-link" href="<?php echo esc_url( $action ); ?>">پاک کردن جست‌وجو و فیلترها</a></p><?php endif; ?>

	<?php if ( woocommerce_product_loop() ) : ?>
		<p class="cn-count"><?php echo esc_html( classicnav_fa_digits( (int) $GLOBALS['wp_query']->found_posts ) . ' کالا' ); ?></p>
		<div class="product-grid shop-grid" data-shop-grid>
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
		<p class="empty-state">کالایی با این جست‌وجو یا فیلتر پیدا نشد. <a class="text-link" href="<?php echo esc_url( $shop_url ); ?>">دیدن همه‌ی کالاها</a></p>
	<?php endif; ?>
</main>
<?php
get_footer();
