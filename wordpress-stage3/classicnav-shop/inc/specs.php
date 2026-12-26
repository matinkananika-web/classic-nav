<?php
/**
 * مشخصات اختصاصی هر دسته. فهرست مشخصات را مدیر در صفحه‌ی ویرایش دسته می‌سازد (categories.php)؛ اینجا مقدارشان برای هر کالا
 * خوانده، نوشته و نشان داده می‌شود.
 *
 * هیچ مقداری خودکار ساخته نمی‌شود و مشخصه‌ی خالی در سایت دیده نمی‌شود.
 */

defined( 'ABSPATH' ) || exit;

const CNS_ASK = 'نیازمند استعلام'; // در «ویژگی‌ها»ی بعضی کالاهای قدیمی نوشته شده؛ یعنی هنوز معلوم نیست، پس مثل خالی است.

/** نام‌هایی که یک مشخصه را نشان می‌دهند؛ «درجه» و «کیفیت» یکی‌اند و دو بار نوشته نمی‌شوند. */
function cns_spec_names(): array {
	return array(
		'country'      => array( 'کشور' ),
		'era'          => array( 'دوره', 'دوره‌ی تاریخی', 'دوره تاریخی', 'دوره‌ی انتشار', 'دوره انتشار' ),
		'ruler'        => array( 'پادشاه', 'شاه' ),
		'year'         => array( 'سال', 'سال ضرب', 'سال چاپ', 'سال انتشار', 'سال خلق', 'سال ساخت', 'تاریخ تقریبی' ),
		'calendar'     => array( 'نوع تقویم', 'تقویم' ),
		'serial'       => array( 'شماره سریال', 'سریال', 'شماره‌ی سریال' ),
		'serialtype'   => array( 'نوع سریال' ),
		'denomination' => array( 'ارزش اسمی' ),
		'material'     => array( 'جنس' ),
		'fineness'     => array( 'عیار' ),
		'weight'       => array( 'وزن' ),
		'diameter'     => array( 'قطر' ),
		'mint'         => array( 'محل ضرب', 'ضرابخانه' ),
		'catalog'      => array( 'کاتالوگ' ),
		'signature'    => array( 'امضا', 'امضاها' ),
		'watermark'    => array( 'فیلیگران' ),
		'print'        => array( 'نوع چاپ' ),
		'feature'      => array( 'ویژگی خاص', 'ویژگی', 'ویژگی‌های خاص' ),
		'striking'     => array( 'خطای ضرب' ),
		'grade'        => array( 'کیفیت', 'درجه' ),
		'condition'    => array( 'وضعیت ظاهری', 'وضعیت سلامت' ),
		'age'          => array( 'قدمت', 'قدمت تقریبی' ),
		'origin'       => array( 'منشأ', 'منشا', 'محل ساخت' ),
		'dimensions'   => array( 'ابعاد' ),
		'restoration'  => array( 'مرمت', 'سابقه‌ی مرمت', 'سابقه تعمیر و مرمت' ),
		'authenticity' => array( 'اطلاعات اصالت', 'اصالت' ),
		'artist'       => array( 'هنرمند', 'هنرمند یا سازنده', 'سازنده' ),
		'city'         => array( 'شهر سازنده' ),
		'technique'    => array( 'تکنیک ساخت', 'تکنیک' ),
		'creator'      => array( 'خالق اثر' ),
		'style'        => array( 'سبک' ),
	);
}

/** کلید ثابت یک مشخصه از روی نامش. نام تازه هم همیشه همان کلید را می‌گیرد. */
function cns_spec_key( string $label ): string {
	static $known = null;
	if ( null === $known ) {
		$known = array();
		foreach ( cns_spec_names() as $key => $names ) {
			foreach ( $names as $name ) {
				$known[ cns_search_text( $name ) ] = $key;
			}
		}
	}
	$text = cns_search_text( $label );
	return $known[ $text ] ?? 'x' . substr( md5( $text ), 0, 12 );
}

/** جای ذخیره‌ی مقدار در مشخصات کالا. پنج‌تای اول از قبل همین نام‌ها را داشتند. */
function cns_spec_meta( string $key ): string {
	return in_array( $key, array( 'era', 'ruler', 'year', 'serial', 'country' ), true ) ? '_cn_' . $key : '_cn_spec_' . $key;
}

