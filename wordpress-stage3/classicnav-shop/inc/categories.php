<?php
/**
 * دسته‌های فروشگاه: ساخت دسته و زیردسته، مشخصات و فیلترهای هر دسته، جای دسته در منو و عنوان گوگل؛ همه از
 * «محصولات › دسته‌ها» در پیشخوان و بدون کدنویسی.
 */

defined( 'ABSPATH' ) || exit;

/**
 * تنظیم آغازین دسته‌ها: [کلید، نام، مشخصات]. مشخصات هر دسته بعد از اولین بار فقط از پیشخوان عوض می‌شود.
 * هر مشخصه: «کلید» یا «کلید:نام» و با * یعنی فیلتر هم دارد.
 */
function cns_category_presets(): array {
	return array(
		'سکه‌ها'                      => array( 'coin', 'country era* ruler* denomination material* fineness weight diameter catalog mint* grade* condition feature striking year:سال_ضرب calendar' ),
		'اسکناس‌ها'                   => array( 'banknote', 'country era* ruler* denomination* serial serialtype catalog signature* watermark print grade* condition feature year:سال_انتشار' ),
		'مدال‌ها'                     => array( 'medal', 'country era* ruler* material* fineness weight diameter grade condition year' ),
		'خطای ضرب'                   => array( 'error', '' ), // زیردسته‌ی سکه‌ها؛ مشخصاتش را از آن می‌گیرد.
		'مجموعه'                     => array( 'set', '' ),
		'عتیقه‌جات و اشیای قدیمی'     => array( 'antique', 'age*:قدمت_تقریبی era*:دوره‌ی_تاریخی origin*:محل_ساخت material* dimensions weight artist:هنرمند_یا_سازنده condition*:وضعیت_سلامت restoration:سابقه‌ی_تعمیر_و_مرمت authenticity' ),
		'صنایع دستی'                 => array( 'handicraft', 'artist*:هنرمند_یا_سازنده age:قدمت_تقریبی era*:دوره‌ی_تاریخی city*:محل_ساخت material* technique* dimensions weight condition:وضعیت_سلامت restoration:سابقه‌ی_تعمیر_و_مرمت' ),
		'آثار هنری'                  => array( 'art', 'creator* style* technique*:تکنیک dimensions year:سال_خلق' ),
		'سایر کالاهای کلکسیونی'       => array( 'other', 'era* material* dimensions condition year' ),
	);
}

function cns_apply_preset( WP_Term $term ): void {
	$preset = cns_category_presets()[ $term->name ] ?? null;
	if ( ! $preset || get_term_meta( $term->term_id, 'cns_key', true ) ) {
		return;
	}
	update_term_meta( $term->term_id, 'cns_key', $preset[0] );
	if ( in_array( $preset[0], array( 'error', 'set' ), true ) ) {
		update_term_meta( $term->term_id, 'cns_menu', 'yes' );
	}
	if ( 'set' === $preset[0] ) {
		update_term_meta( $term->term_id, 'cns_menu_label', 'مجموعه‌ها' );
	}
	update_term_meta( $term->term_id, 'cns_specs', cns_preset_specs( $preset[1] ) );
}

/** فهرست فشرده‌ی بالا → مشخصات یک دسته */
function cns_preset_specs( string $codes ): array {
	$specs = array();
	foreach ( array_filter( explode( ' ', $codes ) ) as $code ) {
		[ $code, $label ] = explode( ':', $code ) + array( '', '' );
		$key              = rtrim( $code, '*' );
		$specs[]          = array(
			'key'    => $key,
			'label'  => $label ? str_replace( '_', ' ', $label ) : cns_spec_names()[ $key ][0],
			'filter' => str_contains( $code, '*' ),
		);
	}
	return $specs;
}

/**
 * مشخصات تازه‌ی نسخه‌ی ۱٫۸ برای دسته‌هایی که از قبل ساخته شده‌اند. فقط اضافه می‌کند: ترتیب، فیلتر و نام‌هایی که مدیر گذاشته
 * می‌ماند و مشخصه‌ای که او برداشته، برنمی‌گردد. نام پیش‌فرض قدیمی فقط اگر دست نخورده باشد به نام دقیق‌تر عوض می‌شود.
 */
