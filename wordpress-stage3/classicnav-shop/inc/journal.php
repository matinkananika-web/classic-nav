<?php
/**
 * مجله: نوشته‌های خود وردپرس، با سه چیز که فروشگاه لازم دارد: کالاهای مرتبط، منبع‌ها و تأیید مدیر پیش از انتشار.
 *
 * متن تاریخی فقط وقتی منتشر می‌شود که کسی که اجازه‌ی انتشار دارد، در همان نوشته تأیید کرده باشد. نوشته‌ای که از هر راه دیگری
 * (درون‌ریزی، افزونه، REST یا زمان‌بندی) بیاید، «در انتظار بازبینی» می‌ماند.
 */

defined( 'ABSPATH' ) || exit;

const CNS_POST_ITEM = '_cns_item'; // هر کالای مرتبط یک ردیف؛ تا از سمت کالا هم سریع پیدا شود.
const CNS_POST_FROM = '_cns_sources';
const CNS_POST_OK   = '_cns_approved';

add_action( 'init', function () {
	register_post_meta( 'post', CNS_POST_OK, array(
		'type'              => 'string',
		'single'            => true,
		'show_in_rest'      => true,
		'sanitize_callback' => fn( $value ) => 'yes' === $value ? 'yes' : '',
		'auth_callback'     => fn( $ok, $key, $id, $user ) => user_can( $user, 'publish_posts' ),
	) );
} );

/* ---- آنچه قالب می‌پرسد ---- */

/** نشانی فهرست مجله، یا خالی اگر هنوز ساخته نشده یا نوشته‌ای ندارد. */
function cns_journal_url(): string {
	$page = (int) get_option( 'page_for_posts' );
	return $page && 'publish' === get_post_status( $page ) && cns_journal_count() ? (string) get_permalink( $page ) : '';
}
/** تعداد نوشته‌های منتشرشده، بدون نوشته‌ی نمونه‌ی وردپرس. */
function cns_journal_count(): int {
	$post = get_post( 1 );
	return max( 0, (int) ( wp_count_posts()->publish ?? 0 ) - (int) ( $post && 'publish' === $post->post_status && cns_seo_is_sample( 1 ) ) );
}
// نوشته‌ی نمونه‌ی وردپرس («Hello world!») تا وقتی دست نخورده، در مجله، موضوع‌ها و خوراک نمی‌آید.
add_action( 'pre_get_posts', function ( $query ) {
	if ( ! is_admin() && $query->is_main_query() && ( $query->is_home() || $query->is_category() || $query->is_feed() ) && cns_seo_is_sample( 1 ) ) {
		$query->set( 'post__not_in', array_merge( (array) $query->get( 'post__not_in' ), array( 1 ) ) );
	}
} );
/** کالاهای مرتبط یک نوشته. @return int[] */
function cns_post_items( int $id ): array {
	return array_values( array_unique( array_map( 'intval', (array) get_post_meta( $id, CNS_POST_ITEM ) ) ) );
}
/** نوشته‌های منتشرشده‌ای که به این کالا پیوند داده‌اند. @return WP_Post[] */
function cns_item_posts( int $product, int $count = 3 ): array {
	return cns_journal_count() ? get_posts( array( 'post_type' => 'post', 'numberposts' => $count, 'meta_key' => CNS_POST_ITEM, 'meta_value' => (string) $product ) ) : array(); // phpcs:ignore WordPress.DB.SlowDBQuery
}
/** «عنوان | نشانی» در هر خط: [[عنوان، نشانی]…]. منبع بدون نشانی هم می‌ماند، چون کتاب چاپی نشانی ندارد. */
function cns_post_sources( int $id ): array {
	$out = array();
	foreach ( preg_split( '/\R/u', trim( (string) get_post_meta( $id, CNS_POST_FROM, true ) ), -1, PREG_SPLIT_NO_EMPTY ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line ) );
		$url   = count( $parts ) > 1 && preg_match( '#^https?://#i', end( $parts ) ) ? array_pop( $parts ) : '';
		$out[] = array( implode( ' | ', $parts ), $url );
	}
	return $out;
}

/* ---- تأیید پیش از انتشار ---- */

