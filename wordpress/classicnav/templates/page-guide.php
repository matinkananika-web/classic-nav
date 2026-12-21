<?php
/**
 * Template Name: راهنمای اصالت
 */
defined( 'ABSPATH' ) || exit;
get_header();
$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
?>
<main id="main-content" tabindex="-1" class="wrap page-main">
	<header class="page-title guide-title"><div><h1>سکه‌ای در خانه پیدا کرده‌اید؟</h1><p>چند بررسی اولیه برای شناخت بهتر آن؛ اصالت را فقط با یک نشانه نمی‌شود تعیین کرد.</p></div></header>
	<section class="guide-grid">
		<article class="guide-card"><h2>وزن را اندازه بگیرید</h2><p>از ترازوی دقیق استفاده کنید و وزن را با مشخصات همان سال و همان نوع سکه مقایسه کنید. سایش و تفاوت قالب می‌تواند اثر بگذارد.</p></article>
		<article class="guide-card"><h2>قطر و ضخامت</h2><p>با کولیس اندازه بگیرید. اندازه را با مرجع معتبر مقایسه کنید و تنها با شباهت ظاهری تصمیم نگیرید.</p></article>
		<article class="guide-card"><h2>لبه و نوشته‌ها</h2><p>لبه، جزئیات نقش، فاصله‌ی نوشته‌ها و کیفیت ضرب را زیر نور مناسب نگاه کنید؛ به سکه سایش یا خراش اضافه نکنید.</p></article>
	</section>
	<aside class="guide-note"><div><h2>این بررسی‌ها تشخیص قطعی نیستند</h2><p>برای ارزیابی، اطلاعات دقیق هر نمونه را با کاتالوگ تخصصی و نظر کارشناس مجرب بسنجید. عکس سکه را از رو و پشت و کنار نور خوب ثبت کنید.</p></div></aside>
	<div class="guide-actions"><?php echo classicnav_ask_links(); // phpcs:ignore ?><a class="text-link" href="<?php echo esc_url( $shop ); ?>">دیدن ویترین کالاها</a></div>
</main>
<?php
get_footer();