/**
 * مشخصات یک دسته، با آنچه از دسته‌ی مادر به ارث می‌برد.
 *
 * @return array<string,array{label:string,filter:bool}>
 */
function cns_category_specs( int $term_id ): array {
	$out = array();
	foreach ( array_merge( array_reverse( get_ancestors( $term_id, 'product_cat', 'taxonomy' ) ), array( $term_id ) ) as $id ) {
		$out += cns_own_specs( $id );
	}
	return $out;
}

/** فقط مشخصاتی که روی خود این دسته تعریف شده‌اند. */
function cns_own_specs( int $term_id ): array {
	$out = array();
	foreach ( (array) get_term_meta( $term_id, 'cns_specs', true ) as $spec ) {
		if ( is_array( $spec ) && ! empty( $spec['key'] ) && ! empty( $spec['label'] ) ) {
			$out[ $spec['key'] ] = array( 'label' => (string) $spec['label'], 'filter' => ! empty( $spec['filter'] ) );
		}
	}
	return $out;
}

/** مشخصات تعریف‌شده برای دسته‌های یک کالا. دسته‌ای که هنوز مشخصاتی ندارد، همان پنج مشخصه‌ی پایه را دارد. */
function cns_product_definitions( WC_Product $product ): array {
	$out = array();
	foreach ( cns_product_categories( $product ) as $term ) {
		$out += cns_category_specs( $term->term_id );
	}
	if ( ! $out ) {
		foreach ( array( 'country', 'era', 'ruler', 'serial', 'year' ) as $key ) {
			$out[ $key ] = array( 'label' => cns_spec_names()[ $key ][0], 'filter' => false );
		}
	}
	return $out;
}

/** دسته‌های کالا، ریزترین اول؛ مثل «خطای ضرب» پیش از «سکه‌ها». */
function cns_product_categories( WC_Product $product ): array {
	$terms = get_the_terms( $product->get_id(), 'product_cat' );
	$terms = is_array( $terms ) ? $terms : array();
	$depth = array();
	foreach ( $terms as $term ) {
		$depth[ $term->term_id ] = $term->parent ? count( get_ancestors( $term->term_id, 'product_cat', 'taxonomy' ) ) : 0;
	}
	usort( $terms, fn( $a, $b ) => array( $depth[ $b->term_id ], $a->term_id ) <=> array( $depth[ $a->term_id ], $b->term_id ) );
	return $terms;
}

/** «ویژگی‌ها»ی خود ووکامرس: [کلید، نام، مقدار، آیا ته فهرست بیاید (جایگاه ۱۰۰ به بالا)] */
function cns_product_attributes( WC_Product $product ): array {
	$out = array();
	foreach ( $product->get_attributes() as $attribute ) {
		if ( ! $attribute instanceof WC_Product_Attribute || ! $attribute->get_visible() ) {
			continue;
		}
		$values = $attribute->is_taxonomy()
			? wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) )
			: $attribute->get_options();
		if ( $values ) {
			$label = wc_attribute_label( $attribute->get_name(), $product );
			$out[] = array( cns_spec_key( $label ), $label, implode( '، ', $values ), $attribute->get_position() >= 100 );
		}
	}
	return $out;
}

/** مقدار یک مشخصه: آنچه در «مشخصات» نوشته شده، وگرنه ویژگی هم‌نام ووکامرس، وگرنه خالی. */
function cns_spec_value( WC_Product $product, string $key, ?array $attributes = null ): string {
	$value = trim( (string) $product->get_meta( cns_spec_meta( $key ) ) );
	if ( '' !== $value && CNS_ASK !== $value ) {
		return $value;
	}
	foreach ( $attributes ?? cns_product_attributes( $product ) as [ $k, , $v ] ) {
		if ( $k === $key && CNS_ASK !== $v ) {
			return $v;
		}
	}
	return '';
}

/** مشخصه‌های پرشده‌ای که به دسته‌ی کالا مربوط‌اند: [کلید => مقدار] */
function cns_product_specs( WC_Product $product ): array {
	$attributes = cns_product_attributes( $product );
	$out        = array();
	foreach ( cns_product_definitions( $product ) as $key => $spec ) {
		$value = cns_spec_value( $product, $key, $attributes );
		if ( '' !== $value ) {
			$out[ $key ] = $value;
		}
	}
	return $out;
}

