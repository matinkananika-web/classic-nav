<?php
/**
 * فیلم پنج‌فصلی سکه‌ها. روی صفحه‌ی اصلی قبلی، هر حرکت اسکرول یک فصل جلو می‌رود؛ در موزه (free) صفحه مثل هر صفحه‌ی دیگری
 * اسکرول می‌شود و صحنه دنبال آن می‌آید.
 */
defined( 'ABSPATH' ) || exit;
$free = ! empty( $args['free'] );
?>
    <section class="film-track" data-film<?php echo $free ? ' data-free' : ''; ?> aria-label="داستان کلاسیک ناو">
      <div class="film-stage">
        <picture class="film-still">
          <source media="(max-width: 700px)" srcset="<?php echo esc_url( classicnav_asset( 'coin-scene/still_phone.webp' ) ); ?>">
          <img src="<?php echo esc_url( classicnav_asset( 'coin-scene/still.webp' ) ); ?>" alt="سکه‌ی نقره با نقش شیر و خورشید روی مخمل زرشکی" loading="lazy">
        </picture>
        <canvas data-coin-canvas aria-hidden="true"></canvas>
        <button type="button" class="film-spin" data-coin-spin aria-label="چرخاندن سکه"></button>

        <div class="chapter chapter-open" data-chapter>
          <h1><span>هر سکه،</span> <span>یک قصه</span></h1>
          <div class="chapter-foot">
            <p><?php echo $free ? 'موزه کلاسیک ناو، پنج سکه و پنج فصل' : 'سکه‌ها، اسکناس‌ها و مدال‌های قدیمی ایران'; ?></p>
            <a class="film-button" href="<?php echo esc_url( classicnav_shop_url() ); ?>">تماشای ویترین</a>
            <a class="film-link" href="#our-story" data-film-next>داستان ما</a>
          </div>
        </div>

        <article class="chapter chapter-start" id="our-story" data-chapter>
          <img class="chapter-coin" src="<?php echo esc_url( classicnav_asset( 'home/coin-ahmad-front.webp' ) ); ?>" alt="" loading="lazy" width="852" height="856">
          <h2>روزی توی جیب خودمان بود.</h2>
          <p>با این پول‌ها نان خریدند، کرایه دادند و عیدی گرفتند. بعد کم‌کم از کار افتادند و رفتند ته کشوی پدربزرگ‌ها.</p>
          <?php echo classicnav_film_link( 'coin-ahmad' ); // phpcs:ignore ?>
        </article>

        <article class="chapter chapter-end" data-chapter>
          <img class="chapter-coin" src="<?php echo esc_url( classicnav_asset( 'home/coin-reza-front.webp' ) ); ?>" alt="" loading="lazy" width="856" height="856">
          <h2>پنج هزار دینار، فقط نیم تومان بود.</h2>
          <p><?php echo classicnav_film_price( 'coin-reza' ); // phpcs:ignore ?></p>
          <?php echo classicnav_film_link( 'coin-reza' ); // phpcs:ignore ?>
        </article>

        <article class="chapter chapter-start" data-chapter>
          <img class="chapter-coin" src="<?php echo esc_url( classicnav_asset( 'home/gold-mashhad-front.webp' ) ); ?>" alt="" loading="lazy" width="1207" height="1207">
          <h2>ما قصه‌شان را تعریف می‌کنیم.</h2>
          <p>کلاسیک ناو ویترین سکه و اسکناس قدیمی ایران است. کنار هر قطعه نوشته‌ایم مال کدام دوره است، نقش رویش چه می‌گوید و قیمتش چقدر است.</p>
          <div class="film-links"><?php if ( classicnav_item( 'id', 'gold-mashhad' ) ) : ?><a class="film-link" href="<?php echo esc_url( classicnav_stories_url( 'gold-mashhad' ) ); ?>">قصه‌ی این سکه</a><?php endif; ?><a class="film-link" href="<?php echo esc_url( classicnav_stories_url() ); ?>">همه‌ی قصه‌ها</a></div>
        </article>

        <article class="chapter chapter-last" data-chapter>
          <img class="chapter-coin" src="<?php echo esc_url( classicnav_asset( 'home/series-five-rial-reverse-sample.webp' ) ); ?>" alt="" loading="lazy" width="1042" height="1024">
          <h2>قصه‌ی بعدی، توی دست شماست.</h2>
          <a class="film-button" href="<?php echo esc_url( classicnav_shop_url() ); ?>">تماشای ویترین</a>
        </article>
      </div>
    </section>
