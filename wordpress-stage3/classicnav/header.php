<?php defined( 'ABSPATH' ) || exit; ?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="<?php echo in_array( classicnav_page_key(), array( 'home', 'museum' ), true ) ? '#480e1d' : '#ffffff'; ?>">
	<link rel="icon" type="image/svg+xml" href="<?php echo esc_url( classicnav_asset( 'mark.svg' ) ); ?>">
	<link rel="preload" as="font" type="font/woff2" crossorigin href="<?php echo esc_url( classicnav_asset( 'Vazirmatn-fa.woff2' ) ); ?>">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?> data-page="<?php echo esc_attr( classicnav_page_key() ); ?>">
<?php wp_body_open(); ?>
<a class="skip-link" href="#main-content">رفتن به محتوای اصلی</a>
<?php
$cart_url = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/' );
$bag      = count( classicnav_bag() );
?>
<div data-site-header><header class="site-header"><div class="wrap header-inner">
    <button class="icon-button mobile-menu-button" type="button" aria-label="باز کردن فهرست" aria-expanded="false" aria-controls="mobile-nav" data-menu-toggle><span class="hamburger"><i></i><i></i><i></i></span></button>
    <nav class="main-nav" aria-label="فهرست اصلی"><?php classicnav_nav(); ?></nav>
    <a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="کلاسیک ناو، صفحه‌ی اصلی"><?php echo classicnav_logo( '' ); // phpcs:ignore ?></a>
    <div class="header-actions"><a class="icon-button account-link" aria-label="<?php echo is_user_logged_in() ? 'حساب من' : 'ورود یا ساخت حساب'; ?>" href="<?php echo esc_url( classicnav_account_url() ); ?>"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="8.5" r="3.8"/><path d="M4.5 20.5c1.2-3.6 4-5.4 7.5-5.4s6.3 1.8 7.5 5.4"/></svg></a><a class="icon-button bag" aria-label="سبد خرید، <?php echo esc_attr( classicnav_number( $bag ) ); ?> کالا" href="<?php echo esc_url( $cart_url ); ?>"> <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 7h16l1 14H3zM8 9V6a4 4 0 0 1 8 0v3"/></svg><small id="bagCount" aria-hidden="true"<?php echo $bag ? '' : ' hidden'; ?>><?php echo esc_html( classicnav_number( $bag ) ); ?></small></a><button class="icon-button" type="button" aria-label="جست‌وجو" data-open-search><?php echo classicnav_icon( 'find' ); // phpcs:ignore ?></button><button class="icon-button saved-trigger" type="button" aria-label="علاقه‌مندی‌ها" data-open-saved<?php echo classicnav_new_home() ? ' data-stay' : ' hidden'; ?>><?php echo classicnav_icon( 'saved' ); // phpcs:ignore ?><span data-save-count aria-label="تعداد ذخیره‌شده"></span></button></div>
  </div><div id="mobile-nav" class="mobile-nav" data-mobile-nav hidden><?php classicnav_nav( 'mobile' ); ?></div></header>
  <div id="bagAnnouncement" class="visually-hidden" role="status" aria-atomic="true"></div>
  <aside id="bagMessage" aria-label="وضعیت سبد خرید" hidden><span></span><a href="<?php echo esc_url( $cart_url ); ?>">دیدن سبد خرید</a><button type="button" aria-label="بستن پیام">×</button></aside>
  <dialog class="site-dialog" data-search-dialog aria-labelledby="search-title"><form method="dialog" class="dialog-top"><strong id="search-title">جست‌وجو در ویترین</strong><button class="icon-button" aria-label="بستن" value="close">×</button></form><label class="search-field"><?php echo classicnav_icon( 'find' ); // phpcs:ignore ?><input type="search" aria-label="نام، دوره، سریال یا کد کالا" placeholder="نام، دوره، سریال یا کد کالا…" autocomplete="off" data-search-input></label><div class="search-results" data-search-results></div><a class="dialog-footer-link" href="<?php echo esc_url( classicnav_shop_url() ); ?>">مشاهده‌ی همه‌ی کالاها ←</a></dialog>
  <dialog class="site-dialog saved-dialog" data-saved-dialog aria-labelledby="saved-title"><form method="dialog" class="dialog-top"><strong id="saved-title">علاقه‌مندی‌ها</strong><button class="icon-button" aria-label="بستن" value="close">×</button></form><div class="saved-results" data-saved-results></div></dialog></div>
