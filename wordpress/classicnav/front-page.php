<?php
/**
 * صفحه‌ی اصلی: سکه‌ی متحرک روی مخمل، جمله‌ی آغاز، تازه‌های ویترین، یک خط «اون موقع» و سه قول خرید.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$scene    = get_template_directory_uri() . '/assets/coin-scene/';
$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$stories  = classicnav_page_url_by_template( 'templates/page-stories.php', $shop_url );
?>
<main id="main-content" tabindex="-1">
	<div class="scene">
		<picture>
			<source media="(max-width: 700px)" srcset="<?php echo esc_url( $scene . 'still_phone.webp' ); ?>">
			<img src="<?php echo esc_url( $scene . 'still.webp' ); ?>" alt="سکه‌ی نقره با نقش شیر و خورشید روی مخمل زرشکی">
		</picture>
		<canvas data-coin-canvas aria-hidden="true"></canvas>
		<button type="button" data-coin-spin aria-label="چرخاندن سکه"></button>
	</div>

	<section class="opening">
		<h1>هر سکه، یک قصه</h1>
		<p>سکه‌ها و اسکناس‌های قدیمی ایران</p>
		<a href="<?php echo esc_url( $shop_url ); ?>">تماشای ویترین</a>
	</section>

	<?php
	$new = function_exists( 'wc_get_products' ) ? wc_get_products( array(
		'status'       => 'publish',
		'limit'        => 16,
		'orderby'      => 'date',
		'order'        => 'DESC',
		'stock_status' => 'instock',
	) ) : array();
	// فقط کالاهایی که قیمت و عکس دارند، چهار تای آخر.
	$new = array_slice( array_values( array_filter( $new, fn( $p ) => (float) $p->get_price() > 0 && $p->get_image_id() ) ), 0, 4 );
	if ( $new ) :
		?>
		<section class="home-new wrap" aria-labelledby="home-new-title">
			<div class="home-head">
				<h2 id="home-new-title">تازه‌های ویترین</h2>
				<a class="text-link" href="<?php echo esc_url( $shop_url ); ?>">همه‌ی کالاها</a>
			</div>
			<div class="product-grid" data-featured>
				<?php foreach ( $new as $product ) { echo classicnav_card( $product ); } // phpcs:ignore ?>
			</div>
		</section>
	<?php endif; ?>

	<section class="home-then" aria-labelledby="home-then-title">
		<p class="home-then-year">۱۳۶۰</p>
		<h2 id="home-then-title">حدود سیصدوپنجاه اسکناسِ صدریالی، یک سکه‌ی تمام بهار آزادی بود.</h2>
		<p>هر قطعه‌ی ویترین قصه‌ی کوتاهی از روزگار خودش دارد.</p>
		<a class="text-link" href="<?php echo esc_url( $stories ); ?>">خواندن قصه‌ها</a>
	</section>

	<?php if ( ! is_user_logged_in() && function_exists( 'wc_get_page_permalink' ) ) : ?>
		<section class="join wrap" aria-labelledby="join-title">
			<div class="join-card">
				<div class="join-copy">
					<h2 id="join-title">حساب خودتان را بسازید</h2>
					<p>با شماره‌ی موبایل یا ایمیل، در کمتر از یک دقیقه. رمز لازم نیست؛ هر بار یک کد برایتان می‌فرستیم.</p>
					<ul>
						<li>پیگیری همه‌ی سفارش‌ها در یک جا</li>
						<li>آدرس‌تان ذخیره می‌شود و دوباره نمی‌نویسید</li>
						<li>خرید سریع‌تر، بدون پر کردن دوباره‌ی فرم</li>
					</ul>
				</div>
				<div class="join-actions">
					<a class="join-button" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">ساخت حساب</a>
					<a class="join-link" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">حساب دارم، وارد می‌شوم</a>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<section class="home-promise wrap" aria-label="خرید از کلاسیک ناو">
		<div><h3>قیمت کنار عکس</h3><p>قیمت بیشتر قطعه‌ها کنار عکسشان نوشته شده؛ بقیه را با واتس‌اپ، تلگرام یا فرم تماس بپرسید.</p></div>
		<div><h3>ضمانت اصالت</h3><p>اگر قطعه‌ای که خریده‌اید اصل نباشد، کل پولتان برمی‌گردد.</p></div>
		<div><h3>ارسال رایگان</h3><p>با پست پیشتاز به هر شهری از ایران؛ هزینه‌ی ارسال با ماست.</p></div>
	</section>
</main>
<?php
get_footer();
