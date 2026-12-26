<?php
/**
 * توابع کمکی قالب: عدد و قیمت، نشانی صفحه‌ها، منو، کارت کالا و آیکون‌ها.
 */

defined( 'ABSPATH' ) || exit;

/** عدد لاتین را به رقم فارسی تبدیل می‌کند. */
function classicnav_fa_digits( $text ) {
	return strtr( (string) $text, array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ) );
}

/** عدد با جداکننده‌ی هزارگان فارسی. */
function classicnav_number( $n ) {
	return classicnav_fa_digits( number_format( (float) $n, 0, '.', '٬' ) );
}

function classicnav_money( $amount ) {
	return classicnav_number( $amount ) . ' تومان';
}

function classicnav_price_label( array $item ) {
	return $item['archive'] ? 'آرشیو' : ( $item['price'] ? classicnav_money( $item['price'] ) : 'استعلام قیمت' );
}

/* ---- نشانی‌ها ---- */

function classicnav_asset( $path ) {
	return get_template_directory_uri() . '/assets/' . $path;
}

/** نشان سایت؛ روی مخمل صفحه‌ی اول و موزه، نسخه‌ی روشن آن. مرورگر اندازه‌ی مناسب نمایشگر را برمی‌دارد. */
function classicnav_logo( $alt ) {
	$file = classicnav_asset( 'coin-scene/logo' . ( in_array( classicnav_page_key(), array( 'home', 'museum' ), true ) ? '-light' : '' ) );
	return sprintf( '<img src="%1$s.webp" srcset="%1$s-456.webp 456w, %1$s.webp 900w" sizes="152px" alt="%2$s" width="900" height="253">', esc_url( $file ), esc_attr( $alt ) );
}

function classicnav_shop_url() {
	return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
}

function classicnav_account_url() {
	return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
}

function classicnav_page_url_by_template( $template, $fallback = '' ) {
	static $found = array();
	if ( ! isset( $found[ $template ] ) ) {
		$pages              = get_pages( array( 'meta_key' => '_wp_page_template', 'meta_value' => $template, 'number' => 1 ) );
		$found[ $template ] = $pages ? get_permalink( $pages[0] ) : '';
	}
	return $found[ $template ] ? $found[ $template ] : $fallback;
}

function classicnav_stories_url( $id = '' ) {
	$url = classicnav_page_url_by_template( 'templates/page-stories.php', home_url( '/' ) );
	return $id ? add_query_arg( 'story', rawurlencode( $id ), $url ) : $url;
}

function classicnav_contact_url() {
	return classicnav_page_url_by_template( 'templates/page-contact.php', home_url( '/' ) );
}

/** راه‌های تماس؛ از «نمایش › سفارشی‌سازی» قابل تغییر است. */
function classicnav_phone() {
	return preg_replace( '/\D+/', '', classicnav_en_digits( get_theme_mod( 'classicnav_whatsapp', '989125251251' ) ) );
}

/** ۹۸۹۱۲۵۲۵۱۲۵۱ → ۰۹۱۲ ۵۲۵ ۱۲۵۱ */
function classicnav_phone_display() {
	$local = preg_replace( '/^98/', '0', classicnav_phone() );
	return classicnav_fa_digits( preg_replace( '/^(\d{4})(\d{3})(\d{4})$/', '$1 $2 $3', $local ) );
}

function classicnav_whatsapp_url( $text = '' ) {
	return 'https://wa.me/' . classicnav_phone() . ( $text ? '?text=' . rawurlencode( $text ) : '' );
}

function classicnav_telegram_url( $text = '' ) {
	return 'https://t.me/' . rawurlencode( ltrim( trim( (string) get_theme_mod( 'classicnav_telegram', 'classicnav' ) ), '@' ) ) . ( $text ? '?text=' . rawurlencode( $text ) : '' );
}

function classicnav_instagram_url() {
	return 'https://www.instagram.com/' . rawurlencode( ltrim( trim( (string) get_theme_mod( 'classicnav_instagram', 'classic.nav' ) ), '@' ) ) . '/';
}

/* ---- منو ---- */

