<?php
/**
 * نمایش در گوگل برای هر کالا، برگه و نوشته: عنوان، توضیح و «در گوگل نیاید».
 * هر خانه خالی بماند، سایت خودش از نام و مشخصات واقعی همان صفحه می‌سازد. دسته‌ها همین خانه‌ها را در صفحه‌ی ویرایش خودشان دارند.
 */

defined( 'ABSPATH' ) || exit;

const CNS_SEO_TITLE = '_cns_seo_title';
const CNS_SEO_TEXT  = '_cns_seo_text';
const CNS_SEO_HIDE  = '_cns_seo_hide';

/** @return array{title:string,text:string,hide:bool} آنچه مدیر نوشته است */
function cns_seo( int $id ): array {
	return array(
		'title' => trim( (string) get_post_meta( $id, CNS_SEO_TITLE, true ) ),
		'text'  => trim( (string) get_post_meta( $id, CNS_SEO_TEXT, true ) ),
		'hide'  => 'yes' === get_post_meta( $id, CNS_SEO_HIDE, true ),
	);
}

/** سبد، پرداخت و حساب هیچ‌وقت در گوگل نمی‌آیند و این خانه‌ها را لازم ندارند. */
function cns_seo_private_pages(): array {
	return function_exists( 'wc_get_page_id' ) ? array_filter( array_map( 'wc_get_page_id', array( 'cart', 'checkout', 'myaccount' ) ), fn( $id ) => $id > 0 ) : array();
}

add_action( 'add_meta_boxes', function ( $type, $post ) {
	if ( in_array( $type, array( 'product', 'page', 'post' ), true ) && ! in_array( $post->ID, cns_seo_private_pages(), true ) ) {
		add_meta_box( 'cns-seo', 'نمایش در گوگل', 'cns_seo_box', $type, 'normal', 'default' );
	}
}, 10, 2 );

function cns_seo_box( WP_Post $post ): void {
	$seo = cns_seo( $post->ID );
	/** عنوان و توضیحی که اگر خانه‌ها خالی بمانند به کار می‌رود؛ قالب آن را می‌سازد: [عنوان، توضیح]. */
	$auto = (array) apply_filters( 'cns_seo_auto', array( $post->post_title, '' ), $post );
	wp_nonce_field( 'cns_seo', 'cns_seo_nonce' );
	?>
	<div dir="rtl" data-cns-seo>
		<p><label for="cns-seo-title"><strong>عنوان در گوگل</strong></label><br>
			<input type="text" class="widefat" id="cns-seo-title" name="<?php echo esc_attr( CNS_SEO_TITLE ); ?>" maxlength="120" value="<?php echo esc_attr( $seo['title'] ); ?>" placeholder="<?php echo esc_attr( $auto[0] ); ?>">
			<span class="description">خالی بماند، همان نوشته‌ی کم‌رنگ می‌آید. «کلاسیک ناو» خودش پشت آن نوشته می‌شود. تا حدود ۶۰ حرف کامل دیده می‌شود. <span data-count></span></span></p>
		<p><label for="cns-seo-text"><strong>توضیح در گوگل</strong></label><br>
			<textarea class="widefat" id="cns-seo-text" name="<?php echo esc_attr( CNS_SEO_TEXT ); ?>" rows="3" maxlength="320" placeholder="<?php echo esc_attr( $auto[1] ); ?>"><?php echo esc_textarea( $seo['text'] ); ?></textarea>
			<span class="description">یک یا دو جمله درباره‌ی همین صفحه، تا حدود ۱۵۵ حرف. فقط چیزی که درباره‌ی آن مطمئن هستید. <span data-count></span></span></p>
		<p><label><input type="checkbox" name="<?php echo esc_attr( CNS_SEO_HIDE ); ?>" value="yes" <?php checked( $seo['hide'] ); ?>> این صفحه در گوگل نیاید</label></p>
	</div>
	<script>
	document.querySelectorAll('[data-cns-seo] p').forEach(p => {
		const field = p.querySelector('input[type=text], textarea'), out = p.querySelector('[data-count]');
		if (!field) return;
		const show = () => { const n = [...(field.value || field.placeholder)].length; out.textContent = '(' + n.toLocaleString('fa-IR') + ' حرف)'; };
		field.addEventListener('input', show); show();
	});
	</script>
	<?php
}

add_action( 'save_post', function ( $id, $post ) {
	if ( ! isset( $_POST['cns_seo_nonce'] ) || ! is_string( $_POST['cns_seo_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['cns_seo_nonce'] ), 'cns_seo' )
		|| ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $id ) || (int) ( $_POST['post_ID'] ?? 0 ) !== (int) $id || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$text   = fn( $key ) => isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security
	$values = array(
		CNS_SEO_TITLE => mb_substr( sanitize_text_field( $text( CNS_SEO_TITLE ) ), 0, 120 ),
		CNS_SEO_TEXT  => mb_substr( sanitize_text_field( $text( CNS_SEO_TEXT ) ), 0, 320 ),
		CNS_SEO_HIDE  => 'yes' === $text( CNS_SEO_HIDE ) ? 'yes' : '',
	);
	foreach ( $values as $key => $value ) {
		'' === $value ? delete_post_meta( $id, $key ) : update_post_meta( $id, $key, wp_slash( $value ) );
	}
}, 10, 2 );

/** آنچه مدیر از گوگل پنهان کرده، در نقشه‌ی سایت هم نیاید. */
function cns_seo_hidden_ids(): array {
	global $wpdb;
	return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key = %s AND meta_value = 'yes'", CNS_SEO_HIDE ) ) );
}