function cns_add_new_specs( WP_Term $term ): void {
	$new = array(
		'coin'       => array( 'feature', 'striking', 'calendar' ),
		'banknote'   => array( 'serialtype', 'print', 'feature' ),
		'antique'    => array( 'era', 'weight', 'artist' ),
		'handicraft' => array( 'age', 'era', 'weight', 'condition', 'restoration' ),
	);
	$old = array(
		'banknote'   => array( 'year' => 'سال' ),
		'antique'    => array( 'age' => 'قدمت', 'origin' => 'منشأ', 'condition' => 'وضعیت ظاهری', 'restoration' => 'مرمت' ),
		'handicraft' => array( 'artist' => 'هنرمند', 'city' => 'شهر سازنده' ),
	);
	$key   = (string) get_term_meta( $term->term_id, 'cns_key', true );
	$specs = get_term_meta( $term->term_id, 'cns_specs', true );
	if ( ! isset( $new[ $key ] ) || ! is_array( $specs ) || ! $specs ) {
		return;
	}
	$preset = array_column( cns_preset_specs( array_column( cns_category_presets(), 1, 0 )[ $key ] ), null, 'key' );
	foreach ( $specs as &$spec ) {
		if ( isset( $old[ $key ][ $spec['key'] ?? '' ] ) && $old[ $key ][ $spec['key'] ] === $spec['label'] ) {
			$spec['label'] = $preset[ $spec['key'] ]['label'];
		}
		unset( $spec['ask'] );
	}
	unset( $spec );
	$order = array_keys( $preset );
	foreach ( $new[ $key ] as $add ) {
		$have = array_column( $specs, 'key' );
		if ( in_array( $add, $have, true ) || in_array( $add, array_map( 'cns_spec_key', array_column( $specs, 'label' ) ), true ) ) {
			continue;
		}
		// بعد از نزدیک‌ترین مشخصه‌ی پیش از خودش می‌نشیند؛ اگر هیچ‌کدام نبود، ته فهرست.
		$at = false;
		for ( $i = array_search( $add, $order, true ) - 1; $i >= 0 && false === $at; $i-- ) {
			$at = array_search( $order[ $i ], $have, true );
		}
		array_splice( $specs, false === $at ? count( $specs ) : $at + 1, 0, array( $preset[ $add ] ) );
	}
	update_term_meta( $term->term_id, 'cns_specs', $specs );
}

add_action( 'init', function () {
	global $wpdb;
	if ( (int) get_option( 'cns_setup' ) !== 1 || ! taxonomy_exists( 'product_cat' ) || wp_installing() || '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $wpdb->prefix . 'cns_setup' ) ) ) {
		return; // هنوز نصب نشده، یا همین حالا درخواست دیگری انجامش می‌دهد.
	}
	foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ) as $term ) {
		cns_add_new_specs( $term );
	}
	cns_wanted_install();
	cns_index_restart(); // «ویژگی» کالاهای قبلی حالا در فیلترها با نام مشخصه‌ی خودش می‌آید.
	update_option( 'cns_setup', 2 );
	$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $wpdb->prefix . 'cns_setup' ) );
}, 31 );

/** یک بار پس از نصب یا به‌روزرسانی: جدول‌های نمایه، و دسته‌های تازه کنار دسته‌های موجود. هیچ دسته‌ای حذف یا تغییر نام داده نمی‌شود. */
add_action( 'init', function () {
	if ( (int) get_option( 'cns_setup' ) >= 1 || ! taxonomy_exists( 'product_cat' ) || wp_installing() ) {
		return;
	}
	global $wpdb;
	if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $wpdb->prefix . 'cns_setup' ) ) ) {
		return;
	}
	cns_index_install();
	cns_wanted_install();
	$place = count( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'fields' => 'ids' ) ) );
	foreach ( cns_category_presets() as $name => [ $key ] ) {
		if ( in_array( $key, array( 'antique', 'handicraft', 'art', 'other' ), true ) && ! term_exists( $name, 'product_cat' ) ) {
			$new = wp_insert_term( $name, 'product_cat' ); // تا کالایی نداشته باشد در منو و گوگل دیده نمی‌شود.
			// بعد از دسته‌های موجود، به همین ترتیب. مدیر در «محصولات › دسته‌ها» جابه‌جایشان می‌کند.
			is_wp_error( $new ) || update_term_meta( $new['term_id'], 'order', ++$place );
		}
	}
	foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ) as $term ) {
		cns_apply_preset( $term );
	}
	update_option( 'cns_setup', 2 );
	$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $wpdb->prefix . 'cns_setup' ) );
}, 30 );

