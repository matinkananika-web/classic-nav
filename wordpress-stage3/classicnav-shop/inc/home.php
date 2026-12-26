<?php
/**
 * مدیریت صفحه‌ی اصلی: کدام بخش‌ها، به چه ترتیبی، با کدام کالا، تصویر، دسته، قصه و نوشته. بدون کدنویسی، از
 * «نمایش › صفحه‌ی اصلی».
 *
 * - این فایل فقط انتخاب‌های مدیر را نگه می‌دارد. ظاهر بخش‌ها در قالب است و قیمت و موجودی همیشه از خود کالا می‌آید.
 * - تا مدیر «انتشار» را نزند، صفحه‌ی اصلی همان است که بود. پیش‌نمایش را فقط مدیر می‌بیند.
 * - داستان سه‌بعدی قبلی در برگه‌ی «موزه کلاسیک ناو» است؛ چند بخش را می‌شود به آنجا برد.
 */

defined( 'ABSPATH' ) || exit;

const CNS_HOME       = 'cns_home';       // منتشرشده: use، nav و sections
const CNS_HOME_DRAFT = 'cns_home_draft'; // پیش‌نویس: nav و sections

/**
 * بخش‌ها و خانه‌های هر کدام: [نام، توضیح، خانه‌ها]. هر خانه: [نوع، نام، پیش‌فرض یا گزینه‌ها].
 * خانه‌ی نوشته‌ای که خالی بماند، همان پیش‌فرض را نشان می‌دهد.
 */
