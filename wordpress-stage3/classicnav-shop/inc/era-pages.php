<?php
/**
 * صفحه‌ی اختصاصی یک دوره‌ی تاریخی: یک برگه‌ی معمولی وردپرس که دوره‌اش انتخاب شده است. متن را مدیر در ویرایشگر می‌نویسد،
 * کالاهای همان دوره خودکار زیرش می‌آیند و عنوان و توضیح گوگل از همان کادر «نمایش در گوگل» است.
 */

defined( 'ABSPATH' ) || exit;

const CNS_ERA = '_cns_era';

/** دوره‌ی یک برگه، یا خالی. */
function cns_page_era( int $id ): string {
	return trim( (string) get_post_meta( $id, CNS_ERA, true ) );
}

/** نشانی صفحه‌ی منتشرشده‌ی یک دوره، یا خالی. */
function cns_era_page_url( string $era ): string {
	static $pages = null;
	if ( null === $pages ) {
		$pages = array();
		foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'meta_key' => CNS_ERA, 'numberposts' => 50, 'orderby' => 'ID', 'order' => 'ASC' ) ) as $page ) {
			$pages += array( cns_page_era( $page->ID ) => $page->ID );
		}
	}
	return '' !== $era && isset( $pages[ $era ] ) ? (string) get_permalink( $pages[ $era ] ) : '';
}

/** گزینه‌ها همان دوره‌هایی‌اند که در کالاها نوشته شده است. */
add_action( 'add_meta_boxes_page', function ( WP_Post $post ) {
	if ( in_array( $post->ID, array( (int) get_option( 'page_on_front' ), (int) get_option( 'page_for_posts' ) ), true ) || in_array( $post->ID, cns_seo_private_pages(), true ) ) {
		return;
	}
	add_meta_box( 'cns-era', 'صفحه‌ی یک دوره‌ی تاریخی', function ( WP_Post $post ) {
		$now  = cns_page_era( $post->ID );
		$eras = cns_find_options( array( 'era' ), array( 'archive' => null ) )['era'];
		wp_nonce_field( 'cns_era', 'cns_era_nonce' );
		echo '<p><label for="cns-era-field">کالاهای کدام دوره زیر این برگه بیایند؟</label></p><select class="widefat" id="cns-era-field" name="' . esc_attr( CNS_ERA ) . '"><option value="">هیچ‌کدام، برگه‌ی معمولی</option>';
		foreach ( array_unique( array_filter( array_merge( $eras, array( $now ) ) ) ) as $era ) {
			echo '<option' . selected( $era, $now, false ) . '>' . esc_html( $era ) . '</option>';
		}
		echo '</select><p class="description">توضیح دوره را در خود برگه بنویسید؛ فقط چیزی که درباره‌ی آن مطمئن هستید.</p>';
	}, 'page', 'side' );
} );

add_action( 'save_post_page', function ( $id ) {
	if ( ! isset( $_POST['cns_era_nonce'] ) || ! is_string( $_POST['cns_era_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['cns_era_nonce'] ), 'cns_era' ) || (int) ( $_POST['post_ID'] ?? 0 ) !== (int) $id || ! current_user_can( 'edit_page', $id ) ) {
		return;
	}
	$era = isset( $_POST[ CNS_ERA ] ) && is_string( $_POST[ CNS_ERA ] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST[ CNS_ERA ] ) ), 0, 150 ) : '';
	'' === $era ? delete_post_meta( $id, CNS_ERA ) : update_post_meta( $id, CNS_ERA, wp_slash( $era ) );
} );
