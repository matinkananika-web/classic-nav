<?php
/**
 * ویترین و صفحه‌ی دسته‌ها: جست‌وجو، فیلترهای همان دسته و ۲۴ کالا در هر مرحله. همه‌چیز سمت سرور ساخته می‌شود؛
 * theme.js فقط بخش‌های data-part را بدون بارگذاری دوباره‌ی صفحه عوض می‌کند.
 *
 * @version 8.6.0
 */
defined( 'ABSPATH' ) || exit;
classicnav_quiet( 'main', 'loop' );
$state   = classicnav_shop_state();
$found   = classicnav_shop_results();
$term    = $state['term'];
$filters = classicnav_shop_filters( $term );
$options = $filters && function_exists( 'cns_find_options' ) ? classicnav_filter_options( $state, $filters ) : array();
$shelves = classicnav_shelves( array( 'coin', 'banknote', 'error', 'set', 'medal' ) );
$home    = classicnav_shop_link( array( 'term' => null, 'q' => '', 'specs' => array(), 'min' => null, 'max' => null, 'sort' => 'featured', 'page' => 1 ) );
$subs    = classicnav_shop_subcategories( $term );
$active  = $term ? array_merge( array( $term->term_id ), get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) : array();
$row_ids = array_map( fn( $s ) => $s['term']->term_id, $shelves );
$active  = array_values( array_intersect( $active, $row_ids ) )[0] ?? 0; // زیردسته‌ای که در ردیف نیست، مادرش روشن می‌ماند.
$used    = count( $state['specs'] ) + ( null !== $state['min'] || null !== $state['max'] ? 1 : 0 ) + ( $subs && $subs['now'] ? 1 : 0 );
$wrong   = null !== $state['min'] && null !== $state['max'] && $state['min'] > $state['max'];
$last    = $state['page'] + $state['span'] - 1;
[ $title, $text ] = classicnav_shop_heading( $term );