function cns_home_types(): array {
	$place = array( 'choice', 'جای این بخش', array( 'home' => 'صفحه‌ی اصلی', 'museum' => 'موزه کلاسیک ناو' ) );
	return array(
		'hero'        => array( 'سکه‌ی تعاملی', 'همیشه اول صفحه است. یک سکه یا مدال گرد با عکس «رو» و «پشت» و زمینه‌ی شفاف انتخاب کنید؛ نام، سال و قیمت از خود کالا می‌آید.', array(
			'product' => array( 'product', 'کالا', 1 ),
			'face'    => array( 'choice', 'اول کدام رو دیده شود', array( 'front' => 'رو (عکس اول)', 'back' => 'پشت (عکس دوم)' ) ),
			'first'   => array( 'text', 'تیتر، نیمه‌ی اول', 'هر سکه،' ),
			'second'  => array( 'text', 'تیتر، نیمه‌ی دوم', 'یک قصه' ),
			'button'  => array( 'text', 'نوشته‌ی دکمه', 'مشاهده ویترین' ),
		) ),
		'new'         => array( 'تازه‌های کلاسیک ناو', 'تازه‌ترین کالاهای عکس‌دار، خودکار. کالایی که در «سکه‌ی تعاملی» یا «زیر ذره‌بین» آمده، اینجا تکرار نمی‌شود.', array(
			'title' => array( 'text', 'عنوان', 'تازه‌های کلاسیک ناو' ),
			'view'  => array( 'choice', 'شکل نمایش', array( 'grid' => 'شبکه: دو ستون در گوشی، چهار ستون در کامپیوتر', 'row' => 'یک ردیف کشیدنی روی مخمل، مثل صفحه‌ی قبلی' ) ),
			'count' => array( 'count', 'تعداد (حداکثر ۸)', 8 ),
			'any'   => array( 'check', 'کالای بدون قیمت هم بیاید' ),
			'more'  => array( 'text', 'نوشته‌ی پیوند', 'مشاهده تمام محصولات' ),
		) ),
		'collections' => array( 'دسته‌های تصویری', 'دسته‌های اصلی فروشگاه. دسته‌ای که کالای موجود ندارد، خودش در سایت دیده نمی‌شود.', array(
			'title' => array( 'text', 'عنوان', 'مجموعه‌ها' ),
			'view'  => array( 'choice', 'شکل نمایش', array( 'large' => 'بزرگ، روی مخمل', 'small' => 'کوچک، در یک ردیف' ) ),
			'items' => array( 'cats', 'دسته‌ها' ),
		) ),
		'loupe'       => array( 'زیر ذره‌بین', 'یک قطعه‌ی خاص با عکس بزرگ و جزئیاتش. ذره‌بین روی هر نقطه‌ای که شما نشان بدهید می‌رود. بیرون از بازه‌ی زمانی دیده نمی‌شود.', array(
			'product' => array( 'product', 'کالا', 1 ),
			'title'   => array( 'text', 'نام بخش', 'زیر ذره‌بین' ),
			'heading' => array( 'text', 'تیتر (خالی: عنوان قصه‌ی همان کالا)', '' ),
			'text'    => array( 'area', 'نوشته‌ی کوتاه (خالی: آغاز قصه‌ی همان کالا)', '' ),
			'image'   => array( 'image', 'تصویر (خالی: عکس همان کالا)' ),
			'spots'   => array( 'spots', 'جزئیات', 4 ),
			'from'    => array( 'time', 'نمایش از' ),
			'to'      => array( 'time', 'نمایش تا' ),
		) ),
		'shelf'       => array( 'ویترین منتخب', 'فهرست‌های کنار هم. «تک‌نسخه‌ها» کالاهایی‌اند که خودتان در صفحه‌ی کالا تیک «تک‌نسخه» زده‌اید. تا هیچ کالایی این تیک را ندارد، جایش کالاهایی می‌آید که تعداد تأییدشده‌شان دقیقاً یک عدد است، با نام خودش. فهرست خالی دیده نمی‌شود.', array(
			'title'    => array( 'text', 'عنوان', 'ویترین منتخب' ),
			'products' => array( 'product', 'منتخب ما (به همین ترتیب)', 8 ),
			'picks'    => array( 'text', 'نام فهرست اول', 'منتخب ما' ),
			'single'   => array( 'text', 'نام فهرست دوم، وقتی کالای تک‌نسخه دارید', 'تک‌نسخه‌ها' ),
			'last'     => array( 'text', 'نام فهرست دوم، وقتی هنوز تک‌نسخه‌ای انتخاب نشده', 'تنها یک عدد موجود' ),
			'third'    => array( 'check', 'فهرست سوم (تازه‌ها) هم دیده شود' ),
			'fresh'    => array( 'text', 'نام فهرست سوم', 'تازه‌ها' ),
		) ),
		'museum'      => array( 'ورودی موزه', 'راه رسیدن به داستان سه‌بعدی. اگر برگه‌ی موزه منتشر نشده باشد، دیده نمی‌شود.', array(
			'title'  => array( 'text', 'عنوان', 'موزه کلاسیک ناو' ),
			'text'   => array( 'area', 'نوشته', 'پنج سکه و پنج فصل، از جیب مردم تا ویترین امروز.' ),
			'button' => array( 'text', 'نوشته‌ی دکمه', 'ورود به موزه' ),
		) ),
		'recent'      => array( 'اخیراً دیده‌اید', 'کالاهایی که همین بازدیدکننده دیده است. فقط در مرورگر خودش می‌ماند و به سایت فرستاده نمی‌شود، مگر برای گرفتن قیمت روز همان کالاها. بازدیدکننده‌ی تازه این بخش را نمی‌بیند.', array(
			'title' => array( 'text', 'عنوان', 'اخیراً دیده‌اید' ),
		) ),
		'eras'        => array( 'سفر در زمان', 'دوره‌های تاریخی. هر دوره به صفحه‌ی اختصاصی خودش می‌رود؛ اگر صفحه نداشته باشد، به همان دوره در ویترین.', array(
			'place' => $place,
			'title' => array( 'text', 'عنوان', 'سفر در زمان' ),
			'view'  => array( 'choice', 'شکل نمایش', array( 'open' => 'هر دوره همان‌جا باز شود و چهار کالایش را نشان دهد', 'links' => 'فقط پیوند، مثل صفحه‌ی قبلی' ) ),
			'items' => array( 'eras', 'دوره‌ها' ),
		) ),
		'stories'     => array( 'قصه‌های کلاسیک ناو', 'سه قصه؛ هر کدام به کالای خودش پیوند دارد. خالی بماند، سه قصه‌ی تازه می‌آید.', array(
			'place'    => $place,
			'title'    => array( 'text', 'عنوان', 'قصه‌های کلاسیک ناو' ),
			'products' => array( 'story', 'قصه‌ها', 3 ),
			'more'     => array( 'text', 'نوشته‌ی پیوند', 'همه‌ی قصه‌ها' ),
		) ),
		'join'        => array( 'ساخت حساب', 'دعوت به ساخت حساب؛ فقط کسی که وارد نشده آن را می‌بیند.', array(
			'title' => array( 'text', 'عنوان', 'حساب خودتان را بسازید' ),
			'text'  => array( 'area', 'نوشته', 'با شماره‌ی موبایل یا ایمیل، در کمتر از یک دقیقه. رمز لازم نیست؛ هر بار یک کد برایتان می‌فرستیم.' ),
		) ),
		'word'        => array( 'قول ما به شما', 'چهار قول فروشگاه. فقط چیزی را بنویسید که واقعاً انجام می‌دهید.', array(
			'title' => array( 'text', 'عنوان', 'قول ما به شما' ),
			'items' => array( 'pairs', 'قول‌ها', array(
				array( 'قیمت، جلوی چشم', 'قیمت بیشتر قطعه‌ها کنار عکسشان نوشته شده. بقیه را در دایرکت بپرسید.' ),
				array( 'اصل بودن، با ضمانت', 'اگر قطعه‌ای که خریده‌اید اصل نباشد، کل پولتان برمی‌گردد.' ),
				array( 'ارسال، رایگان', 'با پست پیشتاز به هر شهری از ایران.' ),
				array( 'فقط فروشنده‌ایم', 'از مردم سکه و اسکناس نمی‌خریم.' ),
			) ),
		) ),
		'trust'       => array( 'پیش از خرید', 'پیوند به راهنماها و شرایط. برگه‌ای که منتشر نشده باشد، دیده نمی‌شود.', array(
			'title' => array( 'text', 'عنوان', 'پیش از خرید' ),
			'items' => array( 'links', 'پیوندها' ),
		) ),
		'nightly'     => array( 'قصه‌ی هر شب', 'دعوت به اینستاگرام.', array(
			'place'  => $place,
			'title'  => array( 'text', 'عنوان', 'هر شب ساعت ۲۰:۳۰، یک قصه‌ی تازه' ),
			'button' => array( 'text', 'نوشته‌ی دکمه', 'دیدن قصه‌ها در اینستاگرام' ),
		) ),
	);
}

