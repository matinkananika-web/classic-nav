<?php
/**
 * ویترین: دسته‌ها، جست‌وجو، فیلترها و شبکه‌ی کالاها. فیلتر و مرتب‌سازی در theme.js است.
 *
 * @version 8.6.0
 */
defined( 'ABSPATH' ) || exit;
classicnav_quiet( 'main', 'loop' );
get_header( 'shop' );
$category = is_product_category() ? classicnav_category_key( get_queried_object() ) : '';
$filters  = array( 'coin' => 'سکه‌ها', 'banknote' => 'اسکناس‌ها', 'error' => 'خطای ضرب', 'set' => 'مجموعه', 'medal' => 'مدال‌ها' ) + classicnav_extra_categories();
?>
<main id="main-content" tabindex="-1" class="wrap page-main"><?php do_action( 'woocommerce_before_main_content' ); ?><nav class="breadcrumbs"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span>›</span><span>ویترین کالاها</span></nav>
  <header class="page-title"><h1>ویترین</h1><p>هر قطعه با مشخصات و قیمت خودش.</p></header><?php do_action( 'woocommerce_shop_loop_header' ); ?>
  <section class="catalog-tools" aria-label="جست‌وجو و فیلتر کالاها">
    <div class="filters" role="group" aria-label="دسته‌بندی کالاها"><button class="filter active" data-filter="all" aria-pressed="true">همه</button><?php foreach ( $filters as $key => $label ) : ?><button class="filter" data-filter="<?php echo esc_attr( $key ); ?>" aria-pressed="false"><?php echo esc_html( $label ); ?></button><?php endforeach; ?></div>
    <div class="catalog-bar">
      <label class="catalog-field catalog-search"><span class="visually-hidden">جست‌وجو</span><input type="search" data-catalog-search placeholder="جست‌وجوی نام، دوره، سال یا سریال…" autocomplete="off" value="<?php echo esc_attr( get_search_query( false ) ); ?>"></label>
      <details class="catalog-more"><summary>فیلتر<span data-filter-count></span></summary>
        <div class="catalog-panel">
          <label class="catalog-field"><span>دوره</span><select data-era-filter><option value="all">همه‌ی دوره‌ها</option></select></label>
          <label class="catalog-field"><span>شاه</span><select data-ruler-filter><option value="all">همهٔ شاهان</option></select></label>
          <fieldset class="price-range"><legend>بازه‌ی قیمت (تومان)</legend><label><span class="visually-hidden">حداقل قیمت</span><input type="number" inputmode="numeric" min="0" step="1000000" data-price-min placeholder="از"></label><span aria-hidden="true">تا</span><label><span class="visually-hidden">حداکثر قیمت</span><input type="number" inputmode="numeric" min="0" step="1000000" data-price-max placeholder="تا"></label></fieldset>
        </div>
      </details>
      <label class="catalog-field catalog-sort"><span class="visually-hidden">مرتب‌سازی</span><select id="sort-products" aria-label="مرتب‌سازی کالاها"><option value="featured">پیشنهادی</option><option value="low">ارزان‌تر</option><option value="high">گران‌تر</option></select></label>
    </div>
    <div class="catalog-status"><p class="catalog-count" data-result-count aria-live="polite"></p><button type="button" data-clear hidden>پاک کردن فیلترها</button></div>
  </section>
  <?php classicnav_notices(); do_action( 'woocommerce_before_shop_loop' ); ?><div class="product-grid shop-grid" data-shop-grid data-category="<?php echo esc_attr( $category ); ?>"><?php
	$shown = 0;
	foreach ( classicnav_items() as $item ) {
		if ( ! $item['archive'] ) {
			$shown++;
			do_action( 'woocommerce_shop_loop' );
			echo classicnav_card( $item ); // phpcs:ignore
		}
	}
	?></div><p class="empty-state" data-empty hidden>با این فیلترها کالایی پیدا نشد؛ فیلترها را تغییر دهید.</p><?php if ( ! $shown ) { do_action( 'woocommerce_no_products_found' ); } do_action( 'woocommerce_after_shop_loop' ); do_action( 'woocommerce_after_main_content' ); ?>
</main>
<?php
do_action( 'woocommerce_sidebar' );
get_footer( 'shop' );