classicnav_is_part() || get_header( 'shop' );
?>
<main id="main-content" tabindex="-1" class="wrap page-main" data-shop data-title="<?php echo esc_attr( wp_get_document_title() ); ?>"><?php do_action( 'woocommerce_before_main_content' ); ?><nav class="breadcrumbs"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span>›</span><span>ویترین کالاها</span></nav>
  <header class="page-title" data-part="title"><h1><?php echo esc_html( $title ); ?></h1><p><?php echo esc_html( $text ); ?></p><?php echo classicnav_shop_topics( $subs, $term ); // phpcs:ignore ?></header><?php do_action( 'woocommerce_shop_loop_header' ); ?>
  <section class="catalog-tools" aria-label="جست‌وجو و فیلتر کالاها">
    <nav class="filters" aria-label="دسته‌بندی کالاها"><a class="filter<?php echo $term ? '' : ' active'; ?>" href="<?php echo esc_url( $home ); ?>"<?php echo $term ? '' : ' aria-current="page"'; ?>>همه</a><?php foreach ( $shelves as $shelf ) : $on = $shelf['term']->term_id === $active; ?><a class="filter<?php echo $on ? ' active' : ''; ?>" href="<?php echo esc_url( get_term_link( $shelf['term'] ) ); ?>"<?php echo $on ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $shelf['label'] ); ?></a><?php endforeach; ?></nav>
    <form class="catalog-bar" method="get" role="search" action="<?php echo esc_url( $term ? get_term_link( $term ) : $home ); ?>" data-shop-form data-home="<?php echo esc_url( $home ); ?>">
      <label class="catalog-field catalog-search"><span class="visually-hidden">جست‌وجو</span><input type="search" name="q" data-catalog-search placeholder="جست‌وجوی نام، دوره، سال یا سریال…" autocomplete="off" value="<?php echo esc_attr( $state['q'] ); ?>"></label>
      <details class="catalog-more"><summary>فیلتر<span data-part="used"><?php echo $used ? ' (' . esc_html( classicnav_number( $used ) ) . ')' : ''; ?></span></summary>
        <div class="catalog-panel">
          <div class="cn-selects" data-part="selects"><?php if ( $subs ) : ?><label class="catalog-field"><span>زیردسته</span><select data-subcategory><option value="<?php echo esc_url( get_term_link( $subs['parent'] ) ); ?>">همه‌ی <?php echo esc_html( $subs['parent']->name ); ?></option><?php foreach ( $subs['terms'] as $sub ) : ?><option value="<?php echo esc_url( get_term_link( $sub ) ); ?>"<?php selected( $sub->term_id, $subs['now'] ); ?>><?php echo esc_html( $sub->name ); ?></option><?php endforeach; ?></select></label>
          <?php endif; foreach ( $options as $key => $values ) : ?><label class="catalog-field"><span><?php echo esc_html( $filters[ $key ] ); ?></span><select name="<?php echo esc_attr( classicnav_filter_name( $key ) ); ?>"><option value=""><?php echo esc_html( array( 'era' => 'همه‌ی دوره‌ها', 'ruler' => 'همهٔ پادشاهان' )[ $key ] ?? 'همه' ); ?></option><?php foreach ( $values as $value ) : ?><option<?php selected( $value, $state['specs'][ $key ] ?? '' ); ?>><?php echo esc_html( $value ); ?></option><?php endforeach; ?></select></label>
          <?php endforeach; ?></div><fieldset class="price-range"><legend>بازه‌ی قیمت (تومان)</legend><label><span class="visually-hidden">حداقل قیمت</span><input type="number" name="min" inputmode="numeric" min="0" step="any" data-price-min placeholder="از" value="<?php echo esc_attr( (string) $state['min'] ); ?>"></label><span aria-hidden="true">تا</span><label><span class="visually-hidden">حداکثر قیمت</span><input type="number" name="max" inputmode="numeric" min="0" step="any" data-price-max placeholder="تا" value="<?php echo esc_attr( (string) $state['max'] ); ?>"></label></fieldset>
        </div>
      </details>
      <label class="catalog-field catalog-sort"><span class="visually-hidden">مرتب‌سازی</span><select id="sort-products" name="sort" aria-label="مرتب‌سازی کالاها"><option value="">پیشنهادی</option><option value="low"<?php selected( $state['sort'], 'low' ); ?>>ارزان‌تر</option><option value="high"<?php selected( $state['sort'], 'high' ); ?>>گران‌تر</option><?php if ( 'new' === $state['sort'] ) : ?><option value="new" selected>تازه‌ترین</option><?php endif; ?></select></label>
      <noscript><button class="button button-dark">نمایش نتیجه</button></noscript>
    </form>
    <div class="catalog-status"><p class="catalog-count" data-result-count aria-live="polite" data-part="count"><?php echo esc_html( $wrong ? 'حداقل قیمت باید کمتر از حداکثر یا برابر با آن باشد.' : classicnav_number( $found['total'] ) . ' کالا' ); ?></p><span data-part="clear"><button type="button" data-clear<?php echo $used || $term || '' !== $state['q'] ? '' : ' hidden'; ?>>پاک کردن فیلترها</button></span></div>
  </section>
  <?php classicnav_notices(); do_action( 'woocommerce_before_shop_loop' ); ?><h2 class="visually-hidden">کالاها</h2><div data-part="before"><?php if ( $state['page'] > 1 ) : ?><p class="cn-before"><a class="text-link" rel="prev" href="<?php echo esc_url( classicnav_shop_link( array( 'page' => $state['page'] - 1 ) ) ); ?>">کالاهای قبلی</a></p><?php endif; ?></div><div class="product-grid shop-grid" data-shop-grid data-part="grid"><?php
	foreach ( classicnav_items( $found['ids'] ) as $i => $item ) {
		do_action( 'woocommerce_shop_loop' );
		echo classicnav_card( $item, $i < 4 && ! classicnav_is_part() ); // phpcs:ignore
	}
	?></div><p class="empty-state" data-empty<?php echo $found['ids'] ? ' hidden' : ''; ?>>با این فیلترها کالایی پیدا نشد؛ فیلترها را تغییر دهید.</p><div class="cn-more" data-part="more"><?php echo classicnav_more( $last, $found['pages'], fn( $n ) => classicnav_shop_link( array( 'page' => $n ) ) ); // phpcs:ignore ?></div><?php if ( ! $found['ids'] ) { do_action( 'woocommerce_no_products_found' ); } do_action( 'woocommerce_after_shop_loop' ); do_action( 'woocommerce_after_main_content' ); ?>
</main>
<?php
if ( ! classicnav_is_part() ) {
	do_action( 'woocommerce_sidebar' );
	get_footer( 'shop' );
}
