<?php
/**
 * ورود گروهی کالا از CSV: فایل نمونه‌ی فارسی برای هر دسته، و بررسی فایل پیش از آنکه درون‌ریز خود ووکامرس آن را بخواند.
 *
 * فایل هنگام بارگذاری یک‌دست می‌شود (کدگذاری، جداکننده، رقم فارسی قیمت، نام فارسی دسته و وضعیت) و اگر اکسل سریالی را خراب
 * کرده باشد، هیچ کالایی وارد نمی‌شود و شماره‌ی ردیف گفته می‌شود.
 */

defined( 'ABSPATH' ) || exit;

const CNS_CSV_DIGITS = 'تعداد رقم سریال'; // ستون کمکی فایل؛ در کالا ذخیره نمی‌شود.

/** ستون‌های مشترک همه‌ی دسته‌ها: [ستون ووکامرس => [نام فارسی، توضیح، نمونه]] */
function cns_csv_columns(): array {
	return array(
		'sku'                       => array( 'کد کالا', 'یکتا، با حرف و عدد انگلیسی. ردیفی که با # شروع شود خوانده نمی‌شود.', 'COIN-101' ),
		'name'                      => array( 'نام کالا', 'لازم است.', '' ),
		'category_ids'              => array( 'دسته', 'مثل: سکه‌ها — و برای زیردسته: سکه‌ها > خطای ضرب', '' ),
		'regular_price'             => array( 'قیمت (تومان)', 'فقط عدد. خالی یعنی استعلام قیمت.', '۱۲۵۰۰۰۰۰' ),
		'stock_quantity'            => array( 'موجودی', 'تعداد. برای قطعه‌ی تکی ۱.', '۱' ),
		'meta:_cn_stock_confirmed'  => array( 'موجودی واقعی است', 'بله یا نه. خالی یعنی بله. «نه» یعنی عدد موجودی موقت است و کالا آنلاین فروخته نمی‌شود.', 'بله' ),
		'meta:_cn_status'           => array( 'وضعیت فروش', 'قابل خرید، استعلام، یا فروخته‌شده. خالی یعنی اگر قیمت و موجودی دارد، قابل خرید.', 'قابل خرید' ),
		'meta:_cn_unique'           => array( 'تک‌نسخه', 'بله یا نه. فقط اگر نمونه‌ی دیگری شناخته‌شده نیست؛ به تعداد موجودی ربطی ندارد. خالی یعنی نه.', '' ),
		'published'                 => array( 'منتشر شود', 'بله یا نه. «نه» یعنی پیش‌نویس بماند. خالی یعنی بله.', 'نه' ),
		'short_description'         => array( 'توضیح کوتاه', 'یک یا دو جمله، زیر نام کالا.', 'یک جمله درباره‌ی همین قطعه.' ),
		'images'                    => array( 'عکس‌ها', 'نام فایل‌هایی که قبلاً در «رسانه» گذاشته‌اید، با ویرگول انگلیسی. اولی عکس اصلی است.', 'coin-101-front.jpg, coin-101-back.jpg' ),
		'meta:_cn_photo_labels'     => array( 'نام عکس‌ها', 'اختیاری، با | جدا کنید.', 'رو | پشت' ),
		'meta:_cn_photo_note'       => array( 'توضیح عکس‌ها', 'اختیاری.', '' ),
		'meta:_cn_type'             => array( 'نوع', 'اختیاری، مثل سکه‌ی نقره. خالی یعنی نام دسته.', '' ),
		'meta:_cn_expert'           => array( 'توضیح تخصصی', 'اختیاری. شرح فنی همین قطعه.', '' ),
		'meta:_cn_defects'          => array( 'وضعیت فیزیکی و ایرادها', 'اختیاری. ساییدگی، لکه، پارگی و هرچه خریدار باید بداند.', '' ),
		'meta:_cn_story_title'      => array( 'عنوان قصه', 'اختیاری. اگر باشد، کالا در صفحه‌ی قصه‌ها می‌آید.', '' ),
		'description'               => array( 'متن قصه', 'اختیاری.', '' ),
		'meta:_cn_sources'          => array( 'منبع‌های قصه', 'اختیاری. هر خط: عنوان | نشانی', '' ),
		'meta:_cns_seo_title'       => array( 'عنوان در گوگل', 'اختیاری. خالی یعنی از نام و مشخصات ساخته شود.', '' ),
		'meta:_cns_seo_text'        => array( 'توضیح در گوگل', 'اختیاری، تا حدود ۱۵۵ حرف.', '' ),
	);
}

