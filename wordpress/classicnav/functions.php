<?php
/**
 * قالب کلاسیک ناو.
 */

defined( 'ABSPATH' ) || exit;

define( 'CLASSICNAV_VERSION', '1.2.0' );

require get_template_directory() . '/inc/helpers.php';
require get_template_directory() . '/inc/product-fields.php';
require get_template_directory() . '/inc/contact.php';
require get_template_directory() . '/inc/catalog.php';

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'classicnav', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'woocommerce', array(
		'thumbnail_image_width' => 720,
		'single_image_width'    => 1400,
	) );
	register_nav_menus( array(
		'primary' => 'فهرست اصلی',
	) );
} );

// ظاهر پیش‌فرض ووکامرس را برمی‌داریم تا فقط سبک خود قالب دیده شود.
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

add_action( 'wp_enqueue_scripts', function () {
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'classicnav-site', $uri . '/assets/site.css', array(), CLASSICNAV_VERSION );
	wp_enqueue_style( 'classicnav-white', $uri . '/assets/white.css', array( 'classicnav-site' ), CLASSICNAV_VERSION );
	wp_enqueue_style( 'classicnav-theme', get_stylesheet_uri(), array( 'classicnav-white' ), CLASSICNAV_VERSION );
	wp_enqueue_script( 'classicnav', $uri . '/assets/theme.js', array(), CLASSICNAV_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );

	if ( is_front_page() ) {
		wp_enqueue_style( 'classicnav-home', $uri . '/assets/coin-scene/home.css', array( 'classicnav-white' ), CLASSICNAV_VERSION );
		wp_enqueue_script( 'classicnav-scene', $uri . '/assets/coin-scene/scene.js', array(), CLASSICNAV_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_add_inline_script( 'classicnav-scene', 'window.CLASSICNAV_SCENE_BASE=' . wp_json_encode( $uri . '/assets/coin-scene/' ) . ';', 'before' );
	}
} );

// شمارنده‌ی سبد خرید در هدر بعد از افزودن کالا به‌روز می‌شود.
add_filter( 'woocommerce_add_to_cart_fragments', function ( $fragments ) {
	$fragments['small.cn-bag-count'] = classicnav_bag_count_markup();
	return $fragments;
} );

// هر کالا تک است: از هر نمونه یک عدد در هر سفارش.
add_filter( 'woocommerce_is_sold_individually', '__return_true' );

// تعداد کالا در هر صفحه‌ی ویترین.
add_filter( 'loop_shop_per_page', fn() => 24 );

// تنظیمات قابل ویرایش از «نمایش › سفارشی‌سازی».
add_action( 'customize_register', function ( WP_Customize_Manager $c ) {
	$c->add_section( 'classicnav_contact', array(
		'title'    => 'راه‌های تماس کلاسیک ناو',
		'priority' => 30,
	) );
	$fields = array(
		'classicnav_whatsapp' => array( 'شماره‌ی واتس‌اپ', 'با کد کشور و بدون صفر و فاصله، مثل 989121234567' ),
		'classicnav_telegram' => array( 'نام کاربری تلگرام', 'بدون @، مثل classicnav' ),
		'classicnav_email'    => array( 'ایمیل دریافت پیام‌های فرم تماس', 'خالی بماند، به ایمیل مدیر سایت فرستاده می‌شود.' ),
	);
	foreach ( $fields as $id => [ $label, $help ] ) {
		$c->add_setting( $id, array(
			'type'              => 'theme_mod',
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
