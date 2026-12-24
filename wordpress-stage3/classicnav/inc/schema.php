<?php
/**
 * اطلاعات ساختاریافته (Schema.org) برای گوگل: سازمان، سایت، مسیر صفحه، قصه‌ها و کالا.
 *
 * - فقط چیزی نوشته می‌شود که واقعاً در همان صفحه هست. امتیاز، نظر، مدت اعتبار قیمت و شرط ارسال ساخته نمی‌شود.
 * - سایت به تومان نشان می‌دهد؛ این‌جا به ریال (IRR) است، چون «تومان» در استاندارد ISO 4217 کد ندارد.
 * - Product و Offer فقط برای کالایی است که همین حالا قیمت دارد و خریدنی است. کالای استعلامی، بدون قیمت و فروخته‌شده
 *   ItemPage می‌شود، بدون قیمت و موجودی.
 */

defined( 'ABSPATH' ) || exit;

/** تومان → ریال، بدون اعشار. واحد پول فروشگاه از خود ووکامرس خوانده می‌شود. */
function classicnav_rial( float $price ): string {
	$times = array( 'IRT' => 10, 'IRHT' => 10000, 'IRHR' => 1000, 'IRR' => 1 )[ get_woocommerce_currency() ] ?? 10;
	return number_format( $price * $times, 0, '.', '' );
}

function classicnav_schema_id( string $name ): string {
	return home_url( '/#' . $name );
}

function classicnav_organization(): array {
	return array(
		'@type'         => 'Organization',
		'@id'           => classicnav_schema_id( 'organization' ),
		'name'          => CLASSICNAV_NAME,
		'alternateName' => 'Classic Nav',
		'url'           => home_url( '/' ),
		'logo'          => array( '@type' => 'ImageObject', '@id' => classicnav_schema_id( 'logo' ), 'url' => classicnav_asset( 'coin-scene/logo.webp' ) ),
		'sameAs'        => array( classicnav_instagram_url(), classicnav_telegram_url() ),
		'contactPoint'  => array( '@type' => 'ContactPoint', 'telephone' => '+' . classicnav_phone(), 'contactType' => 'customer service', 'availableLanguage' => 'fa' ),
	);
}

function classicnav_website(): array {
	return array(
		'@type'      => 'WebSite',
		'@id'        => classicnav_schema_id( 'website' ),
		'name'       => CLASSICNAV_NAME,
		'url'        => home_url( '/' ),
		'inLanguage' => 'fa-IR',
		'publisher'  => array( '@id' => classicnav_schema_id( 'organization' ) ),
	);
}

/** پله‌های بالای همین صفحه: [[نام، نشانی]…] */
function classicnav_trail(): array {
	$trail = array( array( 'خانه', home_url( '/' ) ) );
	$shop  = array( 'ویترین کالاها', classicnav_shop_url() );
	$terms = function ( WP_Term $term ) {
		$out = array();
		foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $id ) {
			$out[] = get_term( $id, $term->taxonomy );
		}
		return array_map( fn( $t ) => array( $t->name, get_term_link( $t ) ), array_merge( $out, array( $term ) ) );
	};
	switch ( classicnav_page_key() ) {
		case 'home':
			return array();
		case 'shop':
			$term = classicnav_shop_state()['term'];
			return array_merge( $trail, array( $shop ), $term ? $terms( $term ) : array() );
		case 'product':
			$item = classicnav_item( 'pid', get_queried_object_id() );
			$term = $item ? classicnav_item_term( $item ) : null;
			return $item ? array_merge( $trail, array( $shop ), $term ? $terms( $term ) : array(), array( array( $item['name'], $item['url'] ) ) ) : array();
		case 'story':
			$story   = classicnav_current_story();
			$trail[] = array( get_the_title( get_queried_object_id() ), classicnav_stories_url() );
			return $story ? array_merge( $trail, array( array( $story['storyTitle'], classicnav_stories_url( $story['id'] ) ) ) ) : $trail;
	}
	if ( is_singular() ) {
		$trail[] = array( get_the_title( get_queried_object_id() ), (string) get_permalink( get_queried_object_id() ) );
	}
	return $trail;
}