/**
 * ردیف‌های شناسنامه‌ی کالا به ترتیب نمایش: [کلید، نام، مقدار].
 * ویژگی‌های ووکامرس، اگر باشند، به ترتیب خودشان پس از کشور، دوره و پادشاه می‌آیند. مشخصه‌ی خالی ردیف ندارد.
 */
function cns_spec_rows( WC_Product $product ): array {
	$specs      = cns_product_definitions( $product );
	$attributes = cns_product_attributes( $product );
	$rows       = array();
	$add        = function ( $key, $label, $value ) use ( &$rows ) {
		if ( ! isset( $rows[ $key ] ) && '' !== $value && CNS_ASK !== $value ) {
			$rows[ $key ] = array( $key, $label, $value );
		}
	};
	$spec_row   = function ( $key ) use ( $specs, $product, $attributes, $add ) {
		$value = cns_spec_value( $product, $key, $attributes );
		// سالی که عدد ندارد (مثل «دورهٔ جمهوری اسلامی») همان دوره است و دو بار نوشته نمی‌شود.
		$add( $key, $specs[ $key ]['label'], 'year' === $key && ! preg_match( '/[0-9۰-۹]/u', $value ) ? '' : $value );
	};
	foreach ( array_keys( $specs ) as $key ) {
		if ( ! in_array( $key, array( 'country', 'era', 'ruler' ), true ) ) {
			break;
		}
		$spec_row( $key );
	}
	foreach ( array( false, true ) as $at_end ) {
		foreach ( $attributes as [ $key, $label, $value, $end ] ) {
			if ( $end === $at_end ) {
				isset( $specs[ $key ] ) ? $spec_row( $key ) : $add( $key, $label, $value );
			}
		}
		if ( ! $at_end ) {
			$last = array_column( array_filter( $attributes, fn( $a ) => $a[3] ), 0 );
			array_map( $spec_row, array_diff( array_keys( $specs ), $last ) );
		}
	}
	return array_values( $rows );
}

/** مقدار یک مشخصه را روی کالا می‌گذارد (بدون ذخیره). سریال همان‌طور که هست می‌ماند؛ عدد تنها با رقم فارسی نوشته می‌شود. */
function cns_set_spec( WC_Product $product, string $key, string $value ): void {
	$value = trim( sanitize_text_field( $value ) );
	if ( ! in_array( $key, array( 'serial', 'catalog' ), true ) && preg_match( '/^\d+$/', $value ) ) {
		$value = strtr( $value, array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ) );
	}
	if ( '' === $value ) {
		$product->delete_meta_data( cns_spec_meta( $key ) );
	} else {
		$product->update_meta_data( cns_spec_meta( $key ), $value );
	}
}

/* ---- زبانه‌ی «مشخصات» در صفحه‌ی ویرایش کالا ---- */

/** همه‌ی دسته‌ها با مشخصاتشان، برای فرم کالا و فایل‌های نمونه: [شناسه‌ی دسته => مشخصات] */
function cns_all_category_specs(): array {
	$out = array();
	foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'fields' => 'ids' ) ) as $id ) {
		$out[ $id ] = cns_category_specs( (int) $id );
	}
	return $out;
}

add_filter( 'woocommerce_product_data_tabs', fn( $tabs ) => $tabs + array(
	'cns_specs' => array( 'label' => 'مشخصات', 'target' => 'cns_specs_data', 'class' => array(), 'priority' => 12 ),
) );

