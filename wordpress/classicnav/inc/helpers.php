<?php
/**
 * توابع کمکی قالب.
 */

defined( 'ABSPATH' ) || exit;

/** عدد لاتین را به رقم فارسی تبدیل می‌کند. */
function classicnav_fa_digits( $text ) {
	return strtr( (string) $text, array_combine( range( 0, 9 ), array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ) ) );
}

/** قیمت به تومان با جداکننده‌ی هزارگان. */
function classicnav_money( $amount ) {
	return classicnav_fa_digits( number_format( (float) $amount ) ) . ' تومان';
}

/** برچسب قیمت روی کارت و صفحه‌ی کالا. */
function classicnav_price_label( WC_Product $product ) {
	$price = $product->get_price();
	return ( '' !== $price && (float) $price > 0 ) ? classicnav_money( $price ) : 'استعلام قیمت';
}

function classicnav_whatsapp_url( $text = '' ) {
	$number = preg_replace( '/\D+/', '', (string) get_theme_mod( 'classicnav_whatsapp', '' ) );
	if ( ! $number ) {
		return '';
	}
	return 'https://wa.me/' . $number . ( $text ? '?text=' . rawurlencode( $text ) : '' );
}

function classicnav_telegram_url() {
	$user = ltrim( trim( (string) get_theme_mod( 'classicnav_telegram', '' ) ), '@' );
	return $user ? 'https://t.me/' . rawurlencode( $user ) : '';
}

function classicnav_page_url_by_template( $template, $fallback = '' ) {
	$pages = get_pages( array(
		'meta_key'   => '_wp_page_template',
		'meta_value' => $template,
		'number'     => 1,
	) );
	return $pages ? get_permalink( $pages[0] ) : $fallback;
}

function classicnav_contact_url() {
	return classicnav_page_url_by_template( 'templates/page-contact.php', home_url( '/' ) );
}

/** پیوندهای فهرست اصلی وقتی فهرستی در پیشخوان ساخته نشده است. */
function classicnav_fallback_nav() {
	$items = array(
		array( 'ویترین', function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) ),
		array( 'قصه‌ها', classicnav_page_url_by_template( 'templates/page-stories.php' ) ),
		array( 'راهنمای اصالت', classicnav_page_url_by_template( 'templates/page-guide.php' ) ),
		array( 'درباره‌ی ما', classicnav_page_url_by_template( 'templates/page-about.php' ) ),
		array( 'تماس', classicnav_page_url_by_template( 'templates/page-contact.php' ) ),
	);
	$current = home_url( add_query_arg( array() ) );
	foreach ( $items as [ $title, $url ] ) {
		if ( ! $url ) {
			continue;
		}
		$is_current = untrailingslashit( strtok( $current, '?' ) ) === untrailingslashit( $url );
		printf( '<a href="%s"%s>%s</a>', esc_url( $url ), $is_current ? ' aria-current="page"' : '', esc_html( $title ) );
	}
}

function classicnav_nav() {
	if ( has_nav_menu( 'primary' ) ) {
		wp_nav_menu( array(
			'theme_location' => 'primary',
			'container'      => false,
			'items_wrap'     => '%3$s',
			'depth'          => 1,
			'fallback_cb'    => false,
			'walker'         => new Classicnav_Link_Walker(),
		) );
	} else {
		classicnav_fallback_nav();
	}
}

/** فهرست را به‌صورت پیوندهای ساده (بدون ul و li) می‌سازد تا با سبک قالب جور باشد. */
class Classicnav_Link_Walker extends Walker_Nav_Menu {
	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$current = in_array( 'current-menu-item', (array) $item->classes, true ) ? ' aria-current="page"' : '';
		$output .= sprintf( '<a href="%s"%s>%s</a>', esc_url( $item->url ), $current, esc_html( $item->title ) );
	}
	public function end_el( &$output, $item, $depth = 0, $args = null ) {}
}

function classicnav_bag_count_markup() {
	$count = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
	return sprintf( '<small class="cn-bag-count"%s>%s</small>', $count ? '' : ' hidden', esc_html( classicnav_fa_digits( $count ) ) );
}

/** عکس کارت کالا. */
function classicnav_card_image( WC_Product $product ) {
	$id = $product->get_image_id();
	if ( ! $id ) {
		return '<span class="collectible-image missing-photo">عکس در دسترس نیست</span>';
	}
	return wp_get_attachment_image( $id, 'woocommerce_thumbnail', false, array(
		'class'    => 'collectible-image product-photo',
		'alt'      => $product->get_name(),
		'loading'  => 'lazy',
		'decoding' => 'async',
	) );
}

/** کارت کالا، همان ساختار سایت قبلی. */
function classicnav_card( WC_Product $product ) {
	$url    = get_permalink( $product->get_id() );
	$era    = $product->get_meta( '_cn_era' );
	$year   = $product->get_meta( '_cn_year' );
	$serial = $product->get_meta( '_cn_serial' );
	ob_start();
	?>
	<article class="product-card">
		<a class="card-image-link" href="<?php echo esc_url( $url ); ?>" aria-label="<?php echo esc_attr( 'جزئیات ' . $product->get_name() ); ?>"><?php echo classicnav_card_image( $product ); // phpcs:ignore ?></a>
		<?php if ( $era || $year ) : ?>
			<div class="card-meta"><span><?php echo esc_html( $era ); ?></span><?php if ( $era && $year ) : ?><i></i><?php endif; ?><span><?php echo esc_html( $year ); ?></span></div>
		<?php endif; ?>
		<h3><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h3>
		<?php if ( $serial ) : ?><p class="card-serial">سریال <bdi><?php echo esc_html( $serial ); ?></bdi></p><?php endif; ?>
		<div class="card-purchase"><div class="card-price"><strong><?php echo esc_html( $product->is_in_stock() ? classicnav_price_label( $product ) : 'فروخته شد' ); ?></strong></div></div>
	</article>
	<?php
	return ob_get_clean();
}

/** آیکون‌های کوچک فوتر و تماس. */
function classicnav_icon( $name ) {
	$icons = array(
		'whatsapp' => '<svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2c-1.5 0-3-.4-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3Z"/></svg>',
		'telegram' => '<svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M21.9 4.3 18.7 19.4c-.2 1-.9 1.3-1.7.8l-4.8-3.5-2.3 2.2c-.3.3-.5.5-1 .5l.3-4.9 8.9-8c.4-.3-.1-.5-.6-.2L6.5 13.2 1.8 11.7c-1-.3-1-1 .2-1.5L20.5 3c.9-.3 1.6.2 1.4 1.3Z"/></svg>',
		'mail'     => '<svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M3 6h18v12H3z"/><path d="m3 7 9 6 9-6"/></svg>',
	);
	return $icons[ $name ] ?? '';
}