/** نام صفحه برای سبک‌ها و منو. */
function classicnav_page_key() {
	if ( is_front_page() ) {
		return 'home';
	}
	if ( function_exists( 'is_woocommerce' ) ) {
		if ( is_product() ) {
			return 'product';
		}
		if ( is_shop() || is_product_taxonomy() ) {
			return 'shop';
		}
		if ( is_cart() || is_checkout() ) {
			return 'cart';
		}
		if ( is_account_page() ) {
			return 'account';
		}
	}
	foreach ( array( 'stories' => 'story', 'guide' => 'guide', 'about' => 'about', 'contact' => 'contact', 'museum' => 'museum' ) as $file => $key ) {
		if ( is_page_template( "templates/page-{$file}.php" ) ) {
			return $key;
		}
	}
	return 'page';
}

/** پیوندهای منو: فهرست ساخته‌شده در پیشخوان، یا همان چهار پیوند سایت. */
function classicnav_nav_items() {
	static $items = null;
	if ( null !== $items ) {
		return $items;
	}
	// موزه با چیدمان تازه‌ی صفحه‌ی اصلی به منو می‌آید؛ مگر مدیر خودش آن را در فهرستش گذاشته باشد.
	$museum = classicnav_new_home() ? classicnav_museum_url() : '';
	$shop   = classicnav_shop_url();
	$items = array();
	if ( has_nav_menu( 'primary' ) ) {
		$menu = wp_get_nav_menu_items( get_nav_menu_locations()['primary'] );
		_wp_menu_item_classes_by_context( $menu );
		foreach ( (array) $menu as $link ) {
			if ( ! $link->menu_item_parent ) {
				$items[] = array( $link->title, $link->url, in_array( 'current-menu-item', (array) $link->classes, true ), untrailingslashit( $link->url ) === untrailingslashit( $shop ) );
			}
		}
		if ( $museum && ! in_array( untrailingslashit( $museum ), array_map( 'untrailingslashit', array_column( $items, 1 ) ), true ) ) {
			$items[] = array( 'موزه', $museum, 'museum' === classicnav_page_key(), false );
		}
		return $items;
	}
	$page = classicnav_page_key();
	$all  = array(
		array( 'ویترین', $shop, 'shop' ),
		array( 'قصه‌ها', classicnav_page_url_by_template( 'templates/page-stories.php' ), 'story' ),
		array( 'موزه', $museum, 'museum' ),
		array( 'راهنمای اصالت', classicnav_page_url_by_template( 'templates/page-guide.php' ), 'guide' ),
		array( 'درباره‌ی ما', classicnav_page_url_by_template( 'templates/page-about.php' ), 'about' ),
	);
	foreach ( $all as [ $title, $url, $key ] ) {
		if ( $url ) {
			$items[] = array( $title, $url, $page === $key, 'shop' === $key );
		}
	}
	return $items;
}

/** $where: main بالای صفحه با منوی کشویی، mobile منوی گوشی، footer پایین صفحه. */
function classicnav_nav( $where = 'main' ) {
	$groups = 'footer' === $where ? array() : classicnav_shop_groups();
	$html   = '';
	foreach ( classicnav_nav_items() as [ $title, $url, $current, $is_shop ] ) {
		$now = $current && 'footer' !== $where ? ' aria-current="page"' : '';
		$url = esc_url( $url );
		$t   = esc_html( $title );
		if ( 'mobile' === $where ) {
			$html .= "<a href=\"{$url}\"{$now}>{$t}<span>←</span></a>";
			if ( $is_shop && $groups ) {
				$html .= '<div class="mobile-groups">';
				foreach ( $groups as $g ) {
					$html .= sprintf( '<a href="%s">%s</a>', esc_url( $g['url'] ), esc_html( $g['title'] ) );
				}
				$html .= '</div>';
			}
		} elseif ( 'main' === $where && $is_shop && $groups ) {
			$html .= "<div class=\"nav-drop\"><a href=\"{$url}\"{$now} aria-haspopup=\"true\">{$t}<svg class=\"nav-caret\" aria-hidden=\"true\" viewBox=\"0 0 12 12\"><path d=\"M3 4.5 6 7.5 9 4.5\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.5\" stroke-linecap=\"round\" stroke-linejoin=\"round\"/></svg></a><div class=\"nav-menu\" aria-label=\"دسته‌های ویترین\">";
			foreach ( $groups as $i => $g ) {
				$html .= sprintf( '<a href="%s" style="--i:%d"><span>%s</span><small>%s</small></a>', esc_url( $g['url'] ), $i, esc_html( $g['title'] ), esc_html( classicnav_number( $g['count'] ) ) );
			}
			$html .= '</div></div>';
		} else {
			$html .= "<a href=\"{$url}\"{$now}>{$t}</a>";
		}
	}
	foreach ( 'footer' === $where ? classicnav_footer_links() : array() as [ $title, $url ] ) {
		$html .= sprintf( '<a href="%s">%s</a>', esc_url( $url ), esc_html( $title ) );
	}
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- بالا امن شده است.
}

