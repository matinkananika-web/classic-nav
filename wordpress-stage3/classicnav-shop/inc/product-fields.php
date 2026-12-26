<?php
/**
 * فیلدهای کالا در پنل مدیریت: وضعیت، تعداد نامشخص، نوع، عکس‌ها، قصه و منبع‌ها.
 * مشخصات اختصاصی هر دسته (دوره، وزن، هنرمند و…) زبانه‌ی خودشان را دارند: specs.php
 */

defined( 'ABSPATH' ) || exit;

function cns_product_fields(): array {
	return array(
		'_cn_type'         => array( 'نوع', 'مثل سکه‌ی نقره؛ خالی بماند، نام دسته نوشته می‌شود.' ),
		'_cn_photo_labels' => array( 'نام عکس‌ها', 'به ترتیب عکس محصول و گالری، با | جدا کنید. خالی بماند: رو | پشت. برای عکس‌های بعدی مثلاً لبه، جزئیات، ایراد.' ),
		'_cn_photo_note'   => array( 'توضیح عکس‌ها', 'اختیاری؛ زیر عکس‌ها نوشته می‌شود.' ),
		'_cn_story_title'  => array( 'عنوان قصه', 'متن قصه همان «توضیحات» کالاست.' ),
	);
}

/** متن‌های چندخطی: [نام، راهنما] */
function cns_product_texts(): array {
	return array(
		'_cn_expert'  => array( 'توضیح تخصصی', 'شرح فنی همین قطعه. خالی بماند، در صفحه دیده نمی‌شود.' ),
		'_cn_defects' => array( 'وضعیت فیزیکی و ایرادها', 'ساییدگی، لکه، پارگی، خط و هرچه خریدار باید پیش از خرید بداند. فقط آنچه خودتان دیده‌اید.' ),
		'_cn_sources' => array( 'منبع‌های قصه', 'هر خط یک منبع: عنوان | نشانی' ),
	);
}

add_action( 'woocommerce_product_options_general_product_data', function () {
	global $product_object;
	echo '<div class="options_group">';
	woocommerce_wp_select( array(
		'id'          => CNS_STATUS,
		'label'       => 'وضعیت کالا',
		'value'       => $product_object ? cns_status( $product_object ) : CNS_INQUIRY,
		'options'     => cns_statuses(),
		'description' => 'فقط «موجود و قابل خرید» به سبد می‌رود. بعد از فروش آخرین عدد، خودکار «فروخته‌شده» می‌شود و صفحه و قصه‌اش می‌ماند.',
		'desc_tip'    => true,
	) );
	woocommerce_wp_checkbox( array(
		'id'          => CNS_UNIQUE,
		'label'       => 'تک‌نسخه',
		'description' => 'نمونه‌ی دیگری از این قطعه شناخته‌شده نیست. به تعداد موجودی ربطی ندارد و سایت هیچ‌وقت خودش آن را روشن نمی‌کند.',
	) );
	foreach ( cns_product_fields() as $key => [ $label, $help ] ) {
		woocommerce_wp_text_input( array(
			'id'          => $key,
			'label'       => $label,
			'description' => $help,
			'desc_tip'    => true,
		) );
	}
	foreach ( cns_product_texts() as $key => [ $label, $help ] ) {
		woocommerce_wp_textarea_input( array(
			'id'          => $key,
			'label'       => $label,
			'description' => $help,
			'desc_tip'    => true,
			'rows'        => 4,
			'style'       => 'height:auto',
		) );
	}
	echo '</div>';
	cns_photo_label_script();
} );

add_action( 'woocommerce_product_options_stock_fields', function () {
	global $product_object;
	// کالای قدیمی که تعدادش را کسی وارد نکرده: خانه خالی دیده می‌شود تا عدد موقت با عدد واقعی اشتباه نشود.
	if ( $product_object && ! cns_stock_confirmed( $product_object ) && $product_object->get_stock_quantity() > 0 ) {
		echo '<input type="hidden" name="cns_qty_unknown" value="1"><p class="form-field"><strong style="color:#b32d2e">تعداد واقعی این کالا هنوز وارد نشده است.</strong> تا عدد را در خانه‌ی بالا ننویسید، خریدنی نمی‌شود.</p>';
		echo '<script>jQuery(function($){$("#_stock").val("").attr("placeholder","تعداد واقعی را بنویسید")})</script>';
	}
} );
// phpcs:disable WordPress.Security.NonceVerification -- ووکامرس nonce و دسترسی را پیش از این قلاب بررسی کرده است.
add_action( 'woocommerce_admin_process_product_object', function ( WC_Product $product ) {
	if ( ! isset( $_POST[ CNS_STATUS ] ) ) {
		return;
	}
	foreach ( array_keys( cns_product_fields() ) as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			$product->update_meta_data( $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
		}
	}
	foreach ( array_keys( cns_product_texts() ) as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			$product->update_meta_data( $key, trim( sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) ) );
		}
	}
	if ( ! empty( $_POST['cns_qty_unknown'] ) && isset( $_POST['_stock'] ) && '' === trim( (string) $_POST['_stock'] ) ) {
		$product->set_stock_quantity( $product->get_data()['stock_quantity'] ); // خانه خالی ماند؛ چیزی عوض نمی‌شود.
		$product->update_meta_data( CNS_STOCK_CONFIRMED, 'no' );
	} elseif ( $product->get_manage_stock( 'edit' ) ) {
		$product->update_meta_data( CNS_STOCK_CONFIRMED, 'yes' );
	}
	if ( isset( $_POST[ CNS_UNIQUE ] ) ) {
		$product->update_meta_data( CNS_UNIQUE, 'yes' );
	} else {
		$product->delete_meta_data( CNS_UNIQUE );
	}

	$wanted = sanitize_key( wp_unslash( $_POST[ CNS_STATUS ] ) );
	cns_set_status( $product, $wanted );
	cns_normalize( $product );
	$got = $product->get_meta( CNS_STATUS );
	if ( $got !== $wanted ) {
		$why = array(
			CNS_NOPRICE => 'قیمت خالی است.',
			CNS_SOLD    => 'تعداد موجودی صفر است. برای برگشتن به ویترین، در بخش «موجودی» تعداد را بیشتر از صفر بگذارید.',
			CNS_BUYABLE => 'قیمت گذاشته شد. اگر نمی‌خواهید آنلاین فروخته شود، وضعیت را «فقط استعلام» کنید.',
		);
		set_transient( 'cns_note_' . get_current_user_id(), sprintf( 'وضعیت این کالا «%s» شد: %s', cns_statuses()[ $got ], $why[ $got ] ?? 'موجودی دوباره گذاشته شد.' ), 60 );
	}
}, 30 );
// phpcs:enable

