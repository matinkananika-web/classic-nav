<?php
/**
 * صفحه‌ی اصلی: داستان سکه‌ها، تازه‌های ویترین، روزگارها، ساخت حساب و قول‌ها.
 */
defined( 'ABSPATH' ) || exit;

// چیدمان تازه‌ای که مدیر در «نمایش › صفحه‌ی اصلی» منتشر کرده؛ تا آن وقت، همین صفحه می‌ماند.
if ( classicnav_new_home() ) {
	get_header();
	echo '<main id="main-content" tabindex="-1" data-home>';
	foreach ( cns_home_sections() as $section ) {
		classicnav_home_section( $section );
	}
	echo '</main>';
	get_footer();
	return;
}

$new = classicnav_new_items( 8 );
get_header();
?>
<main id="main-content" tabindex="-1">
<?php get_template_part( 'parts/film' ); ?>

    <section class="tray" aria-labelledby="tray-title">
      <div class="wrap tray-head">
        <h2 id="tray-title">تازه‌های ویترین</h2>
        <a class="film-link" href="<?php echo esc_url( classicnav_shop_url() ); ?>">همه‌ی کالاها</a>
      </div>
      <div class="tray-row" data-featured="8" tabindex="0" role="group" aria-label="تازه‌های ویترین، به چپ بکشید"><?php foreach ( $new as $item ) { echo classicnav_card( $item ); } // phpcs:ignore ?></div>
    </section>

    <section class="eras wrap" aria-labelledby="eras-title">
      <h2 id="eras-title">از کدام روزگار؟</h2>
      <ul>
        <li><a href="<?php echo esc_url( classicnav_shop_url() ); ?>?era=%D9%82%D8%A7%D8%AC%D8%A7%D8%B1"><strong>قاجار</strong><span>تا ۱۳۰۴</span><img src="<?php echo esc_url( classicnav_asset( 'home/coin-ahmad-front.webp' ) ); ?>" alt="" loading="lazy" width="852" height="856"></a></li>
        <li><a href="<?php echo esc_url( classicnav_shop_url() ); ?>?era=%D9%BE%D9%87%D9%84%D9%88%DB%8C%20%D8%A7%D9%88%D9%84"><strong>پهلوی اول</strong><span>۱۳۰۴ تا ۱۳۲۰</span><img src="<?php echo esc_url( classicnav_asset( 'home/coin-reza-front.webp' ) ); ?>" alt="" loading="lazy" width="856" height="856"></a></li>
        <li><a href="<?php echo esc_url( classicnav_shop_url() ); ?>?era=%D9%BE%D9%87%D9%84%D9%88%DB%8C%20%D8%AF%D9%88%D9%85"><strong>پهلوی دوم</strong><span>۱۳۲۰ تا ۱۳۵۷</span><img src="<?php echo esc_url( classicnav_asset( 'home/note-young-shah-front.webp' ) ); ?>" alt="" loading="lazy" width="1052" height="492"></a></li>
        <li><a href="<?php echo esc_url( classicnav_shop_url() ); ?>?era=%D8%AC%D9%85%D9%87%D9%88%D8%B1%DB%8C%20%D8%A7%D8%B3%D9%84%D8%A7%D9%85%DB%8C"><strong>جمهوری اسلامی</strong><span>۱۳۵۷ تا امروز</span><img src="<?php echo esc_url( classicnav_asset( 'home/note-ten-thousand-front.webp' ) ); ?>" alt="" loading="lazy" width="1058" height="504"></a></li>
      </ul>
    </section>

    <?php if ( ! is_user_logged_in() ) : ?><section class="join" aria-labelledby="join-title">
      <div class="wrap join-card">
        <div class="join-copy">
          <h2 id="join-title">حساب خودتان را بسازید</h2>
          <p>با شماره‌ی موبایل یا ایمیل، در کمتر از یک دقیقه. رمز لازم نیست؛ هر بار یک کد برایتان می‌فرستیم.</p>
          <ul>
            <li>پیگیری همه‌ی سفارش‌ها در یک جا</li>
            <li>آدرس‌تان ذخیره می‌شود و دوباره نمی‌نویسید</li>
            <li>قطعه‌های دلخواه را نگه دارید</li>
          </ul>
        </div>
        <div class="join-actions">
          <a class="film-button" href="<?php echo esc_url( classicnav_account_url() ); ?>">ساخت حساب</a>
          <a class="film-link" href="<?php echo esc_url( classicnav_account_url() ); ?>">حساب دارم، وارد می‌شوم</a>
        </div>
      </div>
    </section><?php endif; ?>

    <section class="word" aria-labelledby="word-title">
      <div class="wrap word-grid">
        <h2 id="word-title">قول ما به شما</h2>
        <dl>
          <div><dt>قیمت، جلوی چشم</dt><dd>قیمت بیشتر قطعه‌ها کنار عکسشان نوشته شده. بقیه را در دایرکت بپرسید.</dd></div>
          <div><dt>اصل بودن، با ضمانت</dt><dd>اگر قطعه‌ای که خریده‌اید اصل نباشد، کل پولتان برمی‌گردد.</dd></div>
          <div><dt>ارسال، رایگان</dt><dd>با پست پیشتاز به هر شهری از ایران.</dd></div>
          <div><dt>فقط فروشنده‌ایم</dt><dd>از مردم سکه و اسکناس نمی‌خریم.</dd></div>
        </dl>
      </div>
      <div class="wrap nightly">
        <h2>هر شب ساعت ۲۰:۳۰، یک قصه‌ی تازه</h2>
        <a class="film-button" href="<?php echo esc_url( classicnav_instagram_url() ); ?>" target="_blank" rel="noopener noreferrer">دیدن قصه‌ها در اینستاگرام</a>
      </div>
    </section>
  </main>
<?php
get_footer();