/** پیوندهای «پیش از خرید»: [نام، نامک برگه‌ای که خودکار پیدا می‌شود]. */
function cns_home_links(): array {
	return array(
		'guide'   => array( 'راهنمای اصالت', 'guide' ),
		'buy'     => array( 'راهنمای خرید', 'buying' ),
		'ship'    => array( 'شرایط ارسال', 'shipping' ),
		'return'  => array( 'شرایط مرجوعی', 'returns' ),
		'consult' => array( 'مشاوره پیش از خرید', 'contact' ),
	);
}

/** دوره‌های امروز صفحه‌ی اصلی. تصویر هر کدام تا عوض نشود، همان عکس قالب است. */
function cns_home_eras(): array {
	return array(
		array( 'era' => 'قاجار', 'label' => 'قاجار', 'dates' => 'تا ۱۳۰۴', 'image' => 0, 'on' => true ),
		array( 'era' => 'پهلوی اول', 'label' => 'پهلوی اول', 'dates' => '۱۳۰۴ تا ۱۳۲۰', 'image' => 0, 'on' => true ),
		array( 'era' => 'پهلوی دوم', 'label' => 'پهلوی دوم', 'dates' => '۱۳۲۰ تا ۱۳۵۷', 'image' => 0, 'on' => true ),
		array( 'era' => 'جمهوری اسلامی', 'label' => 'جمهوری اسلامی', 'dates' => '۱۳۵۷ تا امروز', 'image' => 0, 'on' => true ),
	);
}

/* ---- دو چیدمان آماده ---- */

/**
 * a: ترتیب تازه با کمترین تغییر؛ بخش‌های صفحه‌ی قبلی هم می‌مانند. b: طرح تأییدشده، کامل‌تر و با نوار پایین موبایل.
 * کالاها فقط پیشنهادند و اگر آن کالا در فروشگاه نباشد، جایش خالی می‌ماند.
 *
 * @return array{nav:bool,sections:array}
 */