/** کاری که افزونه‌ی فروشگاه از نسخه‌ی ۲٫۱ بلد است؛ با نسخه‌ی قدیمی‌تر (وسط به‌روزرسانی یا بازگشت) صفحه بسته نمی‌شود. */
function classicnav_shop_call( string $name, $else, ...$args ) {
	return function_exists( $name ) ? $name( ...$args ) : $else;
}

/** پیوندهایی که فقط پایین صفحه‌اند. مجله و آرشیو فقط وقتی می‌آیند که محتوا داشته باشند و در «سئو › قالب عنوان و توضیح» خاموش نشده باشند. */
function classicnav_footer_links(): array {
	$links = array();
	if ( function_exists( 'cns_seo_options' ) && 'yes' === cns_seo_options()['footer'] ) {
		$links = array( array( 'آرشیو فروش', cns_sold_url() ), array( 'مجله‌ی کلاسیک ناو', cns_journal_url() ) );
	}
	$links[] = array( 'پیگیری سفارش', function_exists( 'cns_track_url' ) ? cns_track_url() : '' );
	// صفحه‌ای که مدیر خودش در منو گذاشته، پایین سایت دو بار نمی‌آید.
	$menu = array_map( 'untrailingslashit', array_column( classicnav_nav_items(), 1 ) );
	return array_filter( $links, fn( $link ) => '' !== $link[1] && ! in_array( untrailingslashit( $link[1] ), $menu, true ) );
}
// گزارش «بدون لینک داخلی» و بررسی لینک خراب، این پیوندها را هم می‌شناسند.
add_filter( 'cns_linked_urls', fn( $urls ) => array_merge( (array) $urls, array_column( classicnav_nav_items(), 1 ), array_column( classicnav_footer_links(), 1 ) ) );

/* ---- انتخاب تعداد ---- */

/** فقط برای کالایی که بیش از یک عدد موجود دارد؛ وگرنه خالی. */
function classicnav_quantity( array $item, $now = 1 ) {
	if ( ! $item['checkout'] || $item['max'] < 2 ) {
		return '';
	}
	$now = max( 1, min( (int) $now, $item['max'] ) );
	return sprintf(
		'<div class="cn-qty" data-qty="%1$s" data-max="%2$d" data-value="%3$d" role="group" aria-label="%4$s"><button type="button" data-step="-1" aria-label="یک عدد کمتر"%5$s>−</button><output aria-live="polite">%6$s</output><button type="button" data-step="1" aria-label="یک عدد بیشتر"%7$s>+</button></div>',
		esc_attr( $item['id'] ),
		$item['max'],
		$now,
		esc_attr( 'تعداد ' . $item['name'] ),
		disabled( $now, 1, false ),
		esc_html( classicnav_number( $now ) ),
		disabled( $now, $item['max'], false )
	);
}

/* ---- کارت کالا ---- */

/** $first: ردیف اول صفحه که همان لحظه دیده می‌شود؛ بقیه وقتی به آن‌ها نزدیک شوید بارگذاری می‌شوند. */
function classicnav_thumbnail( array $item, $decorative = false, $first = false ) {
	if ( ! $item['thumb'] ) {
		return '<span class="collectible-image missing-photo">عکس در دسترس نیست</span>';
	}
	return sprintf( '<img class="collectible-image product-photo" src="%s" alt="%s"%s decoding="async">', esc_url( $item['thumb'] ), $decorative ? '' : esc_attr( $item['name'] ), $first ? '' : ' loading="lazy"' );
}