// دسته‌ای که بعداً با یکی از همین نام‌ها ساخته شود (مثلاً هنگام ورود اولیه‌ی کالاها) مشخصات آماده‌اش را می‌گیرد.
add_action( 'created_product_cat', function ( $term_id ) {
	$term = get_term( $term_id, 'product_cat' );
	$term instanceof WP_Term && cns_apply_preset( $term );
}, 5 );

/* ---- آنچه قالب از دسته‌ها می‌پرسد ---- */

/** کلید ثابت دسته: coin، banknote و… یا نامک خود دسته. */
function cns_category_key( WP_Term $term ): string {
	$key = (string) get_term_meta( $term->term_id, 'cns_key', true );
	return $key ? $key : urldecode( $term->slug );
}

function cns_category_by_key( string $key ): ?WP_Term {
	foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ) as $term ) {
		if ( cns_category_key( $term ) === $key ) {
			return $term;
		}
	}
	return null;
}

function cns_category_in_menu( WP_Term $term ): bool {
	$menu = get_term_meta( $term->term_id, 'cns_menu', true );
	return $menu ? 'yes' === $menu : ! $term->parent;
}

/**
 * دسته‌هایی که کالا دارند و باید در منو و ردیف بالای ویترین بیایند، به ترتیب «محصولات › دسته‌ها».
 *
 * @return array<int,array{term:WP_Term,key:string,label:string,menu:string,count:int}>
 */
function cns_shelves(): array {
	$counts = cns_category_counts();
	$out    = array();
	foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) ) as $term ) {
		if ( ! empty( $counts[ $term->term_id ] ) && cns_category_in_menu( $term ) ) {
			$menu  = (string) get_term_meta( $term->term_id, 'cns_menu_label', true );
			$out[] = array( 'term' => $term, 'key' => cns_category_key( $term ), 'label' => $term->name, 'menu' => $menu ? $menu : $term->name, 'count' => $counts[ $term->term_id ] );
		}
	}
	return $out;
}

/** زیردسته‌های کالادار یک دسته که در ردیف بالا نیستند: [دسته] */
function cns_subcategories( int $term_id ): array {
	$counts = cns_category_counts();
	return array_values( array_filter(
		get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'parent' => $term_id ) ),
		fn( $term ) => ! empty( $counts[ $term->term_id ] ) && ! cns_category_in_menu( $term )
	) );
}

/** فیلترهای یک دسته: [کلید => نام]. در ویترین کلی، دوره و پادشاه. */
function cns_category_filters( int $term_id ): array {
	if ( ! $term_id ) {
		return array( 'era' => 'دوره', 'ruler' => 'پادشاه' );
	}
	return array_map( fn( $spec ) => $spec['label'], array_filter( cns_category_specs( $term_id ), fn( $spec ) => $spec['filter'] ) );
}

/* ---- نشانی قبلی دسته بعد از عوض کردن نامک گم نشود ---- */