function cns_home_preset( string $name ): array {
	$ids   = fn( ...$skus ) => function_exists( 'wc_get_product_id_by_sku' ) ? array_values( array_filter( array_map( 'wc_get_product_id_by_sku', $skus ) ) ) : array();
	$on    = fn( $type, $set = array() ) => array( 'type' => $type, 'on' => true ) + $set;
	$cats  = array();
	foreach ( array( 'coin' => 'coin-reza-pair', 'banknote' => 'note-abadan', 'medal' => 'medal-coronation' ) as $key => $sku ) {
		$term = cns_category_by_key( $key );
		if ( $term ) {
			$cats[ $term->term_id ] = array( 'on' => true, 'title' => '', 'image' => (int) get_post_thumbnail_id( $ids( $sku )[0] ?? 0 ) );
		}
	}
	$rich  = 'b' === $name;
	$loupe = array(
		'product' => $ids( 'gold-ahmad-date' ),
		'spots'   => array(
			array( 19, 47, 'رقم ۱۳', 'سمت چپ چهره، نیمه‌ی اول تاریخ.' ),
			array( 79, 47, 'رقم ۴۷', 'سمت راست، نیمه‌ی دوم. کنار هم ۱۳۴۷ قمری خوانده می‌شود، بیرون از سال‌های حکومت احمدشاه.' ),
			array( 45, 38, 'چهره', 'نیم‌تنه‌ی احمدشاه، پادشاهی که قاجار با او پایان یافت.' ),
		),
	);
	$list  = array(
		$on( 'hero', array( 'product' => $ids( 'coin-mozaffar-5000' ), 'face' => 'back' ) ), // روی شیر و خورشید
		$on( 'new', $rich ? array( 'view' => 'grid', 'count' => 4 ) : array( 'view' => 'row' ) ),
		$on( 'collections', array( 'view' => $rich ? 'large' : 'small', 'items' => $cats ) ),
		$on( 'loupe', $loupe ),
		$on( 'shelf', array( 'products' => $ids( 'coin-taj-mahal', 'note-ten-thousand', 'coin-ahmad', 'medal-cyrus' ), 'third' => ! $rich ) ),
		$on( 'museum' ),
		$on( 'recent' ),
		$on( 'eras', $rich ? array( 'place' => 'museum', 'view' => 'open' ) : array( 'place' => 'home', 'title' => 'از کدام روزگار؟', 'view' => 'links' ) ),
		$on( 'stories', array( 'place' => 'museum', 'products' => $ids( 'coin-thaler', 'note-young-shah', 'coin-reza' ) ) ),
		array( 'type' => 'join', 'on' => ! $rich ),
		$on( 'word' ),
		$on( 'trust' ),
		$on( 'nightly', array( 'place' => $rich ? 'museum' : 'home' ) ),
	);
	return cns_home_clean( array( 'nav' => $rich, 'sections' => $list ) );
}

/* ---- خواندن ---- */

/** آیا این بازدیدکننده می‌تواند پیش‌نمایش را ببیند؟ */
function cns_home_can_preview(): bool {
	return current_user_can( 'manage_options' ) || 'local' === wp_get_environment_type();
}

