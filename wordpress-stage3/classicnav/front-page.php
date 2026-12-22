<?php
/**
 * صفحه‌ی اصلی: داستان سکه‌ها، تازه‌های ویترین، روزگارها، ساخت حساب و قول‌ها.
 */
defined( 'ABSPATH' ) || exit;

$new  = array_reverse( array_slice( array_filter( classicnav_items(), fn( $i ) => ! $i['archive'] && $i['price'] && $i['photos'] ), -8 ) );
$reza = classicnav_item( 'id', 'coin-reza' );
$link = fn( $id ) => classicnav_item( 'id', $id )['url'] ?? classicnav_shop_url();
get_header();
?>
<main id="main-content" tabindex="-1">
    <section class="film-track" data-film aria-label="داستان کلاسیک ناو">
      <div class="film-stage">
        <picture class="film-still">
          <source media="(max-width: 700px)" srcset="<?php echo esc_url( classicnav_asset( 'coin-scene/still_phone.webp' ) ); ?>">
          <img src="<?php echo esc_url( classicnav_asset( 'coin-scene/still.webp' ) ); ?>" alt="سکه‌ی نقره با نقش شیر و خورشید روی مخمل زرشکی">
        </picture>
        <canvas data-coin-canvas aria-hidden="true"></canvas>
        <button type="button" class="film-spin" data-coin-spin aria-label="چرخاندن سکه"></button>

        <div class="chapter chapter-open" data-chapter>
          <h1><span>هر سکه،</span> <span>یک قصه</span></h1>
          <div class="chapter-foot">
            <p>سکه‌ها، اسکناس‌ها و مدال‌های قدیمی ایران</p>
            <a class="film-button" href="<?php echo esc_url( classicnav_shop_url() ); ?>">تماشای ویترین</a>
            <a class="film-link" href="#our-story" data-film-next>داستان ما</a>
          </div>
        </div>

        <article class="chapter chapter-start" id="our-story" data-chapter>
          <img class="chapter-coin" src="<?php echo esc_url( classicnav_asset( 'home/coin-ahmad-front.webp' ) ); ?>" alt="" loading="lazy" width="852" height="856">
          <h2>روزی توی جیب خودمان بود.</h2>
          <p>با این پول‌ها نان خریدند، کرایه دادند و عیدی گرفتند. بعد کم‌کم از کار افتادند و رفتند ته کشوی پدربزرگ‌ها.</p>
          <a class="film-link" href="<?php echo esc_url( $link( 'coin-ahmad' ) ); ?>">دیدن این سکه</a>
        </article>

        <article class="chapter chapter-end" data-chapter>
          <img class="chapter-coin" src="<?php echo esc_url( classicnav_asset( 'home/coin-reza-front.webp' ) ); ?>" alt="" loading="lazy" width="856" height="856">
          <h2>پنج هزار دینار، فقط نیم تومان بود.</h2>
          <p>امروز یک نمونه‌ی ۱۳۰۸ از همین پول، در ویترین ما <strong data-price-of="coin-reza"><?php echo esc_html( $reza && $reza['price'] ? classicnav_money( $reza['price'] ) : '۱۷٬۰۰۰٬۰۰۰ تومان' ); ?></strong> است.</p>
          <a class="film-link" href="<?php echo esc_url( $link( 'coin-reza' ) ); ?>">دیدن این سکه</a>
        </article>

        <article class="chapter chapter-start" data-chapter>
          <img class="chapter-coin" src="<?php echo esc_url( classicnav_asset( 'home/gold-mashhad-front.webp' ) ); ?>" alt="" loading="lazy" width="1207" height="1207">
          <h2>ما قصه‌شان را تعریف می‌کنیم.</h2>
          <p>کلاسیک ناو ویترین سکه و اسکناس قدیمی ایران است. کنار هر قطعه نوشته‌ایم مال کدام دوره است، نقش رویش چه می‌گوید و قیمتش چقدر است.</p>
          <div class="film-links"><a class="film-link" href="<?php echo esc_url( classicnav_stories_url( 'gold-mashhad' ) ); ?>">قصه‌ی این سکه</a><a class="film-link" href="<?php echo esc_url( classicnav_stories_url() ); ?>">همه‌ی قصه‌ها</a></div>
        </article>

        <article class="chapter chapter-last" data-chapter>
          <img class="chapter-coin" src="<?php echo esc_url( classicnav_asset( 'home/series-five-rial-reverse-sample.webp' ) ); ?>" alt="" loading="lazy" width="1042" height="1024">
          <h2>قصه‌ی بعدی، توی دست شماست.</h2>
          <a class="film-button" href="<?php echo esc_url( classicnav_shop_url() ); ?>">تماشای ویترین</a>
        </article>
      </div>
    </section>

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