function classicnav_breadcrumb_schema( string $url ): ?array {
	$trail = classicnav_trail();
	if ( count( $trail ) < 2 ) {
		return null;
	}
	$list = array();
	foreach ( $trail as $i => [ $name, $link ] ) {
		$list[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => is_wp_error( $link ) ? classicnav_shop_url() : $link );
	}
	return array( '@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $list );
}

/** قصه، راهنما و نوشته‌ها. تاریخ‌ها همان تاریخ انتشار و آخرین ویرایش واقعی‌اند. */
function classicnav_article( int $post, string $title, string $text, array $images, string $url ): array {
	return array_filter( array(
		'@type'            => 'Article',
		'@id'              => $url . '#article',
		'headline'         => classicnav_brief( $title, 110 ),
		'description'      => $text,
		'image'            => $images,
		'datePublished'    => get_post_time( DATE_W3C, false, $post ),
		'dateModified'     => get_post_modified_time( DATE_W3C, false, $post ),
		'inLanguage'       => 'fa-IR',
		'mainEntityOfPage' => $url,
		'author'           => array( '@type' => 'Organization', '@id' => classicnav_schema_id( 'organization' ), 'name' => CLASSICNAV_NAME, 'url' => home_url( '/' ) ),
		'publisher'        => array( '@id' => classicnav_schema_id( 'organization' ) ),
	) );
}

/** آیا همین حالا با قیمت معلوم فروخته می‌شود؟ */
function classicnav_has_offer( array $item ): bool {
	return $item['checkout'] && $item['price'] > 0;
}

/** بخش‌های این صفحه، پیش از سازمان و سایت که همه‌جا هستند. */
function classicnav_page_schema( string $title, string $text, string $image, string $url ): array {
	$key   = classicnav_page_key();
	$graph = array( classicnav_breadcrumb_schema( $url ) );
	if ( 'story' === $key && classicnav_current_story() ) {
		$story   = classicnav_current_story();
		$article = classicnav_article( $story['pid'], $story['storyTitle'], $text, array_column( $story['photos'], 'src' ), $url );
		// منبع‌هایی که زیر قصه نوشته شده و کالایی که قصه درباره‌ی آن است.
		$article['citation'] = array_map( fn( $source ) => array( '@type' => 'CreativeWork', 'name' => $source[0], 'url' => $source[1] ), $story['sources'] );
		$article['about']    = array( '@type' => 'Thing', '@id' => $story['url'] . '#item', 'name' => $story['name'], 'url' => $story['url'] );
		$graph[]             = array_filter( $article );
	} elseif ( 'guide' === $key || is_single() && 'product' !== $key ) {
		$graph[] = classicnav_article( get_queried_object_id(), $title, $text, array_filter( array( $image ) ), $url );
	} elseif ( 'product' === $key ) {
		$item = classicnav_item( 'pid', get_queried_object_id() );
		if ( $item && ! classicnav_has_offer( $item ) ) {
			$graph[] = array_filter( array(
				'@type'              => 'ItemPage',
				'@id'                => $url,
				'url'                => $url,
				'name'               => $item['name'],
				'description'        => $text,
				'primaryImageOfPage' => $image ? array( '@type' => 'ImageObject', 'url' => $image ) : null,
				'inLanguage'         => 'fa-IR',
				'isPartOf'           => array( '@id' => classicnav_schema_id( 'website' ) ),
				'subjectOf'          => $item['storyTitle'] ? array( '@id' => classicnav_stories_url( $item['id'] ) . '#article' ) : null,
			) );
		}
	}
	return array_values( array_filter( $graph ) );
}

add_action( 'wp_head', function () {
	if ( classicnav_has_seo_plugin() || is_404() || classicnav_is_hidden_page() ) {
		return;
	}
	$meta = classicnav_page_meta()[0];
	if ( ! $meta || ! $meta[3] || is_wp_error( $meta[3] ) || ! function_exists( 'get_woocommerce_currency' ) ) {
		return;
	}
	$graph = array_merge( array( classicnav_organization(), classicnav_website() ), classicnav_page_schema( ...$meta ) );
	echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP ) . "</script>\n";
}, 3 );

/* ---- کالا: ووکامرس خودش Product را می‌سازد؛ این‌جا فقط درست می‌شود ---- */

add_filter( 'woocommerce_structured_data_type_for_page', function ( $types ) {
	// سازمان، سایت و مسیر را بالا نوشته‌ایم. اسکیمای سفارش در ایمیل‌ها دست نمی‌خورد.
	if ( is_admin() || doing_action( 'woocommerce_email_order_details' ) || classicnav_has_seo_plugin() ) {
		return $types;
	}
	return array( 'product' ); // فهرست خالی برای ووکامرس یعنی «همه».
}, 99 );

add_filter( 'woocommerce_structured_data_product', function ( $markup, $product ) {
	if ( ! $product instanceof WC_Product || ! is_product() || $product->get_id() !== get_queried_object_id() ) {
		return array();
	}
	$item = classicnav_item( 'pid', $product->get_id() );
	if ( ! $item || ! classicnav_has_offer( $item ) || ( function_exists( 'classicnav_is_hidden_page' ) && classicnav_is_hidden_page() ) ) {
		return array();
	}
	$item   = classicnav_item_details( $item );
	$markup = array(
		'@type'       => 'Product',
		'@id'         => $item['url'] . '#item',
		'name'        => $item['name'],
		'url'         => $item['url'],
		'description' => $item['description'] ? $item['description'] : classicnav_product_text( $item ),
		'image'       => array_column( $item['photos'], 'src' ),
		'sku'         => $product->get_sku() ? $product->get_sku() : strtoupper( $item['id'] ),
		'category'    => $markup['category'] ?? '',
		'offers'      => array(
			'@type'         => 'Offer',
			'url'           => $item['url'],
			'price'         => classicnav_rial( (float) $item['price'] ),
			'priceCurrency' => 'IRR',
			'availability'  => 'https://schema.org/InStock',
			'seller'        => array( '@type' => 'Organization', '@id' => classicnav_schema_id( 'organization' ), 'name' => CLASSICNAV_NAME ),
		),
	);
	// همان ردیف‌های «شناسنامه‌ی کالا» که در صفحه دیده می‌شود.
	foreach ( $item['specs'] as [ , $label, $value ] ) {
		$markup['additionalProperty'][] = array( '@type' => 'PropertyValue', 'name' => $label, 'value' => $value );
	}
	if ( $item['storyTitle'] && $item['storyText'] ) {
		$markup['subjectOf'] = array( '@type' => 'Article', '@id' => classicnav_stories_url( $item['id'] ) . '#article', 'headline' => $item['storyTitle'], 'url' => classicnav_stories_url( $item['id'] ) );
	}
	return array_filter( $markup );
}, 99, 2 );