/** تأییدی که همراه همین درخواست آمده است؛ پیش از ذخیره‌ی نوشته هنوز در پایگاه داده نیست. */
function cns_post_approved( int $id, ?bool $set = null ): bool {
	static $now = null;
	$now = $set ?? $now;
	return $now ?? ( $id && 'yes' === get_post_meta( $id, CNS_POST_OK, true ) );
}
add_filter( 'rest_pre_insert_post', function ( $post, $request ) {
	$meta = $request['meta'];
	if ( is_array( $meta ) && isset( $meta[ CNS_POST_OK ] ) ) {
		cns_post_approved( 0, 'yes' === $meta[ CNS_POST_OK ] && current_user_can( 'publish_posts' ) );
	}
	return $post;
}, 10, 2 );
add_filter( 'wp_insert_post_data', function ( $data, $row ) {
	$id = (int) ( $row['ID'] ?? 0 );
	if ( 'post' !== $data['post_type'] || ! in_array( $data['post_status'], array( 'publish', 'future' ), true ) || ( $id && in_array( get_post_status( $id ), array( 'publish', 'future' ), true ) ) ) {
		return $data;
	}
	// phpcs:disable WordPress.Security.NonceVerification -- وردپرس nonce فرم را پیش از ذخیره بررسی کرده است.
	$form = isset( $_POST['cns_journal_nonce'] ) && (int) ( $_POST['post_ID'] ?? 0 ) === $id;
	$ok   = $form ? isset( $_POST[ CNS_POST_OK ] ) && current_user_can( 'publish_posts' ) : cns_post_approved( $id );
	// phpcs:enable
	cns_post_approved( $id, $ok );
	if ( ! $ok ) {
		$data['post_status'] = 'pending';
		set_transient( 'cns_note_' . get_current_user_id(), 'نوشته منتشر نشد و «در انتظار بازبینی» ماند. متن و منبع‌ها را بخوانید، تیک «بررسی و تأیید کرده‌ام» را در کادر مجله بزنید و دوباره منتشر کنید.', 60 );
	}
	return $data;
}, 10, 2 );
// راهی که وردپرس نوشته را یک‌راست و بدون ذخیره‌ی دوباره منتشر می‌کند (زمان‌بندی و بعضی افزونه‌ها).
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( 'post' === $post->post_type && 'publish' === $new && ! in_array( $old, array( 'publish', 'future', 'trash' ), true ) && ! cns_post_approved( $post->ID ) ) {
		wp_update_post( array( 'ID' => $post->ID, 'post_status' => 'pending' ) );
	}
}, 1, 3 );
// تأیید مال متنی است که منتشر شد؛ اگر نوشته از انتشار بیرون بیاید، دوباره باید خوانده شود.
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( 'post' === $post->post_type && 'publish' === $old && 'publish' !== $new ) {
		delete_post_meta( $post->ID, CNS_POST_OK );
	}
}, 10, 3 );

/* ---- کادر مجله در صفحه‌ی نوشته ---- */

add_action( 'add_meta_boxes_post', function () {
	add_meta_box( 'cns-journal', 'مجله‌ی کلاسیک ناو', 'cns_journal_box', 'post', 'normal', 'high' );
} );
add_action( 'admin_enqueue_scripts', function () {
	if ( 'post' === ( get_current_screen()->id ?? '' ) && function_exists( 'WC' ) ) {
		wp_enqueue_script( 'wc-enhanced-select' );
		wp_enqueue_style( 'woocommerce_admin_styles' );
	}
}, 20 );

