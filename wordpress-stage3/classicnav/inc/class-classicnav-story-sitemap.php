<?php
/**
 * قصه‌ها در نقشه‌ی سایت. قصه نشانی خودش را دارد ولی نوشته‌ی جدا نیست، پس وردپرس خودش آن را نمی‌شناسد.
 */

defined( 'ABSPATH' ) || exit;

class Classicnav_Story_Sitemap extends WP_Sitemaps_Provider {

	public function __construct() {
		$this->name        = 'stories';
		$this->object_type = 'stories';
	}

	private function find( int $page, bool $count ): array {
		return cns_find( array( 'story' => true, 'archive' => null, 'sort' => 'new', 'per_page' => wp_sitemaps_get_max_urls( 'stories' ), 'page' => $page, 'count' => $count ) );
	}

	public function get_url_list( $page_num, $object_subtype = '' ) {
		$ids = array_diff( $this->find( (int) $page_num, false )['ids'], cns_seo_hidden_ids() );
		$out = array();
		foreach ( array_chunk( $ids, 500 ) as $some ) {
			_prime_post_caches( $some, false, true );
			foreach ( $some as $id ) {
				$product = wc_get_product( $id );
				if ( $product ) {
					$out[] = array( 'loc' => classicnav_stories_url( classicnav_code( $product ) ), 'lastmod' => get_post_modified_time( DATE_W3C, false, $id ) );
				}
			}
			cns_forget_products( $some );
		}
		// آرشیو فروخته‌شده‌ها هم برگه‌ی وردپرس نیست.
		return 1 === (int) $page_num && classicnav_shop_call( 'cns_sold_url', '' ) ? array_merge( $out, array( array( 'loc' => classicnav_shop_call( 'cns_sold_url', '' ) ) ) ) : $out;
	}

	public function get_max_num_pages( $object_subtype = '' ) {
		return max( classicnav_shop_call( 'cns_sold_url', '' ) ? 1 : 0, $this->find( 1, true )['pages'] );
	}
}