/** نام پیش‌نمایشی که در نشانی خواسته شده (now، a، b، draft) یا خالی. */
function cns_home_preview(): string {
	$name = isset( $_GET['cn_home'] ) && is_string( $_GET['cn_home'] ) ? sanitize_key( $_GET['cn_home'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	return in_array( $name, array( 'now', 'a', 'b', 'draft' ), true ) && cns_home_can_preview() ? $name : '';
}

/** چیدمان تازه‌ی صفحه‌ی اصلی، یا null یعنی همان صفحه‌ی قبلی. @return ?array{nav:bool,sections:array} */
function cns_home(): ?array {
	static $home = false;
	if ( false !== $home ) {
		return $home;
	}
	$name = cns_home_preview();
	if ( '' === $name ) {
		$saved = (array) get_option( CNS_HOME, array() );
		return $home = 'own' === ( $saved['use'] ?? '' ) && ! empty( $saved['sections'] ) ? cns_home_clean( $saved ) : null;
	}
	return $home = 'now' === $name ? null : ( 'draft' === $name ? cns_home_draft() : cns_home_preset( $name ) );
}

/** بخش‌های روشن یک صفحه (home یا museum) به ترتیب. */
function cns_home_sections( string $place = 'home' ): array {
	return array_values( array_filter( cns_home()['sections'] ?? array(), fn( $s ) => $s['on'] && $place === ( $s['place'] ?? 'home' ) ) );
}

function cns_home_draft(): array {
	$draft = get_option( CNS_HOME_DRAFT );
	$saved = (array) get_option( CNS_HOME, array() );
	return ! empty( $draft['sections'] ) ? cns_home_clean( $draft ) : ( ! empty( $saved['sections'] ) ? cns_home_clean( $saved ) : cns_home_preset( 'b' ) );
}

/* ---- پاک و کامل کردن آنچه ذخیره می‌شود ---- */

function cns_home_clean( array $home ): array {
	$types = cns_home_types();
	$out   = array();
	foreach ( is_array( $home['sections'] ?? null ) ? $home['sections'] : array() as $row ) {
		$type = is_array( $row ) ? sanitize_key( $row['type'] ?? '' ) : '';
		if ( ! isset( $types[ $type ] ) || isset( $out[ $type ] ) ) {
			continue;
		}
		$out[ $type ] = array( 'type' => $type, 'on' => ! empty( $row['on'] ) );
		foreach ( $types[ $type ][2] as $key => $field ) {
			$out[ $type ][ $key ] = cns_home_clean_field( $field, $row[ $key ] ?? null );
		}
	}
	// بخشی که بعداً به افزونه اضافه شود، خاموش در پایان فهرست می‌آید.
	foreach ( $types as $type => $def ) {
		if ( ! isset( $out[ $type ] ) ) {
			$out[ $type ] = array( 'type' => $type, 'on' => false );
			foreach ( $def[2] as $key => $field ) {
				$out[ $type ][ $key ] = cns_home_clean_field( $field, null );
			}
		}
	}
	$hero = array( 'hero' => array( 'on' => true ) + $out['hero'] ); // سکه همیشه اول و روشن است.
	return array( 'nav' => ! empty( $home['nav'] ), 'sections' => array_values( $hero + $out ) );
}

function cns_home_clean_field( array $field, $value ) {
	[ $kind, , $default ] = $field + array( 2 => '' );
	$text = fn( $v, $max = 120 ) => is_scalar( $v ) ? mb_substr( sanitize_text_field( (string) $v ), 0, $max ) : '';
	switch ( $kind ) {
		case 'text':
			return $text( $value );
		case 'area':
			return is_scalar( $value ) ? mb_substr( sanitize_textarea_field( (string) $value ), 0, 600 ) : '';
		case 'choice':
			return is_string( $value ) && isset( $default[ $value ] ) ? $value : array_key_first( $default );
		case 'count':
			$n = absint( cns_en_digits( is_scalar( $value ) ? $value : 0 ) );
			return $n ? min( $default, $n ) : $default;
		case 'check':
			return ! empty( $value );
		case 'image':
			return absint( is_scalar( $value ) ? $value : 0 );
		case 'time':
			return is_string( $value ) && preg_match( '/^\d{4}-\d\d-\d\dT\d\d:\d\d$/', $value ) && strtotime( $value ) ? $value : '';
		case 'product':
		case 'story':
			$ids = array_map( 'absint', array_filter( (array) $value, 'is_scalar' ) );
			return array_slice( array_values( array_unique( array_filter( $ids ) ) ), 0, $default );
		case 'pairs':
			$rows = array();
			foreach ( $default as $i => $pair ) {
				$rows[] = array( $text( $value[ $i ][0] ?? '' ), $text( $value[ $i ][1] ?? '', 240 ) );
			}
			return $rows;
		case 'spots':
			$rows = array();
			foreach ( is_array( $value ) ? $value : array() as $row ) {
				$row   = is_array( $row ) ? array_values( $row ) : array();
				$title = $text( $row[2] ?? '', 40 );
				if ( '' !== $title && count( $rows ) < $default ) {
					$at     = fn( $v ) => is_numeric( $v ) ? round( min( 100, max( 0, (float) $v ) ), 1 ) : 50;
					$rows[] = array( $at( $row[0] ?? 50 ), $at( $row[1] ?? 50 ), $title, $text( $row[3] ?? '', 240 ) );
				}
			}
			return $rows;
		case 'links':
			$rows = array();
			foreach ( cns_home_links() as $key => $link ) {
				$row          = is_array( $value ) ? (array) ( $value[ $key ] ?? array() ) : array( 'on' => true );
				$rows[ $key ] = array( 'on' => ! empty( $row['on'] ), 'title' => $text( $row['title'] ?? '' ), 'page' => absint( $row['page'] ?? 0 ) );
			}
			return $rows;
		case 'cats':
			$rows = array();
			foreach ( is_array( $value ) ? $value : array() as $id => $row ) {
				if ( absint( $id ) && is_array( $row ) ) {
					$rows[ absint( $id ) ] = array( 'on' => ! empty( $row['on'] ), 'title' => $text( $row['title'] ?? '' ), 'image' => absint( $row['image'] ?? 0 ) );
				}
			}
			return $rows;
		case 'eras':
			$rows = array();
			foreach ( is_array( $value ) ? $value : cns_home_eras() as $row ) {
				$era = is_array( $row ) ? $text( $row['era'] ?? '', 150 ) : '';
				if ( '' !== $era && count( $rows ) < 12 ) {
					$rows[] = array( 'era' => $era, 'label' => $text( $row['label'] ?? '' ), 'dates' => $text( $row['dates'] ?? '' ), 'image' => absint( $row['image'] ?? 0 ), 'on' => ! empty( $row['on'] ) );
				}
			}
			return $rows;
	}
	return null;
}

/** نوشته‌ی یک خانه؛ اگر خالی باشد پیش‌فرض آن. */
function cns_home_text( array $section, string $key ): string {
	$text = (string) ( $section[ $key ] ?? '' );
	return '' !== $text ? $text : (string) ( cns_home_types()[ $section['type'] ][2][ $key ][2] ?? '' );
}

/* ---- آنچه قالب برای هر بخش لازم دارد ---- */

/**
 * دسته‌های بخش «مجموعه‌ها» به ترتیب مدیر. دسته‌ی بی‌کالا نمی‌آید؛ دسته‌ای که مدیر هنوز درباره‌اش تصمیم نگرفته،
 * اگر دسته‌ی اصلی باشد می‌آید.
 *
 * @return array<int,array{term:WP_Term,title:string,image:int,count:int}>
 */
function cns_home_collections( array $section, bool $empty = false ): array {
	$counts = cns_category_counts();
	$out    = array();
	foreach ( cns_home_category_rows( $section['items'] ) as $row ) {
		$count = $counts[ $row['term']->term_id ] ?? 0;
		if ( $row['on'] && ( $count || $empty ) ) {
			$out[] = array( 'term' => $row['term'], 'title' => '' !== $row['title'] ? $row['title'] : $row['term']->name, 'image' => $row['image'], 'count' => $count );
		}
	}
	return $out;
}

/** همه‌ی دسته‌ها به ترتیب ذخیره‌شده و بعد دسته‌های تازه. */
function cns_home_category_rows( array $saved ): array {
	$terms = array();
	foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) ) as $term ) {
		$terms[ $term->term_id ] = $term;
	}
	$out = array();
	foreach ( array_intersect_key( $saved, $terms ) + array_fill_keys( array_keys( $terms ), null ) as $id => $row ) {
		$out[] = array( 'term' => $terms[ $id ] ) + ( $row ?? array( 'on' => ! $terms[ $id ]->parent, 'title' => '', 'image' => 0 ) );
	}
	return $out;
}