/** توضیح و نمونه‌ی مشخصات: [کلید => [توضیح، نمونه]] */
function cns_csv_spec_help(): array {
	return array(
		'country'      => array( 'کشور ضرب یا چاپ.', 'ایران' ),
		'era'          => array( 'مثل قاجار، پهلوی اول. همیشه یک شکل بنویسید تا در فیلتر یکی بمانند.', 'پهلوی اول' ),
		'ruler'        => array( 'اختیاری.', 'رضاشاه' ),
		'year'         => array( 'با مبنای تاریخ.', '۱۳۱۰ شمسی' ),
		'calendar'     => array( 'اگر کنار سال نوشته نشده.', 'هجری قمری' ),
		'serialtype'   => array( 'مثل رند، تکراری، پشت‌سرهم.', '' ),
		'print'        => array( 'روش چاپ.', '' ),
		'feature'      => array( 'آنچه این قطعه را از نمونه‌های معمول جدا می‌کند.', '' ),
		'striking'     => array( 'فقط اگر بررسی و تأیید شده.', '' ),
		'serial'       => array( 'رقم فارسی یا انگلیسی. اگر با رقم انگلیسی می‌نویسید و صفر اول دارد، ستون «تعداد رقم سریال» را هم پر کنید.', '۰۰۰۰۰۴' ),
		'denomination' => array( 'ارزش نوشته‌شده روی خود قطعه.', '۵۰۰۰ دینار' ),
		'material'     => array( 'اگر چند جنس دارد با ، جدا کنید.', 'نقره' ),
		'fineness'     => array( 'فقط اگر سنجیده شده.', '۹۰۰ از ۱۰۰۰' ),
		'weight'       => array( 'با واحد؛ فقط اگر وزن شده.', '۲۳ گرم' ),
		'diameter'     => array( 'با واحد.', '۳۶ میلی‌متر' ),
		'mint'         => array( 'نام ضرابخانه.', 'تهران' ),
		'catalog'      => array( 'شماره در کاتالوگ.', 'KM 1106' ),
		'signature'    => array( 'نام امضاکنندگان.', '' ),
		'watermark'    => array( 'نقش فیلیگران.', '' ),
		'grade'        => array( 'درجه‌ی کیفیت.', 'بسیار خوب' ),
		'condition'    => array( 'آنچه در ظاهر دیده می‌شود.', 'سالم، با کمی ساییدگی' ),
		'age'          => array( 'حدود عمر قطعه.', 'حدود ۱۲۰ سال' ),
		'origin'       => array( 'شهر یا کشور.', 'اصفهان' ),
		'dimensions'   => array( 'با واحد.', '۲۰ × ۳۰ سانتی‌متر' ),
		'restoration'  => array( 'مرمت شده یا نه، و کجا.', 'بدون مرمت' ),
		'authenticity' => array( 'سند، گواهی یا نظر کارشناس.', '' ),
		'artist'       => array( 'نام سازنده.', '' ),
		'city'         => array( 'شهر محل ساخت.', 'شیراز' ),
		'technique'    => array( 'روش ساخت.', 'خاتم‌کاری' ),
		'creator'      => array( 'نام پدیدآورنده.', '' ),
		'style'        => array( 'سبک یا مکتب.', '' ),
	);
}

/** «سکه‌ها > خطای ضرب» */
function cns_category_path( WP_Term $term ): string {
	$names = array( $term->name );
	foreach ( get_ancestors( $term->term_id, 'product_cat', 'taxonomy' ) as $id ) {
		array_unshift( $names, get_term( $id, 'product_cat' )->name );
	}
	return implode( ' > ', $names );
}

