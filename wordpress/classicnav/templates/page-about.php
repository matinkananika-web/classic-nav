<?php
/**
 * Template Name: درباره‌ی ما
 */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main-content" tabindex="-1" class="wrap page-main"><nav class="breadcrumbs"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span>›</span><span>درباره‌ی ما</span></nav><section class="about-hero"><span class="eyebrow"><i></i> درباره‌ی کلاسیک ناو</span><h1>جمع‌آوریِ پول،<br><em>گردآوریِ قصه‌هاست.</em></h1><p>کلاسیک ناو ویترینی از سکه، اسکناس، مدال و اشیای کلکسیونی و آنتیک ایرانی است؛ همراه با قصه‌ی کوتاهی از روزگاری که هر قطعه در آن به گردش بود.</p><a class="button button-dark" href="<?php echo esc_url( classicnav_shop_url() ); ?>">رفتن به ویترین <span>←</span></a></section><section class="about-columns"><article><h2>خرید از ویترین</h2><p>فروش کالاهای درج‌شده در ویترین به‌صورت تک‌فروشی انجام می‌شود. برای هماهنگی موجودی، جزئیات همان نمونه را بررسی کنید و سفارش را از سبد خرید ادامه دهید.</p></article><article><h2>یک نکته‌ی روشن</h2><p>کلاسیک ناو فقط فروشنده است و از مردم سکه یا اسکناس نمی‌خرد. پاسخ به پرسش‌های مربوط به قیمت‌گذاریِ اشیای شخصی از مسیر خرید انجام نمی‌شود.</p></article><article><h2>ارسال و ارتباط</h2><p>ارسال با پست پیشتاز به سراسر ایران و رایگان است. برای ادامه‌ی سفارش، سبد خرید بالای صفحه را باز کنید. برای هر سؤالی از این راه‌ها با ما در تماس باشید:</p><ul class="contact-list"><li><a href="<?php echo esc_url( classicnav_whatsapp_url() ); ?>" target="_blank" rel="noopener noreferrer">واتس‌اپ</a></li><li><a href="<?php echo esc_url( classicnav_telegram_url() ); ?>" target="_blank" rel="noopener noreferrer">تلگرام</a></li><li><a href="tel:+<?php echo esc_attr( classicnav_phone() ); ?>">تماس <bdi dir="ltr"><?php echo esc_html( classicnav_phone_display() ); ?></bdi></a></li><li><a href="<?php echo esc_url( classicnav_instagram_url() ); ?>" target="_blank" rel="noopener noreferrer">اینستاگرام</a></li></ul></article></section><?php while ( have_posts() ) : the_post(); if ( get_the_content() ) : ?><div class="entry"><?php the_content(); ?></div><?php endif; endwhile; ?><section class="faq" aria-labelledby="faq-title"><h2 id="faq-title">پرسش‌های رایج</h2>
<details><summary>پول سفارش را چطور بپردازم؟</summary><p>با کارت به کارت. بعد از ثبت سفارش، موجودی را تأیید می‌کنیم و شماره‌ی کارت در صفحه‌ی سبد خرید نشان داده می‌شود. عکس رسید را همان‌جا بارگذاری کنید. تا پیش از تأیید، مبلغی واریز نکنید.</p></details>
<details><summary>ارسال چطور است و هزینه دارد؟</summary><p>همه‌ی سفارش‌ها با پست پیشتاز به هر شهری از ایران فرستاده می‌شوند و هزینه‌ی ارسال با کلاسیک ناو است.</p></details>
<details><summary>از کجا بدانم کالا اصل است؟</summary><p>اصالت هر قطعه را ضمانت می‌کنیم. اگر کالایی که خریده‌اید اصل نباشد، کل پولتان برمی‌گردد.</p></details>
<details><summary>اگر کالا را نخواستم، پس می‌گیرید؟</summary><p>نه. چون هر قطعه تک است و عکس رو و پشتش پیش از خرید در سایت هست، کالای فروخته‌شده پس گرفته نمی‌شود. تنها استثنا، کالایی است که اصل نباشد.</p></details>
<details><summary>سکه یا اسکناس من را می‌خرید؟</summary><p>نه. کلاسیک ناو فقط فروشنده است و از مردم سکه یا اسکناس نمی‌خرد.</p></details>
</section></main>
<?php
get_footer();