function cns_journal_box( WP_Post $post ): void {
	wp_nonce_field( 'cns_journal', 'cns_journal_nonce' );
	?>
	<div dir="rtl">
		<p><label for="cns-items"><strong>کالاهای مرتبط</strong></label><br>
			<select class="wc-product-search" multiple="multiple" id="cns-items" style="width:100%" name="cns_items[]" data-placeholder="نام یا کد کالا…" data-action="woocommerce_json_search_products"><?php foreach ( cns_post_items( $post->ID ) as $id ) : $product = wc_get_product( $id ); if ( $product ) : ?><option value="<?php echo (int) $id; ?>" selected><?php echo esc_html( $product->get_name() ); ?></option><?php endif; endforeach; ?></select>
			<span class="description">زیر نوشته نشان داده می‌شوند و در صفحه‌ی هر کالا هم پیوندی به این نوشته می‌آید.</span></p>
		<p><label for="cns-from"><strong>منبع‌ها</strong></label><br>
			<textarea class="widefat" rows="4" id="cns-from" name="<?php echo esc_attr( CNS_POST_FROM ); ?>" placeholder="عنوان کتاب یا صفحه | https://…"><?php echo esc_textarea( (string) get_post_meta( $post->ID, CNS_POST_FROM, true ) ); ?></textarea>
			<span class="description">هر خط یک منبع. نشانی اختیاری است.</span></p>
		<p><label><input type="checkbox" name="<?php echo esc_attr( CNS_POST_OK ); ?>" value="yes" data-cns-ok <?php checked( 'yes', get_post_meta( $post->ID, CNS_POST_OK, true ) ); ?><?php disabled( ! current_user_can( 'publish_posts' ) ); ?>> <strong>متن و منبع‌ها را بررسی و تأیید کرده‌ام</strong></label><br>
			<span class="description">بدون این تأیید، نوشته منتشر نمی‌شود و «در انتظار بازبینی» می‌ماند. نام نویسنده همان «نام نمایشی» شما در شناسنامه‌ی کاربری است؛ نام کاربری ورود هیچ‌وقت نشان داده نمی‌شود.</span></p>
	</div>
	<script>
	addEventListener('load', () => { // اسکریپت‌های ویرایشگر بعد از این کادر بار می‌شوند.
		const box = document.querySelector('[data-cns-ok]'), data = window.wp?.data;
		box.addEventListener('change', () => data?.dispatch('core/editor')?.editPost?.({ meta: { <?php echo esc_js( CNS_POST_OK ); ?>: box.checked ? 'yes' : '' } }));
		// ویرایشگر بلوکی پیام‌های معمول پیشخوان را نشان نمی‌دهد؛ دلیل منتشر نشدن همان‌جا گفته می‌شود.
		let asked = false;
		data?.subscribe?.(() => {
			const post = data.select('core/editor');
			if (!post?.isSavingPost) return;
			if (post.isSavingPost()) { asked ||= !post.isAutosavingPost() && ['publish', 'future'].includes(post.getEditedPostAttribute('status')); return; }
			if (!asked) return;
			asked = false;
			if (post.getCurrentPostAttribute('status') === 'pending') setTimeout(() => {
				data.dispatch('core/notices').removeNotice('editor-save');
				data.dispatch('core/notices').createErrorNotice('نوشته منتشر نشد و «در انتظار بازبینی» ماند. متن و منبع‌ها را بخوانید، تیک «بررسی و تأیید کرده‌ام» را در کادر مجله‌ی پایین صفحه بزنید و دوباره منتشر کنید.', { id: 'cns-journal' });
			}, 400);
			else data.dispatch('core/notices').removeNotice('cns-journal');
		});
	});
	</script>
	<?php
}

add_action( 'save_post_post', function ( $id ) {
	if ( ! isset( $_POST['cns_journal_nonce'] ) || ! is_string( $_POST['cns_journal_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['cns_journal_nonce'] ), 'cns_journal' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || (int) ( $_POST['post_ID'] ?? 0 ) !== (int) $id || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$items = array_slice( array_filter( array_map( 'absint', is_array( $_POST['cns_items'] ?? null ) ? $_POST['cns_items'] : array() ), fn( $one ) => 'product' === get_post_type( $one ) ), 0, 20 );
	if ( $items !== cns_post_items( $id ) ) {
		delete_post_meta( $id, CNS_POST_ITEM );
		foreach ( array_unique( $items ) as $item ) {
			add_post_meta( $id, CNS_POST_ITEM, $item );
		}
	}
	$from = isset( $_POST[ CNS_POST_FROM ] ) && is_string( $_POST[ CNS_POST_FROM ] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST[ CNS_POST_FROM ] ) ) ) : '';
	'' === $from ? delete_post_meta( $id, CNS_POST_FROM ) : update_post_meta( $id, CNS_POST_FROM, wp_slash( $from ) );
	if ( current_user_can( 'publish_posts' ) ) {
		isset( $_POST[ CNS_POST_OK ] ) ? update_post_meta( $id, CNS_POST_OK, 'yes' ) : ( 'publish' === get_post_status( $id ) || delete_post_meta( $id, CNS_POST_OK ) );
	}
} );

/** صفحه‌ی فهرست مجله با یک دکمه ساخته می‌شود. تا اولین نوشته منتشر نشود، در گوگل و نقشه‌ی سایت نمی‌آید. */
add_action( 'admin_post_cns_journal_page', function () {
	check_admin_referer( 'cns_journal_page' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.', '', array( 'response' => 403 ) );
	}
	if ( ! get_post( (int) get_option( 'page_for_posts' ) ) ) {
		$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'مجله', 'post_name' => 'magazine' ) );
		$id && update_option( 'page_for_posts', $id );
	}
	wp_safe_redirect( cns_seo_url( 'tree' ) );
	exit;
} );
