<?php
/**
 * نمایش در گوگل و شبکه‌های اجتماعی برای هر کالا، برگه و نوشته: عنوان، توضیح، عکس، متن جایگزین عکس‌ها و «در گوگل نیاید».
 * هر خانه خالی بماند، سایت خودش از نام و مشخصات واقعی همان صفحه می‌سازد. دسته‌ها همین خانه‌ها را در صفحه‌ی ویرایش خودشان دارند.
 */

defined( 'ABSPATH' ) || exit;

const CNS_SEO_TITLE = '_cns_seo_title';
const CNS_SEO_TEXT  = '_cns_seo_text';
const CNS_SEO_HIDE  = '_cns_seo_hide';

const CNS_SOCIAL_TITLE = '_cns_social_title';
const CNS_SOCIAL_TEXT  = '_cns_social_text';
const CNS_SOCIAL_IMAGE = '_cns_social_image'; // شناسه‌ی عکس در رسانه
const CNS_SEO_TOPICS   = '_cns_seo_topics'; // فقط برای خود مدیر؛ در هیچ صفحه‌ای نوشته نمی‌شود.

/** @return array{title:string,text:string,hide:bool,social_title:string,social_text:string,social_image:int} آنچه مدیر نوشته است */
function cns_seo( int $id ): array {
	$meta = fn( $key ) => trim( (string) get_post_meta( $id, $key, true ) );
	return array(
		'title'        => $meta( CNS_SEO_TITLE ),
		'text'         => $meta( CNS_SEO_TEXT ),
		'hide'         => 'yes' === $meta( CNS_SEO_HIDE ) || cns_seo_is_sample( $id ),
		'social_title' => $meta( CNS_SOCIAL_TITLE ),
		'social_text'  => $meta( CNS_SOCIAL_TEXT ),
		'social_image' => (int) $meta( CNS_SOCIAL_IMAGE ),
	);
}