/** محتوای فایل نمونه‌ی یک دسته: نام ستون‌ها، یک ردیف توضیح و یک ردیف نمونه که هر دو با # شروع می‌شوند و وارد نمی‌شوند. */
function cns_csv_sample( WP_Term $term ): string {
	$columns = cns_csv_columns();
	$rows    = array( array(), array(), array() );
	$add     = function ( $label, $help, $example ) use ( &$rows ) {
		$rows[0][] = $label;
		$rows[1][] = $help;
		$rows[2][] = $example;
	};
	foreach ( $columns as $key => [ $label, $help, $example ] ) {
		if ( 'name' === $key ) {
			$example = 'نمونه‌ی ' . $term->name;
		} elseif ( 'category_ids' === $key ) {
			$example = cns_category_path( $term );
		}
		$add( $label, $help, $example );
		if ( 'short_description' === $key ) {
			foreach ( cns_category_specs( $term->term_id ) as $spec_key => $spec ) {
				$text = cns_csv_spec_help()[ $spec_key ] ?? array( 'اختیاری.', '' );
				$add( $spec['label'], $text[0], $text[1] );
				if ( 'serial' === $spec_key ) {
					$add( CNS_CSV_DIGITS, 'اختیاری. مثلاً ۶؛ اگر اکسل صفرهای اول را برداشته باشد، با همین عدد برمی‌گردند.', '۶' );
				}
			}
		}
	}
	$rows[1][0] = '# توضیح: ' . $rows[1][0];
	$rows[2][0] = '# نمونه: ' . $rows[2][0];
	$out        = fopen( 'php://temp', 'w+' );
	foreach ( $rows as $row ) {
		fputcsv( $out, $row, ',', '"', '' );
	}
	rewind( $out );
	return "\xEF\xBB\xBF" . stream_get_contents( $out ); // نشان UTF-8 تا اکسل فارسی را درست باز کند.
}

/* ---- شناختن ستون‌های فارسی ---- */

/** نام یک‌دست‌شده‌ی ستون → [ستون ووکامرس، نام درست] */
function cns_csv_headers(): array {
	static $out = null;
	if ( null === $out ) {
		$out = array();
		foreach ( cns_csv_columns() as $key => [ $label ] ) {
			$out[ cns_search_text( $label ) ] = array( $key, $label );
		}
		foreach ( cns_spec_names() as $key => $names ) {
			foreach ( $names as $name ) {
				$out[ cns_search_text( $name ) ] ??= array( 'meta:' . cns_spec_meta( $key ), $name );
			}
		}
		foreach ( cns_all_category_specs() as $specs ) {
			foreach ( $specs as $key => $spec ) {
				$out[ cns_search_text( $spec['label'] ) ] ??= array( 'meta:' . cns_spec_meta( $key ), $spec['label'] );
			}
		}
	}
	return $out;
}

add_filter( 'woocommerce_csv_product_import_mapping_default_columns', function ( $columns ) {
	foreach ( cns_csv_headers() as [ $key, $label ] ) {
		$columns[ $label ] = $key;
	}
	return $columns;
} );
add_filter( 'woocommerce_csv_product_import_mapping_options', function ( $options ) {
	$mine = array();
	foreach ( cns_csv_headers() as [ $key, $label ] ) {
		if ( str_starts_with( $key, 'meta:' ) ) {
			$mine[ $key ] = $mine[ $key ] ?? $label;
		}
	}
	return $options + array( 'cns' => array( 'name' => 'مشخصات کالا (کلاسیک ناو)', 'options' => $mine ) );
} );

/* ---- بررسی و یک‌دست کردن فایل ---- */