/** $state: وضعیت کالا هم زیر قیمت بیاید (صفحه‌ی اصلی تازه)؛ کارت ویترین همان است که بود. */
function classicnav_card( array $item, $first = false, $state = false ) {
	$url = esc_url( $item['url'] );
	classicnav_quiet( 'card' );
	ob_start();
	?>
<article class="product-card"><?php classicnav_card_hook( 'woocommerce_before_shop_loop_item', $item ); ?>
      <?php classicnav_card_hook( 'woocommerce_before_shop_loop_item_title', $item ); ?><a class="card-image-link" href="<?php echo $url; // phpcs:ignore ?>" aria-label="<?php echo esc_attr( 'جزئیات ' . $item['name'] ); ?>"><?php echo classicnav_thumbnail( $item, false, $first ); // phpcs:ignore ?></a>
      <button type="button" class="save-button" data-save="<?php echo esc_attr( $item['id'] ); ?>" aria-label="افزودن به علاقه‌مندی‌ها" aria-pressed="false"><?php echo classicnav_icon( 'saved' ); // phpcs:ignore ?></button>
      <div class="card-meta"><span><?php echo esc_html( $item['era'] ); ?></span><?php echo '' !== $item['era'] && '' !== $item['year'] ? '<i></i>' : ''; ?><span><?php echo esc_html( $item['year'] ); ?></span></div><h3><a href="<?php echo $url; // phpcs:ignore ?>"><?php echo esc_html( $item['name'] ); ?></a></h3><?php classicnav_card_hook( 'woocommerce_shop_loop_item_title', $item ); ?>
      <?php if ( $item['serial'] ) : ?><p class="card-serial">سریال <bdi><?php echo esc_html( $item['serial'] ); ?></bdi></p><?php endif; ?>
      <?php classicnav_card_hook( 'woocommerce_after_shop_loop_item_title', $item ); ?><div class="card-purchase"><div class="card-price"><strong><?php echo esc_html( classicnav_price_label( $item ) ); ?></strong></div><?php if ( $state && ( $item['price'] || $item['archive'] ) ) : ?><span class="card-state"><?php echo esc_html( classicnav_state_label( $item ) ); ?></span><?php endif; ?><?php if ( $item['checkout'] ) : ?><button type="button" class="buy" data-buy="<?php echo esc_attr( $item['id'] ); ?>" data-title="<?php echo esc_attr( $item['name'] ); ?>">افزودن به سبد خرید</button><?php else : ?><a class="buy" href="<?php echo $url; // phpcs:ignore ?>"><?php echo $item['price'] ? 'مشاهدهٔ کالا' : 'استعلام قیمت'; ?></a><?php endif; ?></div><?php classicnav_card_hook( 'woocommerce_after_shop_loop_item', $item ); ?>
    </article>
	<?php
	return ob_get_clean();
}

/* ---- آیکون‌ها ---- */

function classicnav_icon( $name ) {
	$icons = array(
		'whatsapp'  => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4.2 20l1.1-4A8.6 8.6 0 1 1 8.6 19z"/><path d="M9 8.4c.2-.5.7-.6 1-.3l.8 1.6c.1.3 0 .6-.3.9l-.4.4a6 6 0 0 0 2.9 2.9l.4-.4c.3-.3.6-.4.9-.3l1.6.8c.3.3.2.8-.3 1-1.2.8-3.3.3-5.1-1.5S8.2 9.6 9 8.4z"/></svg>',
		'telegram'  => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M21 4 3 11.2l6.4 2.2L18 7.6l-6.6 7.2 6 4.6z"/><path d="M9.4 13.4 10 19l2.6-3"/></svg>',
		'instagram' => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9.1"/><circle cx="12" cy="12" r="4"/><circle cx="17.4" cy="6.6" r=".8" fill="currentColor" stroke="none"/></svg>',
		'coin'      => '<svg viewBox="0 0 120 120" fill="none" aria-hidden="true"><circle cx="60" cy="60" r="46"/><circle cx="60" cy="60" r="38" stroke-dasharray="1.5 5.2"/><path d="M60 38c8 8 14 14 14 22a14 14 0 0 1-28 0c0-8 6-14 14-22Z"/><path d="M60 46v28M50 62c4 1 7 3.5 10 7 3-3.5 6-6 10-7"/></svg>',
		'frame'     => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5.5h16v13H4z"/><circle cx="12" cy="12" r="3.2"/></svg>',
		'check'     => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5.5 12.500 4.300 4.300 8.700-9.300"/></svg>',
		'find'      => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="10.8" cy="10.8" r="7.2"/><path d="m16.2 16.2 4.7 4.7"/></svg>',
		'saved'     => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5.2 20.8V4.7A1.7 1.7 0 0 1 7 3h10a1.7 1.7 0 0 1 1.8 1.7v16.1L12 16.6Z"/></svg>',
	);
	return $icons[ $name ] ?? '';
}