add_action( 'woocommerce_product_data_panels', function () {
	global $product_object, $wpdb;
	$all    = cns_all_category_specs();
	$base   = cns_product_definitions( new WC_Product_Simple() );
	$labels = array();
	foreach ( array_merge( $all, array( $base ) ) as $specs ) {
		foreach ( $specs as $key => $spec ) {
			$labels[ $key ] = $labels[ $key ] ?? $spec['label'];
		}
	}
	$attributes = $product_object ? cns_product_attributes( $product_object ) : array();
	$used       = array();
	// پیشنهاد مقدارهایی که قبلاً نوشته‌اید تا یک چیز با دو املا وارد نشود.
	foreach ( $wpdb->get_results( 'SELECT spec, value, COUNT(*) n FROM ' . cns_index_table( 'facets' ) . " WHERE spec <> 'serial' GROUP BY spec, value ORDER BY n DESC LIMIT 2000" ) as $row ) { // phpcs:ignore WordPress.DB
		if ( count( $used[ $row->spec ] ?? array() ) < 40 ) {
			$used[ $row->spec ][] = $row->value;
		}
	}
	echo '<div id="cns_specs_data" class="panel woocommerce_options_panel"><p class="cns-none" hidden>اول در کادر «دسته‌های محصولات» دسته‌ی کالا را انتخاب کنید تا مشخصات همان دسته اینجا بیاید.</p><div class="options_group">';
	foreach ( $labels as $key => $label ) {
		$value = $product_object ? trim( (string) $product_object->get_meta( cns_spec_meta( $key ) ) ) : '';
		$hint  = '' === $value && $product_object ? cns_spec_value( $product_object, $key, $attributes ) : '';
		printf(
			'<p class="form-field" data-cns-spec="%1$s"><label for="cns_spec_%1$s">%2$s</label><input type="text" class="short" id="cns_spec_%1$s" name="cns_spec[%1$s]" value="%3$s" placeholder="%4$s" list="cns_list_%1$s" autocomplete="off">%5$s</p>',
			esc_attr( $key ),
			esc_html( $label ),
			esc_attr( $value ),
			esc_attr( $hint ? $hint . ' (از «ویژگی‌ها»)' : '' ),
			'serial' === $key ? '<span class="description">همان‌طور که نوشته شده ذخیره می‌شود؛ صفرهای اول حذف نمی‌شوند.</span>' : ''
		);
		if ( ! empty( $used[ $key ] ) ) {
			printf( '<datalist id="cns_list_%s">%s</datalist>', esc_attr( $key ), implode( '', array_map( fn( $v ) => '<option value="' . esc_attr( $v ) . '">', $used[ $key ] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}
	echo '</div><p class="description" style="padding:0 12px 12px">خانه‌ی خالی در سایت نشان داده نمی‌شود. چیزی را که مطمئن نیستید، خالی بگذارید. فهرست این مشخصات را از «محصولات › دسته‌ها › ویرایش دسته» کم و زیاد کنید.</p></div>';
	?>
<script>
jQuery( $ => {
	const all = <?php echo wp_json_encode( array_map( fn( $specs ) => array_map( fn( $k, $s ) => array( $k, $s['label'] ), array_keys( $specs ), $specs ), $all ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ); ?>;
	const base = <?php echo wp_json_encode( array_map( fn( $k, $s ) => array( $k, $s['label'] ), array_keys( $base ), $base ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ); ?>;
	const panel = $( '#cns_specs_data' ), group = panel.find( '.options_group' );
	function show() {
		const ids = [ ...new Set( $( '#product_catchecklist input:checked' ).map( ( i, box ) => box.value ).get() ) ];
		const wanted = new Map();
		ids.forEach( id => ( all[ id ] || [] ).forEach( ( [ key, label ] ) => wanted.has( key ) || wanted.set( key, label ) ) );
		if ( ids.length && ! wanted.size ) base.forEach( ( [ key, label ] ) => wanted.set( key, label ) );
		panel.find( '.cns-none' ).prop( 'hidden', ids.length > 0 );
		group.children( '[data-cns-spec]' ).each( ( i, row ) => { row.style.display = wanted.has( row.dataset.cnsSpec ) ? '' : 'none'; } );
		wanted.forEach( ( label, key ) => { const row = group.children( `[data-cns-spec="${ key }"]` ); row.find( 'label' ).text( label ); group.append( row ); } );
	}
	$( '#product_catdiv' ).on( 'change', 'input[type=checkbox]', show );
	$( '#product_catchecklist' ).on( 'wpListAddEnd', show );
	show();
} );
</script>
	<?php
} );

add_action( 'woocommerce_admin_process_product_object', function ( WC_Product $product ) {
	// phpcs:ignore WordPress.Security.NonceVerification -- ووکامرس nonce و دسترسی را پیش از این قلاب بررسی کرده است.
	foreach ( (array) ( $_POST['cns_spec'] ?? array() ) as $key => $value ) {
		if ( is_string( $value ) && preg_match( '/^[a-z0-9]{1,30}$/', (string) $key ) ) {
			cns_set_spec( $product, (string) $key, wp_unslash( $value ) );
		}
	}
}, 20 );