add_filter( 'wp_handle_upload_prefilter', function ( $file ) {
	// phpcs:disable WordPress.Security.NonceVerification -- ووکامرس nonce را پیش از این بررسی کرده است.
	if ( ! is_admin() || 'product_importer' !== ( $_GET['page'] ?? '' ) || ! current_user_can( 'import' ) || ! empty( $file['error'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
		return $file;
	}
	$delimiter = isset( $_REQUEST['delimiter'] ) && is_string( $_REQUEST['delimiter'] ) && '' !== $_REQUEST['delimiter'] ? substr( sanitize_text_field( wp_unslash( $_REQUEST['delimiter'] ) ), 0, 1 ) : ',';
	$result    = cns_csv_clean( (string) file_get_contents( $file['tmp_name'] ), $delimiter ? $delimiter : ',', ! empty( $_REQUEST['update_existing'] ) );
	// phpcs:enable
	if ( $result['errors'] ) {
		$more          = count( $result['errors'] ) - 12;
		$file['error'] = 'هیچ کالایی وارد نشد. این‌ها را در فایل درست کنید و دوباره بفرستید: ' . implode( ' • ', array_slice( $result['errors'], 0, 12 ) ) . ( $more > 0 ? ' • و ' . $more . ' مورد دیگر.' : '' );
	} else {
		empty( $result['notes'] ) || set_transient( 'cns_csv_notes_' . get_current_user_id(), $result['notes'], HOUR_IN_SECONDS );
		file_put_contents( $file['tmp_name'], $result['csv'] );
		$file['size'] = strlen( $result['csv'] );
	}
	return $file;
}, 5 );

// پس از بارگذاری، پیش از وارد کردن: سریال‌های انگلیسی بی‌صفر یک بار نشان داده می‌شوند.
add_action( 'admin_notices', function () {
	$notes = 'product_importer' === ( $_GET['page'] ?? '' ) && 'mapping' === ( $_GET['step'] ?? '' ) ? get_transient( 'cns_csv_notes_' . get_current_user_id() ) : false; // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! $notes ) {
		return;
	}
	delete_transient( 'cns_csv_notes_' . get_current_user_id() );
	$more = count( $notes ) - 40;
	printf(
		'<div class="notice notice-warning" dir="rtl"><p><strong>%s</strong></p><p>%s</p></div>',
		esc_html( 'این سریال‌ها با رقم انگلیسی و بدون صفر اول نوشته شده‌اند و همین‌طور وارد می‌شوند. اگر یکی از آن‌ها در اصل صفر اول دارد، فایل را با ستون «' . CNS_CSV_DIGITS . '» دوباره بفرستید.' ),
		esc_html( implode( ' • ', array_slice( $notes, 0, 40 ) ) . ( $more > 0 ? ' • و ' . $more . ' مورد دیگر' : '' ) )
	);
} );

/** @return array{csv:string,errors:string[],rows:int,notes?:string[]} notes چیزهایی است که وارد می‌شود ولی باید یک بار دیده شود. */
function cns_csv_clean( string $text, string $out_delimiter = ',', bool $update = false ): array {
	// کدگذاری: UTF-8، «Unicode Text» اکسل (UTF-16) یا عربی ویندوز.
	if ( str_starts_with( $text, "\xFF\xFE" ) || str_starts_with( $text, "\xFE\xFF" ) ) {
		$text = mb_convert_encoding( $text, 'UTF-8', 'UTF-16' );
	} elseif ( ! mb_check_encoding( $text, 'UTF-8' ) ) {
		$text = (string) iconv( 'CP1256', 'UTF-8//IGNORE', $text );
	}
	$text  = preg_replace( '/^(\xEF\xBB\xBF)+/', '', $text );
	$first = strtok( $text, "\r\n" );
	$from  = ',';
	foreach ( array( ';', "\t" ) as $mark ) {
		if ( substr_count( (string) $first, $mark ) > substr_count( (string) $first, $from ) ) {
			$from = $mark;
		}
	}
	$in = fopen( 'php://temp', 'w+' );
	fwrite( $in, $text );
	rewind( $in );
	$header = fgetcsv( $in, 0, $from, '"', '' );
	if ( ! is_array( $header ) || array( null ) === $header ) {
		return array( 'csv' => '', 'errors' => array( 'فایل خالی است.' ), 'rows' => 0 );
	}
	if ( str_contains( implode( '', $header ), '?' ) ) {
		return array( 'csv' => '', 'errors' => array( 'حروف فارسی فایل خراب شده‌اند. در اکسل «ذخیره با نام» را بزنید و قالب «CSV UTF-8» را انتخاب کنید.' ), 'rows' => 0 );
	}
	$known = cns_csv_headers();
	$keys   = array(); // جای ستون → ستون ووکامرس
	$digits = null; // جای ستون «تعداد رقم سریال»
	foreach ( $header as $i => $name ) {
		if ( cns_search_text( CNS_CSV_DIGITS ) === cns_search_text( $name ) ) {
			$digits       = $i;
			$keys[ $i ]   = '';
			$header[ $i ] = CNS_CSV_DIGITS;
			continue;
		}
		if ( cns_search_text( 'تعداد را شمرده‌ام' ) === cns_search_text( $name ) ) {
			$name = 'موجودی واقعی است'; // نام همین ستون در فایل‌های نمونه‌ی پیش از این نسخه.
		}
		$found       = $known[ cns_search_text( $name ) ] ?? null;
		$header[ $i ] = $found ? $found[1] : trim( (string) $name );
		$keys[ $i ]   = $found ? $found[0] : ( preg_match( '/^meta:\s*(\S+)$/i', $header[ $i ], $m ) ? 'meta:' . $m[1] : '' );
	}

	$errors = array();
	$notes  = array();
	$codes  = array();
	$rows   = array();
	$line   = 1;
	while ( false !== ( $row = fgetcsv( $in, 0, $from, '"', '' ) ) ) {
		$line++;
		if ( '' === trim( implode( '', array_map( 'strval', $row ) ) ) || str_starts_with( ltrim( (string) $row[0] ), '#' ) ) {
			continue;
		}
		$row = array_slice( array_pad( $row, count( $header ), '' ), 0, count( $header ) );
		foreach ( $row as $i => $value ) {
			if ( $i === $digits ) {
				continue;
			}
			if ( 'meta:_cn_serial' === $keys[ $i ] ) {
				[ $value, $note, $problem ] = cns_csv_serial( (string) $value, null === $digits ? '' : (string) $row[ $digits ] );
				if ( $note ) {
					$notes[] = 'ردیف ' . $line . ': ' . $note;
				}
				if ( $problem ) {
					$errors[] = 'ردیف ' . $line . '، «' . $header[ $i ] . '»: ' . $problem;
					continue;
				}
			}
			[ $row[ $i ], $problem ] = cns_csv_value( $keys[ $i ], (string) $value );
			if ( $problem ) {
				$errors[] = 'ردیف ' . $line . '، «' . $header[ $i ] . '»: ' . $problem;
			}
		}
		$at   = array_flip( array_filter( $keys ) );
		$code = isset( $at['sku'] ) ? strtolower( $row[ $at['sku'] ] ) : '';
		if ( '' !== $code && isset( $codes[ $code ] ) ) {
			$errors[] = 'ردیف ' . $line . ': کد کالا همان ردیف ' . $codes[ $code ] . ' است.';
		}
		if ( ! $update && isset( $at['name'] ) && '' === $row[ $at['name'] ] ) {
			$errors[] = 'ردیف ' . $line . ': نام کالا خالی است.';
		}
		if ( '' !== $code ) {
			$codes[ $code ] = $line;
		}
		$rows[] = $row;
	}
	if ( ! $rows && ! $errors ) {
		$errors[] = 'هیچ کالایی در فایل نیست. کالاها را زیر ردیف‌های توضیح و نمونه بنویسید؛ ردیفی که با # شروع شود خوانده نمی‌شود.';
	}
	$out = fopen( 'php://temp', 'w+' );
	foreach ( array_merge( array( $header ), $rows ) as $row ) {
		fputcsv( $out, $row, $out_delimiter, '"', '' );
	}
	rewind( $out );
	return array( 'csv' => (string) stream_get_contents( $out ), 'errors' => $errors, 'rows' => count( $rows ), 'notes' => $notes );
}

/** [مقدار درست، ایراد] برای یک خانه‌ی فایل. */
function cns_csv_value( string $key, string $value ): array {
	$value = trim( $value );
	if ( preg_match( '/^="(.*)"$/s', $value, $m ) ) {
		$value = $m[1]; // ="000004"
	}
	$value = ltrim( $value, "'" );
	if ( '' === $value || '' === $key ) {
		return array( 'published' === $key ? '1' : $value, '' ); // خالی برای ووکامرس یعنی پیش‌نویس.
	}
	$plain = cns_en_digits( $value );
	$word  = cns_search_text( $value );
	switch ( $key ) {
		case 'regular_price':
		case 'stock_quantity':
			$number = preg_replace( '/[,٬\s]|تومان/u', '', $plain );
			return preg_match( '/^\d+$/', $number ) ? array( $number, '' ) : array( '', '«' . $value . '» عدد نیست.' );
		case 'published':
		case 'meta:_cn_stock_confirmed':
		case 'meta:_cn_unique':
			$yes = in_array( $word, array( 'بله', 'بلی', 'yes', '1', 'true' ), true );
			if ( ! $yes && ! in_array( $word, array( 'نه', 'خیر', 'no', '0', '-1', 'false' ), true ) ) {
				return array( '', 'فقط «بله» یا «نه» بنویسید.' );
			}
			return array( 'published' === $key ? ( $yes ? '1' : '-1' ) : ( $yes ? 'yes' : 'no' ), '' );
		case 'meta:_cn_status':
			$words = array( 'قابلخرید' => CNS_BUYABLE, 'موجود' => CNS_BUYABLE, 'استعلام' => CNS_INQUIRY, 'استعلامی' => CNS_INQUIRY, 'بدونقیمت' => CNS_NOPRICE, 'فروختهشده' => CNS_SOLD, 'فروشرفته' => CNS_SOLD, 'آرشیو' => CNS_SOLD );
			foreach ( cns_statuses() as $status => $label ) {
				$words += array( cns_search_text( $label ) => $status, $status => $status );
			}
			return isset( $words[ $word ] ) ? array( $words[ $word ], '' ) : array( '', '«' . $value . '» شناخته نشد. قابل خرید، استعلام یا فروخته‌شده بنویسید.' );
		case 'category_ids':
			return cns_csv_categories( $value );
		case 'images':
			return cns_csv_images( $value );
		case 'sku':
		case 'name':
		case 'short_description':
		case 'description':
			$value = strtr( $value, 'sku' === $key ? array() : array( 'ي' => 'ی', 'ك' => 'ک' ) );
			return array( $value, 'sku' === $key && preg_match( '/^\d+([.,]\d+)?E\+?\d+$/i', $value ) ? 'اکسل این کد را به عدد علمی تبدیل کرده است.' : '' );
	}
	if ( preg_match( '/^\d+([.,]\d+)?E\+?\d+$/i', $value ) ) {
		return array( '', 'اکسل این مقدار را به عدد علمی (' . $value . ') تبدیل کرده است. ستون را «متن» کنید و دوباره بنویسید.' );
	}
	if ( preg_match( '/^(\d{1,2}-[a-z]{3}(-\d{2,4})?|[a-z]{3}-\d{2,4})$/i', $value ) ) {
		return array( '', 'اکسل این مقدار را به تاریخ (' . $value . ') تبدیل کرده است. ستون را «متن» کنید و دوباره بنویسید.' );
	}
	return array( strtr( $value, array( 'ي' => 'ی', 'ك' => 'ک' ) ), '' );
}

/**
 * سریال با رقم فارسی یا انگلیسی. در سایت همیشه با رقم فارسی نشان داده می‌شود و در جست‌وجو هر دو یکی‌اند.
 *
 * اکسل صفرهای اول عدد انگلیسی را بی‌خبر برمی‌دارد (000004 می‌شود 4) و از خود فایل نمی‌شود فهمید. پس:
 * - با «تعداد رقم سریال»، صفرها تا همان تعداد برمی‌گردند.
 * - بدون آن، سریال شش‌رقمی و بلندتر پذیرفته و برای یک بار دیدن فهرست می‌شود؛ کوتاه‌تر از آن پذیرفته نمی‌شود.
 *
 * @return array{0:string,1:string,2:string} مقدار، یادداشت، ایراد
 */
function cns_csv_serial( string $value, string $digits = '' ): array {
	$value  = trim( $value );
	$text   = str_starts_with( $value, "'" ) || str_starts_with( $value, '="' ); // خود مدیر آن را متن کرده است.
	$value  = ltrim( preg_replace( '/^="(.*)"$/s', '$1', $value ), "'" );
	$digits = trim( cns_en_digits( $digits ) );
	if ( '' === $value || ! preg_match( '/^\d+$/', $value ) ) {
		// رقم فارسی، حرف یا «سری/شماره»: اکسل دست نمی‌زند. فقط رقم‌ها یک‌دست می‌شوند.
		return array( preg_match( '/[a-z]/i', $value ) ? $value : cns_fa_digits( $value ), '', '' );
	}
	if ( '' !== $digits ) {
		if ( ! preg_match( '/^\d{1,2}$/', $digits ) || (int) $digits < strlen( $value ) ) {
			return array( '', '', 'سریال «' . $value . '» با «' . CNS_CSV_DIGITS . '» (' . $digits . ') جور نیست.' );
		}
		return array( cns_fa_digits( str_pad( $value, (int) $digits, '0', STR_PAD_LEFT ) ), '', '' );
	}
	if ( $text || '0' === $value[0] ) {
		return array( cns_fa_digits( $value ), '', '' );
	}
	if ( strlen( $value ) < 6 ) {
		return array( '', '', 'سریال «' . $value . '» کوتاه است و معلوم نیست اکسل صفر اولش را برداشته یا نه. ستون «' . CNS_CSV_DIGITS . '» را پر کنید (مثلاً ۶)، یا سریال را کامل با رقم فارسی بنویسید، مثل ۰۰۰۰۰۴.' );
	}
	return array( cns_fa_digits( $value ), 'سریال ' . cns_fa_digits( $value ), '' );
}

/** نام دسته‌ها را با دسته‌های موجود تطبیق می‌دهد تا غلط املایی، دسته‌ی تازه نسازد. */
function cns_csv_categories( string $value ): array {
	static $paths = null;
	if ( null === $paths ) {
		$paths = array();
		foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ) as $term ) {
			$path                             = cns_category_path( $term );
			$paths[ cns_search_text( $path ) ] = $path;
			$paths                            += array( cns_search_text( $term->name ) => $path );
		}
	}
	$out = array();
	foreach ( array_filter( array_map( 'trim', explode( ',', str_replace( array( '›', '»' ), '>', $value ) ) ) ) as $name ) {
		$key = cns_search_text( $name );
		if ( ! isset( $paths[ $key ] ) ) {
			return array( '', 'دسته‌ی «' . $name . '» پیدا نشد. اول آن را در «محصولات › دسته‌ها» بسازید یا املایش را درست کنید.' );
		}
		$out[] = $paths[ $key ];
	}
	return array( implode( ', ', $out ), '' );
}