/** نوشته و برگه‌ی نمونه‌ای که خود وردپرس هنگام نصب می‌سازد و هنوز کسی دستش نزده است. */
function cns_seo_is_sample( int $id ): bool {
	$post = in_array( $id, array( 1, 2 ), true ) ? get_post( $id ) : null;
	return $post && ( 1 === $id ? 'post' : 'page' ) === $post->post_type && $post->post_date === $post->post_modified && preg_match( '/WordPress|وردپرس|XYZ Doohickey/iu', $post->post_content );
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

/** عکس‌های یک کالا: عکس اصلی و بعد گالری. @return int[] */
function cns_seo_photos( int $id ): array {
	$ids = array_merge( array( (int) get_post_thumbnail_id( $id ) ), array_map( 'intval', explode( ',', (string) get_post_meta( $id, '_product_image_gallery', true ) ) ) );
	return array_values( array_unique( array_filter( $ids, 'wp_attachment_is_image' ) ) );
}

function cns_seo_box( WP_Post $post ): void {
	$seo = cns_seo( $post->ID );
	/** عنوان و توضیحی که اگر خانه‌ها خالی بمانند به کار می‌رود؛ قالب آن را می‌سازد: [عنوان، توضیح]. */
	$auto   = (array) apply_filters( 'cns_seo_auto', array( $post->post_title, '' ), $post );
	$photos = 'product' === $post->post_type ? cns_seo_photos( $post->ID ) : array();
	$thumb  = $seo['social_image'] ? (string) wp_get_attachment_image_url( $seo['social_image'], 'medium' ) : '';
	[ $address, $slug ] = get_sample_permalink( $post );
	$path   = array_filter( explode( '/', urldecode( str_replace( array( '%postname%', '%pagename%' ), $slug, (string) wp_parse_url( $address, PHP_URL_PATH ) ) ) ) );
	wp_nonce_field( 'cns_seo', 'cns_seo_nonce' );
	wp_enqueue_media();
	?>
	<style>
	.cns-serp{max-width:600px;padding:14px 16px;border:1px solid #dcdcde;border-radius:8px;background:#fff;font-family:arial,sans-serif}
	.cns-serp small{color:#4d5156;font-size:12px}.cns-serp b{display:block;margin:4px 0;color:#1a0dab;font-size:20px;font-weight:400;line-height:1.4}.cns-serp span{color:#4d5156;font-size:14px;line-height:1.6}
	.cns-alts{display:grid;gap:8px;max-width:680px}.cns-alts label{display:grid;grid-template-columns:56px 1fr;gap:10px;align-items:center}.cns-alts img{width:56px;height:44px;object-fit:contain;background:#f6f5f4}
	.cns-more{margin:12px 0}.cns-more summary{cursor:pointer;font-weight:600}
	</style>
	<div dir="rtl" data-cns-seo data-name="کلاسیک ناو">
		<p><strong>پیش‌نمایش تقریبی در گوگل</strong></p>
		<div class="cns-serp" aria-live="polite"><small dir="ltr"><?php echo esc_html( implode( ' › ', array_merge( array( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ), $path ) ) ); ?></small><b data-serp-title></b><span data-serp-text></span></div>
		<p class="description">گوگل گاهی عنوان یا توضیح دیگری از خود صفحه برمی‌دارد و اندازه‌ی نوشته در گوشی و کامپیوتر فرق دارد.</p>
		<p><label for="cns-seo-name"><strong>عنوان در گوگل</strong></label><br>
			<input type="text" class="widefat" id="cns-seo-name" name="<?php echo esc_attr( CNS_SEO_TITLE ); ?>" maxlength="120" value="<?php echo esc_attr( $seo['title'] ); ?>" placeholder="<?php echo esc_attr( $auto[0] ); ?>">
			<span class="description">خالی بماند، همان نوشته‌ی کم‌رنگ می‌آید. «کلاسیک ناو» خودش پشت آن نوشته می‌شود. تا حدود ۶۰ حرف کامل دیده می‌شود. <span data-count></span></span></p>
		<p><label for="cns-seo-text"><strong>توضیح در گوگل</strong></label><br>
			<textarea class="widefat" id="cns-seo-text" name="<?php echo esc_attr( CNS_SEO_TEXT ); ?>" rows="3" maxlength="320" placeholder="<?php echo esc_attr( $auto[1] ); ?>"><?php echo esc_textarea( $seo['text'] ); ?></textarea>
			<span class="description">یک یا دو جمله درباره‌ی همین صفحه، تا حدود ۱۵۵ حرف. فقط چیزی که درباره‌ی آن مطمئن هستید. <span data-count></span></span></p>
		<p class="description">نامک (آخر نشانی صفحه) را <?php echo 'product' === $post->post_type ? 'زیر نام کالا، کنار «پیوند یکتا»' : 'در بخش «پیوند یکتا» یا «نامک»'; ?> عوض کنید. اگر صفحه منتشر شده باشد، نشانی قبلی خودکار به نشانی تازه می‌رود.</p>
		<?php if ( cns_wide_color( $photos ) ) : ?><p style="color:#996800"><strong>رنگ <?php echo esc_html( cns_fa_digits( count( cns_wide_color( $photos ) ) ) ); ?> عکس را بررسی کنید.</strong> این عکس با نمایه‌ی رنگی گوشی ذخیره شده و نسخه‌های کوچک آن ممکن است کمی کدر دیده شود. آن را با نمایه‌ی sRGB ذخیره و دوباره بارگذاری کنید.</p><?php endif; ?>
		<?php if ( $photos ) : ?>
		<details class="cns-more"<?php echo array_filter( $photos, fn( $id ) => '' === trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) ) ? '' : ' open'; ?>><summary>متن جایگزین عکس‌ها</summary>
			<p class="description">هر عکس را در چند کلمه توصیف کنید، مثل «روی سکه، نقش شیر و خورشید». خالی بماند، نام عکس و نام کالا نوشته می‌شود.</p>
			<div class="cns-alts"><?php foreach ( $photos as $i => $photo ) : ?><label><img src="<?php echo esc_url( (string) wp_get_attachment_image_url( $photo, 'thumbnail' ) ); ?>" alt=""><input type="text" name="cns_alt[<?php echo (int) $photo; ?>]" maxlength="200" value="<?php echo esc_attr( (string) get_post_meta( $photo, '_wp_attachment_image_alt', true ) ); ?>" aria-label="متن جایگزین عکس <?php echo esc_attr( cns_fa_digits( $i + 1 ) ); ?>"></label><?php endforeach; ?></div>
		</details>
		<?php endif; ?>
		<details class="cns-more"<?php echo $seo['social_title'] || $seo['social_text'] || $seo['social_image'] ? ' open' : ''; ?>><summary>اشتراک‌گذاری در تلگرام، واتس‌اپ و شبکه‌های اجتماعی</summary>
			<p><label for="cns-social-name">عنوان</label><br><input type="text" class="widefat" id="cns-social-name" name="<?php echo esc_attr( CNS_SOCIAL_TITLE ); ?>" maxlength="120" value="<?php echo esc_attr( $seo['social_title'] ); ?>" placeholder="خالی بماند، همان عنوان گوگل"></p>
			<p><label for="cns-social-text">توضیح</label><br><textarea class="widefat" id="cns-social-text" name="<?php echo esc_attr( CNS_SOCIAL_TEXT ); ?>" rows="2" maxlength="320" placeholder="خالی بماند، همان توضیح گوگل"><?php echo esc_textarea( $seo['social_text'] ); ?></textarea></p>
			<p data-social-image><input type="hidden" name="<?php echo esc_attr( CNS_SOCIAL_IMAGE ); ?>" value="<?php echo $seo['social_image'] ? (int) $seo['social_image'] : ''; ?>"><img src="<?php echo esc_url( $thumb ); ?>" alt="" style="max-width:200px;height:auto;display:block;margin-bottom:8px"<?php echo $thumb ? '' : ' hidden'; ?>><button type="button" class="button" data-pick>انتخاب عکس</button> <button type="button" class="button-link button-link-delete" data-drop<?php echo $thumb ? '' : ' hidden'; ?>>برداشتن</button><br><span class="description">خالی بماند، عکس اصلی همین صفحه می‌آید. اندازه‌ی مناسب ۱۲۰۰ در ۶۳۰ است.</span></p>
		</details>
		<p><label for="cns-seo-topics"><strong>موضوع‌ها و کلمه‌های هدف</strong></label><br>
			<input type="text" class="widefat" id="cns-seo-topics" name="<?php echo esc_attr( CNS_SEO_TOPICS ); ?>" maxlength="300" value="<?php echo esc_attr( (string) get_post_meta( $post->ID, CNS_SEO_TOPICS, true ) ); ?>" placeholder="مثلاً: قران ناصری، سکه‌ی نقره‌ی قاجار">
			<span class="description">یادداشت خود شماست، با ویرگول جدا کنید. در سایت نوشته نمی‌شود و گوگل آن را نمی‌بیند. <span data-topics></span></span></p>
		<p><label><input type="checkbox" name="<?php echo esc_attr( CNS_SEO_HIDE ); ?>" value="yes" <?php checked( 'yes' === get_post_meta( $post->ID, CNS_SEO_HIDE, true ) ); ?>> این صفحه در گوگل نیاید</label></p>
	</div>
	<script>
	document.querySelectorAll('[data-cns-seo]').forEach(box => {
		const at = s => box.querySelector(s), title = at('#cns-seo-name'), text = at('#cns-seo-text'), topics = at('#cns-seo-topics');
		const now = field => (field.value || field.placeholder).trim();
		const cut = (value, max) => { const all = [...value]; return all.length > max ? all.slice(0, max).join('').replace(/\s+\S*$/, '') + ' …' : value; };
		const same = value => value.replace(/[\s‌]+/g, '').replace(/ي/g, 'ی').replace(/ك/g, 'ک');
		const show = () => {
			const name = now(title), brand = box.dataset.name;
			at('[data-serp-title]').textContent = cut(name.includes(brand) ? name : name + ' | ' + brand, 65);
			at('[data-serp-text]').textContent = cut(now(text), 155);
			[title, text].forEach(field => { field.closest('p').querySelector('[data-count]').textContent = '(' + [...now(field)].length.toLocaleString('fa-IR') + ' حرف)'; });
			const missing = topics.value.split(/[،,]/).map(t => t.trim()).filter(t => t && !same(now(title) + now(text)).includes(same(t)));
			at('[data-topics]').textContent = missing.length ? 'در عنوان و توضیح نیامده: ' + missing.join('، ') : '';
		};
		box.addEventListener('input', show); show();
		const share = at('[data-social-image]'), id = share.querySelector('input'), img = share.querySelector('img'), drop = share.querySelector('[data-drop]');
		const set = file => { id.value = file ? file.id : ''; img.src = file ? (file.sizes?.medium || file).url : ''; img.hidden = drop.hidden = !file; };
		share.querySelector('[data-pick]').addEventListener('click', () => {
			const frame = wp.media({ title: 'عکس اشتراک‌گذاری', library: { type: 'image' }, multiple: false });
			frame.on('select', () => set(frame.state().get('selection').first().toJSON())); frame.open();
		});
		drop.addEventListener('click', () => set(null));
	});
	</script>
	<?php
}

add_action( 'save_post', function ( $id, $post ) {
	if ( ! isset( $_POST['cns_seo_nonce'] ) || ! is_string( $_POST['cns_seo_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['cns_seo_nonce'] ), 'cns_seo' )
		|| ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $id ) || (int) ( $_POST['post_ID'] ?? 0 ) !== (int) $id || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$text   = fn( $key, $max ) => mb_substr( sanitize_text_field( isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '' ), 0, $max ); // phpcs:ignore WordPress.Security
	$image  = absint( $_POST[ CNS_SOCIAL_IMAGE ] ?? 0 );
	$values = array(
		CNS_SEO_TITLE    => $text( CNS_SEO_TITLE, 120 ),
		CNS_SEO_TEXT     => $text( CNS_SEO_TEXT, 320 ),
		CNS_SEO_HIDE     => 'yes' === $text( CNS_SEO_HIDE, 3 ) ? 'yes' : '',
		CNS_SOCIAL_TITLE => $text( CNS_SOCIAL_TITLE, 120 ),
		CNS_SOCIAL_TEXT  => $text( CNS_SOCIAL_TEXT, 320 ),
		CNS_SOCIAL_IMAGE => $image && wp_attachment_is_image( $image ) ? (string) $image : '',
		CNS_SEO_TOPICS   => $text( CNS_SEO_TOPICS, 300 ),
	);
	foreach ( $values as $key => $value ) {
		'' === $value ? delete_post_meta( $id, $key ) : update_post_meta( $id, $key, wp_slash( $value ) );
	}
	if ( 'product' === $post->post_type && is_array( $_POST['cns_alt'] ?? null ) ) {
		// فقط عکس‌های خود همین کالا؛ متن جایگزین همان خانه‌ی استاندارد «رسانه» است و دو جا نگه داشته نمی‌شود.
		foreach ( array_intersect( cns_seo_photos( $id ), array_map( 'intval', array_keys( $_POST['cns_alt'] ) ) ) as $photo ) { // phpcs:ignore WordPress.Security
			$alt = $_POST['cns_alt'][ $photo ]; // phpcs:ignore WordPress.Security
			$alt = is_string( $alt ) ? mb_substr( sanitize_text_field( wp_unslash( $alt ) ), 0, 200 ) : '';
			'' === $alt ? delete_post_meta( $photo, '_wp_attachment_image_alt' ) : update_post_meta( $photo, '_wp_attachment_image_alt', wp_slash( $alt ) );
		}
	}
}, 20, 2 );

/** آنچه مدیر از گوگل پنهان کرده، در نقشه‌ی سایت هم نیاید. */
function cns_seo_hidden_ids(): array {
	global $wpdb;
	return array_merge( array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key = %s AND meta_value = 'yes'", CNS_SEO_HIDE ) ) ), array_filter( array( 1, 2 ), 'cns_seo_is_sample' ) );
}