add_action( 'edit_terms', function ( $term_id, $taxonomy ) {
	$term = 'product_cat' === $taxonomy ? get_term( $term_id, 'product_cat' ) : null;
	if ( $term instanceof WP_Term ) {
		$GLOBALS['cns_slug_before'][ $term_id ] = $term->slug;
	}
}, 10, 2 );
add_action( 'edited_product_cat', function ( $term_id ) {
	$old  = $GLOBALS['cns_slug_before'][ $term_id ] ?? '';
	$term = get_term( $term_id, 'product_cat' );
	if ( $old && $term instanceof WP_Term && $term->slug !== $old ) {
		$slugs = (array) get_option( 'cns_old_slugs', array() );
		unset( $slugs[ $term->slug ] );
		$slugs[ $old ] = (int) $term_id;
		update_option( 'cns_old_slugs', $slugs, false );
	}
}, 60 );
add_action( 'template_redirect', function () {
	$slug = is_404() ? basename( (string) get_query_var( 'product_cat' ) ) : '';
	$id   = $slug ? ( (array) get_option( 'cns_old_slugs', array() ) )[ sanitize_title( $slug ) ] ?? 0 : 0;
	$url  = $id ? get_term_link( $id, 'product_cat' ) : '';
	if ( $url && ! is_wp_error( $url ) ) {
		wp_safe_redirect( $url, 301, 'Classic Nav' );
		exit;
	}
} );

/* ---- صفحه‌ی ساخت و ویرایش دسته ---- */

add_action( 'product_cat_add_form_fields', function () {
	echo '<div class="form-field"><p>برای ساختن زیردسته، «دسته مادر» را انتخاب کنید. مشخصات، فیلترها، جای دسته در منو و عنوان گوگل را بعد از ساختن، با زدن «ویرایش» روی همان دسته بگذارید. زیردسته مشخصات دسته‌ی مادر را خودکار دارد.</p></div>';
}, 5 );

function cns_spec_editor_row( $i, string $key = '', array $spec = array() ): string {
	$name = 'cns_specs[' . $i . ']';
	return sprintf(
		'<tr><td class="cns-move" title="جابه‌جا کنید">☰</td><td><input type="hidden" name="%1$s[key]" value="%2$s"><input type="text" name="%1$s[label]" value="%3$s" placeholder="مثل وزن" aria-label="نام مشخصه"></td><td><label><input type="checkbox" name="%1$s[filter]" value="1"%4$s> در ویترین فیلتر شود</label></td><td><button type="button" class="button-link button-link-delete" data-cns-drop>برداشتن</button></td></tr>',
		esc_attr( $name ),
		esc_attr( $key ),
		esc_attr( $spec['label'] ?? '' ),
		checked( ! empty( $spec['filter'] ), true, false )
	);
}