/** نام فایل عکس → نشانی همان عکس در رسانه. */
function cns_csv_images( string $value ): array {
	global $wpdb;
	$out = array();
	foreach ( array_filter( array_map( 'trim', preg_split( '/[,،|]/u', $value ) ) ) as $name ) {
		if ( preg_match( '#^https?://#i', $name ) ) {
			$out[] = $name;
			continue;
		}
		$base = sanitize_file_name( wp_basename( $name ) );
		$stem = preg_replace( '/\.[a-z]+$/i', '', $base );
		// عکس خیلی بزرگ را وردپرس با پسوند ‎-scaled نگه می‌دارد.
		$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key = '_wp_attached_file' AND (meta_value = %s OR meta_value LIKE %s OR meta_value LIKE %s) ORDER BY post_id DESC LIMIT 1", $base, '%/' . $wpdb->esc_like( $base ), '%/' . $wpdb->esc_like( $stem ) . '-scaled.%' ) );
		if ( ! $id ) {
			return array( '', 'عکس «' . $name . '» در رسانه پیدا نشد. اول عکس‌ها را در «رسانه › افزودن» بارگذاری کنید.' );
		}
		$out[] = wp_get_attachment_url( $id );
	}
	return array( implode( ', ', $out ), '' );
}

/* ---- صفحه‌ی راهنما و دریافت فایل نمونه ---- */

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=product', 'ورود گروهی کالا', 'ورود گروهی', 'import', 'cns-csv', 'cns_csv_page' );
}, 50 );