/** آیا امروز در بازه‌ی نمایش این بخش هستیم؟ ساعت، ساعت خود سایت است. */
function cns_home_in_time( array $section ): bool {
	$now = current_time( 'Y-m-d\TH:i' );
	return ( '' === $section['from'] || $now >= $section['from'] ) && ( '' === $section['to'] || $now <= $section['to'] );
}

/** پیوندهای منتشرشده‌ی «پیش از خرید»: [[نام، نشانی]…] */
function cns_home_trust( array $section ): array {
	$out = array();
	foreach ( cns_home_links() as $key => [ $title, $slug ] ) {
		$row  = $section['items'][ $key ];
		$page = $row['on'] ? get_post( $row['page'] ? $row['page'] : ( get_page_by_path( $slug )->ID ?? 0 ) ) : null;
		if ( $page && 'page' === $page->post_type && 'publish' === $page->post_status ) {
			$out[ $key ] = array( '' !== $row['title'] ? $row['title'] : $title, get_permalink( $page ) );
		}
	}
	return $out;
}

/* ---- موزه ---- */

/** نشانی برگه‌ی موزه، اگر منتشر شده باشد. */
function cns_museum_url(): string {
	static $url = null;
	if ( null === $url ) {
		$pages = get_pages( array( 'meta_key' => '_wp_page_template', 'meta_value' => 'templates/page-museum.php', 'number' => 1 ) );
		$url   = $pages ? (string) get_permalink( $pages[0] ) : '';
	}
	return $url;
}