add_action( 'product_cat_edit_form_fields', function ( $term ) {
	wp_enqueue_script( 'jquery-ui-sortable' );
	$menu   = (string) get_term_meta( $term->term_id, 'cns_menu', true );
	$parent = $term->parent ? cns_category_specs( (int) $term->parent ) : array();
	wp_nonce_field( 'cns_category', 'cns_category_nonce' );
	?>
<tr class="form-field"><th scope="row">مشخصات کالاهای این دسته</th><td>
	<?php if ( $parent ) : ?><p>از دسته‌ی مادر می‌آید: <strong><?php echo esc_html( implode( '، ', array_column( $parent, 'label' ) ) ); ?></strong></p><?php endif; ?>
	<table class="widefat striped" id="cns-specs" style="max-width:820px"><thead><tr><th style="width:24px"></th><th>نام مشخصه</th><th>فیلتر</th><th></th></tr></thead><tbody>
	<?php
	$i = 0;
	foreach ( cns_own_specs( $term->term_id ) as $key => $spec ) {
		echo cns_spec_editor_row( $i++, $key, $spec ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	?>
	</tbody></table>
	<p><button type="button" class="button" data-cns-add>افزودن مشخصه</button></p>
	<p class="description">این مشخصات در فرم کالا، صفحه‌ی کالا و فیلترهای همین دسته می‌آیند. اگر برای کالایی خالی باشد، در صفحه‌ی آن دیده نمی‌شود. برداشتن یک مشخصه، نوشته‌های قبلی کالاها را پاک نمی‌کند؛ اگر دوباره با همان نام اضافه‌اش کنید، برمی‌گردند.</p>
	<template id="cns-spec-row"><?php echo cns_spec_editor_row( '__i__' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></template>
	<style>#cns-specs td{vertical-align:middle}#cns-specs input[type=text]{width:100%}#cns-specs .cns-move{cursor:move;color:#787c82}</style>
	<script>
	jQuery( $ => {
		const body = $( '#cns-specs tbody' );
		let next = body.children().length;
		body.sortable( { handle: '.cns-move', axis: 'y' } );
		$( '[data-cns-add]' ).on( 'click', () => { body.append( document.getElementById( 'cns-spec-row' ).innerHTML.replaceAll( '__i__', next++ ) ); body.find( 'input[type=text]' ).last().trigger( 'focus' ); } );
		body.on( 'click', '[data-cns-drop]', event => $( event.currentTarget ).closest( 'tr' ).remove() );
	} );
	</script>
</td></tr>
<tr class="form-field"><th scope="row"><label for="cns_menu">نمایش در منو</label></th><td><select name="cns_menu" id="cns_menu">
	<option value="">خودکار (دسته‌ی اصلی بله، زیردسته نه)</option><option value="yes"<?php selected( $menu, 'yes' ); ?>>در منو و ردیف بالای ویترین بیاید</option><option value="no"<?php selected( $menu, 'no' ); ?>>نیاید</option></select>
	<p class="description">دسته‌ی بدون کالا هیچ‌وقت در منو نمی‌آید.</p></td></tr>
<tr class="form-field"><th scope="row"><label for="cns_menu_label">نام در منو</label></th><td><input type="text" name="cns_menu_label" id="cns_menu_label" value="<?php echo esc_attr( get_term_meta( $term->term_id, 'cns_menu_label', true ) ); ?>"><p class="description">خالی بماند، همان نام دسته نوشته می‌شود.</p></td></tr>
<tr class="form-field"><th scope="row"><label for="cns_seo_title">عنوان در گوگل</label></th><td><input type="text" name="cns_seo_title" id="cns_seo_title" value="<?php echo esc_attr( get_term_meta( $term->term_id, 'cns_seo_title', true ) ); ?>"><p class="description">خالی بماند، نام دسته نوشته می‌شود.</p></td></tr>
<tr class="form-field"><th scope="row"><label for="cns_seo_text">توضیح در گوگل</label></th><td><textarea name="cns_seo_text" id="cns_seo_text" rows="3"><?php echo esc_textarea( get_term_meta( $term->term_id, 'cns_seo_text', true ) ); ?></textarea><p class="description">یک یا دو جمله. خالی بماند، «توضیحات» دسته به کار می‌رود.</p></td></tr>
	<?php
}, 20 );

add_action( 'edited_product_cat', function ( $term_id ) {
	if ( ! isset( $_POST['cns_category_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['cns_category_nonce'] ), 'cns_category' ) || ! current_user_can( 'edit_term', $term_id ) ) {
		return;
	}
	$term  = get_term( $term_id, 'product_cat' );
	$taken = $term->parent ? cns_category_specs( (int) $term->parent ) : array();
	$specs = array();
	foreach ( (array) wp_unslash( $_POST['cns_specs'] ?? array() ) as $row ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- پایین‌تر.
		$label = is_array( $row ) ? mb_substr( sanitize_text_field( $row['label'] ?? '' ), 0, 60 ) : '';
		if ( '' === $label ) {
			continue;
		}
		$key = sanitize_key( $row['key'] ?? '' );
		$key = $key ? $key : cns_spec_key( $label );
		if ( ! isset( $taken[ $key ] ) ) {
			$taken[ $key ] = true;
			$specs[]       = array( 'key' => $key, 'label' => $label, 'filter' => ! empty( $row['filter'] ) );
		}
	}
	update_term_meta( $term_id, 'cns_specs', $specs );
	$menu = sanitize_key( $_POST['cns_menu'] ?? '' );
	update_term_meta( $term_id, 'cns_menu', in_array( $menu, array( 'yes', 'no' ), true ) ? $menu : '' );
	foreach ( array( 'cns_menu_label', 'cns_seo_title' ) as $name ) {
		update_term_meta( $term_id, $name, sanitize_text_field( wp_unslash( $_POST[ $name ] ?? '' ) ) );
	}
	update_term_meta( $term_id, 'cns_seo_text', sanitize_textarea_field( wp_unslash( $_POST['cns_seo_text'] ?? '' ) ) );
}, 10 );