function cns_csv_page(): void {
	$importer = admin_url( 'edit.php?post_type=product&page=product_importer' );
	echo '<div class="wrap"><h1>ورود گروهی کالا</h1><div dir="rtl" style="max-width:760px"><ol style="max-width:760px;font-size:14px;line-height:2"><li>اگر عکس دارید، همه را یک‌جا در <a href="' . esc_url( admin_url( 'media-new.php' ) ) . '">رسانه › افزودن</a> بارگذاری کنید و نام فایل‌ها را نگه دارید.</li><li>فایل نمونه‌ی همان دسته را بگیرید. ردیف توضیح و ردیف نمونه با # شروع می‌شوند و وارد نمی‌شوند؛ کالاهای خودتان را زیرشان بنویسید.</li><li>سریال با رقم فارسی یا انگلیسی پذیرفته می‌شود. فقط اکسل صفرهای اول رقم انگلیسی را برمی‌دارد؛ یا فارسی بنویسید (۰۰۰۰۰۴)، یا در ستون «تعداد رقم سریال» بنویسید سریال چند رقم است (مثلاً ۶) تا صفرها برگردند. سریال مبهم وارد نمی‌شود و شماره‌ی ردیفش را می‌بینید.</li><li>فایل را با قالب «CSV UTF-8» ذخیره کنید و در <a href="' . esc_url( $importer ) . '">درون‌ریزی محصولات</a> بفرستید. ستون‌ها خودکار شناخته می‌شوند.</li><li>برای عوض کردن کالاهای موجود (مثلاً فقط قیمت)، فایلی با ستون «کد کالا» و همان ستون‌هایی که باید عوض شوند بسازید و گزینه‌ی به‌روزرسانی محصولات موجود را بزنید. ستون‌هایی که در فایل نیستند دست نمی‌خورند، ولی خانه‌ی خالیِ ستونی که هست، مقدار قبلی را پاک می‌کند.</li></ol><table class="widefat striped" style="max-width:760px"><thead><tr><th>دسته</th><th>مشخصات</th><th></th></tr></thead><tbody>';
	foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) ) as $term ) {
		printf(
			'<tr><td>%s</td><td>%s</td><td><a class="button" href="%s">فایل نمونه</a></td></tr>',
			esc_html( cns_category_path( $term ) ),
			esc_html( implode( '، ', array_column( cns_category_specs( $term->term_id ), 'label' ) ) ),
			esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cns_csv_sample&term=' . $term->term_id ), 'cns_csv_sample' ) )
		);
	}
	echo '</tbody></table></div></div>';
}

add_action( 'admin_post_cns_csv_sample', function () {
	check_admin_referer( 'cns_csv_sample' );
	$term = current_user_can( 'import' ) ? get_term( absint( $_GET['term'] ?? 0 ), 'product_cat' ) : null;
	if ( ! $term instanceof WP_Term ) {
		wp_die( 'دسترسی ندارید یا دسته پیدا نشد.', '', array( 'response' => 403 ) );
	}
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( "Content-Disposition: attachment; filename=\"sample.csv\"; filename*=UTF-8''" . rawurlencode( 'نمونه-' . str_replace( ' ', '-', $term->name ) . '.csv' ) );
	echo cns_csv_sample( $term ); // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
} );