/* ---- فهرست‌های خودکار ---- */

/** کالاهای خریدنی که مدیر خودش «تک‌نسخه» کرده است. @return int[] */
function cns_unique_items( int $count, array $skip = array() ): array {
	return cns_shelf_items( $count, $skip, CNS_UNIQUE, '' );
}

/** کالاهای خریدنی که تعدادشان واقعی است و دقیقاً یک عدد مانده است. @return int[] */
function cns_last_items( int $count, array $skip = array() ): array {
	return cns_shelf_items( $count, $skip, '', ' AND l.stock_quantity = 1' . ( cns_trial() ? '' : " AND NOT EXISTS (SELECT 1 FROM {$GLOBALS['wpdb']->postmeta} n WHERE n.post_id = p.ID AND n.meta_key = '" . CNS_STOCK_CONFIRMED . "' AND n.meta_value = 'no')" ) );
}

/** نام پیشین، برای قالب نسخه‌ی ۲٫۷؛ تا میان به‌روزرسانی یا بازگشت صفحه‌ی اصلی از کار نیفتد. @return int[] */
function cns_single_items( int $count, array $skip = array() ): array {
	return cns_last_items( $count, $skip );
}

/** کالاهای خریدنی، عکس‌دار و قیمت‌دار که مشخصه‌ی $flag آن‌ها «بله» است؛ گران‌ترین اول. @return int[] */
function cns_shelf_items( int $count, array $skip, string $flag, string $also ): array {
	global $wpdb;
	cns_index_flush();
	$skip = implode( ',', array_map( 'intval', array_merge( array( 0 ), $skip ) ) );
	$flag = $flag ? $wpdb->prepare( " AND EXISTS (SELECT 1 FROM $wpdb->postmeta c WHERE c.post_id = p.ID AND c.meta_key = %s AND c.meta_value = 'yes')", $flag ) : '';
	// phpcs:disable WordPress.DB -- نام جدول‌ها و عددها از خود کد می‌آیند.
	return array_map( 'intval', $wpdb->get_col( $wpdb->prepare(
		'SELECT i.product_id FROM ' . cns_index_table( 'items' ) . " i JOIN $wpdb->posts p ON p.ID = i.product_id AND p.post_status = 'publish' JOIN {$wpdb->prefix}wc_product_meta_lookup l ON l.product_id = i.product_id JOIN $wpdb->postmeta s ON s.post_id = p.ID AND s.meta_key = %s AND s.meta_value = %s
		WHERE i.archive = 0 AND i.photo = 1 AND i.price IS NOT NULL AND i.product_id NOT IN ($skip)$also$flag ORDER BY i.price DESC, i.product_id DESC LIMIT %d",
		CNS_STATUS, CNS_BUYABLE, $count
	) ) );
	// phpcs:enable
}

/** زمان انتشار تازه‌ترین کالاهای موجود، برای شمردن «تازه از آخرین بازدید» در مرورگر خود مشتری. @return int[] */
function cns_newest_times( int $count = 60 ): array {
	global $wpdb;
	// phpcs:ignore WordPress.DB
	return array_map( fn( $date ) => (int) strtotime( $date . ' UTC' ), $wpdb->get_col( $wpdb->prepare( 'SELECT p.post_date_gmt FROM ' . cns_index_table( 'items' ) . " i JOIN $wpdb->posts p ON p.ID = i.product_id AND p.post_status = 'publish' WHERE i.archive = 0 ORDER BY p.post_date_gmt DESC LIMIT %d", $count ) ) );
}