add_action( 'admin_notices', function () {
	$key  = 'cns_note_' . get_current_user_id();
	$note = get_transient( $key );
	if ( $note ) {
		delete_transient( $key );
		printf( '<div class="notice notice-warning"><p>%s</p></div>', esc_html( $note ) );
	}
} );

/** رونوشت یک کالا تک‌نسخه نیست، مگر آنکه مدیر دوباره انتخابش کند. */
add_filter( 'woocommerce_duplicate_product_exclude_meta', fn( $keys ) => array_merge( (array) $keys, array( CNS_UNIQUE ) ) );

function cns_is_unique( WC_Product $product ): bool {
	return 'yes' === $product->get_meta( CNS_UNIQUE );
}

/** دقیقاً یک عدد مانده است و این عدد واقعی است. */
function cns_is_last_one( WC_Product $product ): bool {
	return $product->managing_stock() && 1 === (int) $product->get_stock_quantity() && cns_stock_confirmed( $product );
}

/** جای «رو | پشت | لبه» نوشتن، کنار هر عکس نام خودش را می‌نویسید. بدون جاوااسکریپت همان خانه‌ی متنی می‌ماند. */
function cns_photo_label_script(): void {
	?>
<datalist id="cns-photo-names"><option value="رو"><option value="پشت"><option value="لبه"><option value="جزئیات"><option value="ایراد"><option value="بسته‌بندی"></datalist>
<style>.cns-photos{display:flex;flex-wrap:wrap;gap:10px}.cns-photos label{float:none!important;width:92px!important;margin:0!important;display:grid!important;gap:4px}.cns-photos img{width:92px;height:70px;object-fit:contain;background:#f6f5f4}.cns-photos input{width:100%!important;float:none!important}</style>
<script>
jQuery( $ => {
	const field = $( '#_cn_photo_labels' ), names = new Map();
	const box = $( '<span class="cns-photos"></span>' ).insertBefore( field.hide() );
	const ids = () => [ ...new Set( [ $( '#_thumbnail_id' ).val(), ...String( $( '#product_image_gallery' ).val() || '' ).split( ',' ) ].filter( id => +id > 0 ) ) ];
	const picture = id => $( `#product_images_container [data-attachment_id="${ id }"] img` ).attr( 'src' ) || $( '#set-post-thumbnail img' ).attr( 'src' ) || '';
	const write = () => field.val( ids().map( id => ( names.get( id ) || '' ).replaceAll( '|', ' ' ).trim() ).join( ' | ' ).replace( /[\s|]+$/, '' ) );
	field.val().split( '|' ).forEach( ( name, i ) => ids()[ i ] && names.set( ids()[ i ], name.trim() ) );
	let shown = '';
	function draw() {
		const now = ids();
		if ( now.join() === shown ) return;
		shown = now.join();
		box.empty();
		now.forEach( ( id, i ) => $( '<label>' ).append( $( '<img alt="">' ).attr( 'src', picture( id ) ), $( '<input type="text" list="cns-photo-names">' ).attr( { placeholder: [ 'رو', 'پشت' ][ i ] || 'مثل لبه', 'aria-label': `نام عکس ${ i + 1 }` } ).val( names.get( id ) || '' ).on( 'input', event => { names.set( id, event.target.value ); write(); } ) ).appendTo( box ) );
		if ( ! now.length ) box.text( 'اول عکس محصول را بگذارید.' );
		names.size && write();
	}
	draw();
	setInterval( draw, 1000 ); // ووکامرس با عوض شدن عکس‌ها خبری نمی‌دهد.
} );
</script>
	<?php
}
