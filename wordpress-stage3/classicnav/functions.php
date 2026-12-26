<?php
/**
 * قالب کلاسیک ناو.
 *
 * ظاهر این قالب باید مو به مو همان سایت اصلی بماند: site.css، white.css و home.css همان سبک‌های سایت‌اند
 * (قلم در site.css سه تکه شده است) و film.js و scene.js همان فیلم، با بارگذاری مرحله‌ای. تغییر مخصوص وردپرس فقط در
 * style.css و theme.js می‌آید.
 */

defined( 'ABSPATH' ) || exit;

define( 'CLASSICNAV_VERSION', '3.1.0' );

require get_template_directory() . '/inc/helpers.php';
require get_template_directory() . '/inc/catalog.php';
require get_template_directory() . '/inc/images.php';
require get_template_directory() . '/inc/items.php';
require get_template_directory() . '/inc/product.php';
require get_template_directory() . '/inc/wc-hooks.php';
require get_template_directory() . '/inc/bag.php';
require get_template_directory() . '/inc/checkout.php';
require get_template_directory() . '/inc/account.php';
require get_template_directory() . '/inc/journal.php';
require get_template_directory() . '/inc/head.php';
require get_template_directory() . '/inc/crawl.php';
require get_template_directory() . '/inc/schema.php';
require get_template_directory() . '/inc/contact.php';
require get_template_directory() . '/inc/home.php';

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'woocommerce', array(
		'thumbnail_image_width' => 380,
		'single_image_width'    => 1400,
	) );
	register_nav_menus( array( 'primary' => 'فهرست اصلی' ) );
} );
add_filter( 'woocommerce_get_image_size_thumbnail', fn() => array( 'width' => 380, 'height' => '', 'crop' => 0 ) );
add_filter( 'woocommerce_get_image_size_gallery_thumbnail', fn() => array( 'width' => 160, 'height' => '', 'crop' => 0 ) );

// ظاهر پیش‌فرض ووکامرس و وردپرس را برمی‌داریم تا فقط سبک خود سایت دیده شود.
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
add_filter( 'emoji_svg_url', '__return_false' );

add_action( 'wp_enqueue_scripts', function () {
	$v = CLASSICNAV_VERSION;
	wp_enqueue_style( 'classicnav-site', classicnav_asset( 'site.css' ), array(), $v );
	wp_enqueue_style( 'classicnav-white', classicnav_asset( 'white.css' ), array( 'classicnav-site' ), $v );
	$defer = array( 'strategy' => 'defer', 'in_footer' => true );
	wp_enqueue_script( 'classicnav', classicnav_asset( 'theme.js' ), array(), $v, $defer );
	wp_add_inline_script( 'classicnav', 'window.CLASSIC_NAV=' . wp_json_encode( array(
		'bag'      => classicnav_bag(),
		'ajax'     => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( 'cn_bag' ) : '',
		'items'    => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( 'cn_items' ) : '',
		'shop'     => classicnav_shop_url(),
		'checkout' => function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : '',
	) + classicnav_visitor_config(), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );

	$film = classicnav_has_film();
	$new  = classicnav_new_home() && in_array( classicnav_page_key(), array( 'home', 'museum' ), true );
	if ( $film || $new ) {
		wp_enqueue_style( 'classicnav-home', classicnav_asset( 'coin-scene/home.css' ), array( 'classicnav-white' ), $v );
	}
	if ( $film ) {
		wp_enqueue_script( 'classicnav-film', classicnav_asset( 'coin-scene/film.js' ), array( 'classicnav' ), $v, $defer );
		wp_enqueue_script( 'classicnav-scene', classicnav_asset( 'coin-scene/scene.js' ), array( 'classicnav-film' ), $v, $defer );
		wp_add_inline_script( 'classicnav-scene', 'window.CLASSICNAV_SCENE_BASE=' . wp_json_encode( classicnav_asset( 'coin-scene/' ) ) . ';', 'before' );
	}
	if ( $new ) {
		wp_enqueue_style( 'classicnav-sections', classicnav_asset( 'coin/home.css' ), array( 'classicnav-home' ), $v );
		if ( ! $film ) {
			wp_enqueue_script( 'classicnav-coin', classicnav_asset( 'coin/coin.js' ), array( 'classicnav' ), $v, $defer );
			wp_enqueue_script( 'classicnav-sections', classicnav_asset( 'coin/home.js' ), array( 'classicnav' ), $v, $defer );
		}
	}
	wp_enqueue_style( 'classicnav-theme', get_stylesheet_uri(), array( 'classicnav-white' ), $v );
	if ( 'product' === classicnav_page_key() ) {
		wp_enqueue_style( 'classicnav-product', classicnav_asset( 'product/product.css' ), array( 'classicnav-theme' ), $v );
		wp_enqueue_script( 'classicnav-product', classicnav_asset( 'product/product.js' ), array( 'classicnav' ), $v, $defer );
	}
	if ( classicnav_is_flow() ) {
		wp_enqueue_style( 'classicnav-order', classicnav_asset( 'order/order.css' ), array( 'classicnav-theme' ), $v );
		wp_enqueue_script( 'classicnav-order', classicnav_asset( 'order/order.js' ), array( 'classicnav' ), $v, $defer );
	}
} );

// سبک‌های بلوک فقط برای برگه‌هایی که خودتان در ویرایشگر می‌سازید بارگذاری شوند.
add_action( 'wp_enqueue_scripts', function () {
	if ( 'page' === classicnav_page_key() && is_singular() ) {
		return;
	}
	foreach ( array( 'wp-block-library', 'wp-block-library-theme', 'global-styles', 'classic-theme-styles', 'wc-blocks-style' ) as $handle ) {
		wp_dequeue_style( $handle );
	}
	// سبد و گالری با theme.js کار می‌کنند؛ اسکریپت‌های خود ووکامرس فقط در پرداخت و حساب لازم‌اند.
	if ( function_exists( 'is_checkout' ) && ! is_checkout() && ! is_account_page() ) {
		foreach ( array( 'wc-add-to-cart', 'woocommerce', 'wc-cart-fragments', 'wc-single-product', 'wc-cart' ) as $handle ) {
			wp_dequeue_script( $handle );
		}
	}
}, 100 );

// تنظیمات قابل ویرایش از «نمایش › سفارشی‌سازی».
add_action( 'customize_register', function ( WP_Customize_Manager $c ) {
	$c->add_section( 'classicnav_contact', array(
		'title'    => 'راه‌های تماس کلاسیک ناو',
		'priority' => 30,
	) );
	$fields = array(
		'classicnav_whatsapp'  => array( 'شماره‌ی تماس و واتس‌اپ', 'با کد کشور و بدون صفر و فاصله، مثل 989121234567', '989125251251' ),
		'classicnav_telegram'  => array( 'نام کاربری تلگرام', 'بدون @', 'classicnav' ),
		'classicnav_instagram' => array( 'نام کاربری اینستاگرام', 'بدون @', 'classic.nav' ),
		'classicnav_email'     => array( 'ایمیل دریافت پیام‌های فرم تماس', 'خالی بماند، به ایمیل مدیر سایت فرستاده می‌شود.', '' ),
	);
	foreach ( $fields as $id => [ $label, $help, $default ] ) {
		$c->add_setting( $id, array(
			'type'              => 'theme_mod',
			'default'           => $default,
			'sanitize_callback' => 'classicnav_email' === $id ? 'sanitize_email' : 'sanitize_text_field',
		) );
		$c->add_control( $id, array(
			'label'       => $label,
			'description' => $help,
			'section'     => 'classicnav_contact',
			'type'        => 'text',
		) );
	}
} );
