<?php defined( 'ABSPATH' ) || exit; ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#ffffff">
	<link rel="icon" type="image/svg+xml" href="<?php echo esc_url( get_template_directory_uri() . '/assets/mark.svg' ); ?>">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main-content">رفتن به محتوای اصلی</a>
<?php
$logo     = get_template_directory_uri() . '/assets/coin-scene/logo.webp';
$cart_url = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/' );
$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$find     = '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>';
?>
<header class="site-header"><div class="wrap header-inner">
	<button class="icon-button mobile-menu-button" type="button" aria-label="باز کردن فهرست" aria-expanded="false" aria-controls="mobile-nav" data-menu-toggle><span class="hamburger"><i></i><i></i><i></i></span></button>
	<nav class="main-nav" aria-label="فهرست اصلی"><?php classicnav_nav(); ?></nav>
	<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="کلاسیک ناو، صفحه‌ی اصلی"><img src="<?php echo esc_url( $logo ); ?>" alt="" width="900" height="253"></a>
	<div class="header-actions">
		<?php if ( function_exists( 'wc_get_page_permalink' ) ) : ?>
		<a class="icon-button account-link" aria-label="<?php echo is_user_logged_in() ? 'حساب من' : 'ورود یا ساخت حساب'; ?>" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="8.5" r="3.8"/><path d="M4.5 20.5c1.2-3.6 4-5.4 7.5-5.4s6.3 1.8 7.5 5.4"/></svg></a>
		<?php endif; ?>
		<a class="icon-button bag" aria-label="سبد خرید" href="<?php echo esc_url( $cart_url ); ?>"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 7h16l1 14H3zM8 9V6a4 4 0 0 1 8 0v3"/></svg><?php echo classicnav_bag_count_markup(); // phpcs:ignore ?></a>
		<button class="icon-button" type="button" aria-label="جست‌وجو" data-open-search><?php echo $find; // phpcs:ignore ?></button>
	</div>
</div>
<div id="mobile-nav" class="mobile-nav" data-mobile-nav hidden><?php classicnav_nav(); ?></div>
</header>
<dialog class="site-dialog" data-search-dialog aria-labelledby="search-title">
	<form method="dialog" class="dialog-top"><strong id="search-title">جست‌وجو در ویترین</strong><button class="icon-button" aria-label="بستن" value="close">×</button></form>
	<form class="cn-search" role="search" method="get" action="<?php echo esc_url( $shop_url ); ?>">
		<label class="visually-hidden" for="cn-search-input">نام، دوره، سال یا سریال</label>
		<input id="cn-search-input" type="search" name="s" placeholder="نام، دوره، سال یا سریال…" autocomplete="off">
		<input type="hidden" name="post_type" value="product">
		<button type="submit">جست‌وجو</button>
	</form>
</dialog>
