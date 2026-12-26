<?php
/**
 * بخش‌های چیدمان تازه‌ی صفحه‌ی اصلی و موزه. انتخاب‌های مدیر از افزونه می‌آید («نمایش › صفحه‌ی اصلی») و نام، عکس، قیمت و
 * وضعیت هر کالا همان لحظه از خود کالا. تا مدیر چیدمان تازه را منتشر نکند، هیچ‌کدام از این‌ها در سایت دیده نمی‌شود.
 */

defined( 'ABSPATH' ) || exit;

/** آیا چیدمان تازه روشن است؟ */
function classicnav_new_home(): bool {
	return function_exists( 'cns_home' ) && null !== cns_home();
}

/** آیا این صفحه فیلم سه‌بعدی دارد؟ */
function classicnav_has_film(): bool {
	return 'museum' === classicnav_page_key() || ( is_front_page() && ! classicnav_new_home() );
}

function classicnav_museum_url(): string {
	return function_exists( 'cns_museum_url' ) ? cns_museum_url() : '';
}

/** نوار پایین موبایل: فقط با چیدمان تازه، و نه در سبد و پرداخت. */
function classicnav_has_dock(): bool {
	return classicnav_new_home() && cns_home()['nav'] && 'cart' !== classicnav_page_key();
}

add_filter( 'body_class', function ( $classes ) {
	if ( classicnav_new_home() ) {
		$classes[] = 'cn-new';
		if ( classicnav_has_dock() ) {
			$classes[] = 'has-dock';
		}
	}
	return $classes;
} );

/* ---- نوشته‌های فیلم که به کالا وابسته‌اند ---- */

/** «دیدن این سکه»، یا اگر آن کالا دیگر در سایت نیست، راه ویترین. */
function classicnav_film_link( string $code ): string {
	$item = classicnav_item( 'id', $code );
	return sprintf( '<a class="film-link" href="%s">%s</a>', esc_url( $item ? $item['url'] : classicnav_shop_url() ), $item ? 'دیدن این سکه' : 'دیدن سکه‌های ویترین' );
}

/** جمله‌ی قیمت در فصل سوم، از وضعیت همین لحظه‌ی کالا. */
function classicnav_film_price( string $code ): string {
	$item = classicnav_item( 'id', $code );
	if ( ! $item ) {
		return 'امروز سکه‌های همان روزگار را در ویترین ما ببینید.';
	}
	$year = preg_match( '/[۰-۹\d]{4}/u', $item['year'], $m ) ? '‌ی ' . esc_html( classicnav_fa_digits( $m[0] ) ) : '';
	if ( $item['archive'] ) {
		return "نمونه{$year} ما از همین پول فروخته شده؛ عکس و قصه‌اش هنوز همین‌جاست.";
	}
	if ( ! $item['price'] ) {
		return "امروز یک نمونه{$year} از همین پول در ویترین ماست. قیمتش را از ما بپرسید.";
	}
	return sprintf( 'امروز یک نمونه%s از همین پول، در ویترین ما <strong data-price-of="%s">%s</strong> است.', $year, esc_attr( $code ), esc_html( classicnav_money( $item['price'] ) ) );
}

/* ---- کمک‌ها ---- */

/** وضعیت واقعی کالا، برای زیر قیمت. کالای بدون قیمت خودش «استعلام قیمت» نشان می‌دهد. */
function classicnav_state_label( array $item ): string {
	return $item['archive'] ? 'فروخته شد' : ( $item['checkout'] ? 'موجود' : 'استعلام موجودی' );
}

/** یک عکس کتابخانه با همه‌ی اندازه‌هایش. */
function classicnav_picture( int $id, string $sizes, string $alt = '', string $more = 'loading="lazy"' ): string {
	$src = $id ? wp_get_attachment_image_src( $id, 'medium_large' ) : false;
	return $src ? sprintf( '<img src="%s" srcset="%s" sizes="%s" alt="%s" width="%d" height="%d" decoding="async" %s>', esc_url( $src[0] ), esc_attr( classicnav_srcset( $id ) ), esc_attr( $sizes ), esc_attr( $alt ), $src[1], $src[2], $more ) : '';
}

/** اندازه‌های یک عکس تا سقفی که در صفحه لازم است؛ فایل اصلی فقط برای «نمای بزرگ» است. */
function classicnav_srcset( int $id, int $max = 1100 ): string {
	$keep = array_filter( explode( ', ', (string) wp_get_attachment_image_srcset( $id, 'full' ) ), fn( $row ) => preg_match( '/ (\d+)w$/', $row, $m ) && $m[1] <= $max );
	if ( ! $keep ) {
		$src  = wp_get_attachment_image_src( $id, 'full' );
		$keep = $src ? array( $src[0] . ' ' . $src[1] . 'w' ) : array();
	}
	return implode( ', ', $keep );
}

/** چند جمله‌ی کامل اول یک قصه؛ جمله‌ای که در این اندازه جا نشود، نیمه‌کاره نمی‌آید. */
function classicnav_opening( string $text, int $max ): string {
	$out = '';
	foreach ( preg_split( '/(?<=[.؟!])\s+/u', trim( $text ) ) as $sentence ) {
		if ( '' !== $out && mb_strlen( $out . $sentence ) > $max ) {
			break;
		}
		$out .= ( '' !== $out ? ' ' : '' ) . $sentence;
	}
	return mb_strlen( $out ) > $max * 1.5 ? classicnav_brief( $out, $max ) : $out;
}

/** کالاهایی که تا اینجای صفحه نشان داده شده‌اند، تا یک کالا چند بار نیاید. */
function classicnav_shown( array $add = array() ): array {
	static $ids = array();
	$ids = array_merge( $ids, $add );
	return $ids;
}

/** کالای بخش‌هایی که یک کالا را معرفی می‌کنند؛ در «تازه‌ها» تکرار نمی‌شوند. */
function classicnav_featured_ids(): array {
	$out = array();
	foreach ( cns_home_sections() as $section ) {
		if ( in_array( $section['type'], array( 'hero', 'loupe' ), true ) ) {
			$out = array_merge( $out, $section['product'] );
		}
	}
	return $out;
}

/** تازه‌ترین کالاها، بدون آن‌هایی که بالاتر آمده‌اند. */
function classicnav_fresh( int $count, bool $priced = true, array $skip = array() ): array {
	$ids = classicnav_find( array( 'sort' => 'new', 'priced' => $priced, 'photo' => true, 'per_page' => $count + count( $skip ), 'count' => false ) )['ids'];
	return array_slice( array_values( array_diff( array_map( 'intval', $ids ), $skip ) ), 0, $count );
}

function classicnav_home_cards( array $ids ): string {
	classicnav_prime( $ids );
	return implode( '', array_map( fn( $item ) => classicnav_card( $item, false, true ), classicnav_items( $ids ) ) );
}

/* ---- بخش‌ها ---- */

function classicnav_home_section( array $section ): void {
	$draw = 'classicnav_home_' . $section['type'];
	if ( function_exists( $draw ) ) {
		$draw( $section, fn( $key ) => cns_home_text( $section, $key ) );
	}
}

/** ۱. سکه‌ی تعاملی. */
function classicnav_home_hero( array $s, callable $t ): void {
	$item   = $s['product'] ? classicnav_item( 'pid', $s['product'][0] ) : null;
	$photos = $item ? array_slice( classicnav_item_photos( wc_get_product( $item['pid'] ) ), 0, 2 ) : array();
	$sides  = array();
	foreach ( 'back' === $s['face'] ? array_reverse( $photos ) : $photos as $photo ) {
		$sides[] = array( (string) wp_get_attachment_image_url( $photo['id'], 'medium_large' ), classicnav_srcset( $photo['id'] ), $photo['label'] );
	}
	if ( ! $sides ) { // کالایی انتخاب نشده یا عکس ندارد: سکه‌ی خود فیلم.
		$item  = null;
		$coin  = classicnav_asset( 'coin-scene/coin' );
		$sides = array( array( $coin . '-768.webp', "$coin-768.webp 768w, $coin.webp 1024w", '' ) );
	}
	[ $src, $set, $label ]   = $sides[0];
	// گوشی اول عکس سبک را نشان می‌دهد تا سکه زود دیده شود؛ بلافاصله بعد، عکس کامل جایش می‌نشیند (coin.js).
	$small = '';
	$least = 700;
	foreach ( explode( ', ', $set ) as $row ) {
		[ $url, $width ] = explode( ' ', $row ) + array( 1 => 0 );
		if ( (int) $width >= 360 && (int) $width < $least ) {
			[ $small, $least ] = array( $url, (int) $width );
		}
	}
	[ , $back, $back_label ] = $sides[1] ?? $sides[0];
	$side                    = array( 'رو' => 'روی سکه', 'پشت' => 'پشت سکه' );
	$name                    = $item ? $item['name'] : 'سکه‌ی نقره با نقش شیر و خورشید';
	?>
<section class="coin-hero" data-coin-hero aria-labelledby="hero-title">
	<picture class="coin-cloth"><source data-coin-first media="(max-width: 700px) and (max-aspect-ratio: 105/100)" srcset="<?php echo esc_url( classicnav_asset( 'coin/cloth-phone.webp' ) ); ?>"><source media="(max-aspect-ratio: 105/100)" srcset="<?php echo esc_url( classicnav_asset( 'coin-scene/plate-tall.webp' ) ); ?>"><img data-coin-cloth src="<?php echo esc_url( classicnav_asset( 'coin-scene/plate.webp' ) ); ?>" alt="" decoding="async" fetchpriority="high"></picture>
	<canvas aria-hidden="true"></canvas>
	<h1 id="hero-title"><span><?php echo esc_html( $t( 'first' ) ); ?></span> <span><?php echo esc_html( $t( 'second' ) ); ?></span></h1>
	<button type="button" class="coin-spin" data-coin-spin aria-label="<?php echo esc_attr( 'پشت و رو کردن ' . $name ); ?>"><picture><?php if ( $small ) : ?><source data-coin-first media="(max-width: 700px)" srcset="<?php echo esc_url( $small ); ?>"><?php endif; ?><img data-coin-photo src="<?php echo esc_url( $src ); ?>" srcset="<?php echo esc_attr( $set ); ?>" sizes="(max-width: 700px) min(66vw, 250px), (max-aspect-ratio: 105/100) 66vw, 48vh" data-back="<?php echo esc_attr( $back ); ?>" data-label="<?php echo esc_attr( $side[ $label ] ?? $label ); ?>" data-back-label="<?php echo esc_attr( $side[ $back_label ] ?? $back_label ); ?>" alt="<?php echo esc_attr( $label ? "{$label}، $name" : $name ); ?>" fetchpriority="high"></picture></button>
	<p class="coin-hint" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 12h16M7.5 8 3.5 12l4 4M16.5 8l4 4-4 4"/></svg><span data-coin-side>سکه را بچرخانید</span></p>
	<div class="coin-foot">
		<?php if ( $item ) : ?><a class="coin-item" href="<?php echo esc_url( $item['url'] ); ?>"><strong><?php echo esc_html( $item['name'] ); ?></strong><span><?php echo esc_html( implode( ' · ', array_filter( array( $item['year'], classicnav_price_label( $item ), $item['archive'] ? 'فروخته شد' : '' ) ) ) ); ?></span></a><?php endif; ?>
		<a class="film-button" href="<?php echo esc_url( classicnav_shop_url() ); ?>"><?php echo esc_html( $t( 'button' ) ); ?></a>
	</div>
</section>
	<?php
}

/** ۲. تازه‌ها. تعداد «تازه از آخرین بازدید» را مرورگر خود مشتری از روی زمان انتشارها می‌شمارد. */
function classicnav_home_new( array $s, callable $t ): void {
	$ids = classicnav_fresh( $s['count'], ! $s['any'], classicnav_featured_ids() );
	if ( ! $ids ) {
		return;
	}
	classicnav_shown( $ids );
	$grid  = 'grid' === $s['view'];
	$all   = sprintf( '<a class="%s" href="%s">%s</a>', $grid ? 'button button-dark' : 'film-link', esc_url( classicnav_shop_url() ), esc_html( $t( 'more' ) ) );
	$since = sprintf( '<a class="cn-since" data-since hidden href="%s"></a>', esc_url( add_query_arg( 'sort', 'new', classicnav_shop_url() ) ) );
	if ( $grid ) {
		printf( '<section class="cn-band wrap" id="new" aria-labelledby="new-title"><header class="cn-head"><h2 id="new-title">%s</h2>%s</header><div class="product-grid">%s</div><p class="cn-all">%s</p></section>', esc_html( $t( 'title' ) ), $since, classicnav_home_cards( $ids ), $all ); // phpcs:ignore
	} else {
		printf( '<section class="tray" id="new" aria-labelledby="new-title"><div class="wrap tray-head"><h2 id="new-title">%1$s</h2>%2$s%3$s</div><div class="tray-row" tabindex="0" role="group" aria-label="%4$s">%5$s</div></section>', esc_html( $t( 'title' ) ), $since, $all, esc_attr( $t( 'title' ) . '، به چپ بکشید' ), classicnav_home_cards( $ids ) ); // phpcs:ignore
	}
}

/** ۳. دسته‌های تصویری. */
function classicnav_home_collections( array $s, callable $t ): void {
	$list = cns_home_collections( $s );
	if ( ! $list ) {
		return;
	}
	$large = 'large' === $s['view'];
	$html  = '';
	foreach ( $list as $row ) {
		$image = $row['image'];
		if ( ! $image ) { // تا مدیر تصویری انتخاب نکند، عکس تازه‌ترین کالای همان دسته.
			$found = classicnav_find( array( 'term' => $row['term']->term_id, 'sort' => 'new', 'photo' => true, 'per_page' => 1, 'count' => false ) )['ids'];
			$image = $found ? (int) get_post_thumbnail_id( $found[0] ) : 0;
		}
		$html .= sprintf(
			'<li><a href="%s"><span class="shelf-photo">%s</span><strong>%s</strong><small>%s قطعه</small></a></li>',
			esc_url( get_term_link( $row['term'] ) ),
			classicnav_picture( $image, $large ? '(max-width: 700px) 60vw, 26vw' : '120px' ),
			esc_html( $row['title'] ),
			esc_html( classicnav_number( $row['count'] ) )
		);
	}
	printf( '<section class="cn-shelves %s" aria-labelledby="shelves-title"><div class="wrap"><h2 id="shelves-title">%s</h2><ul>%s</ul></div></section>', $large ? 'is-large' : 'is-small', esc_html( $t( 'title' ) ), $html ); // phpcs:ignore
}

/** ۴. زیر ذره‌بین. */
function classicnav_home_loupe( array $s, callable $t ): void {
	$item = $s['product'] && cns_home_in_time( $s ) ? classicnav_item( 'pid', $s['product'][0] ) : null;
	if ( ! $item ) {
		return;
	}
	$details = classicnav_item_details( $item );
	$image   = $s['image'] ? $s['image'] : $item['image'];
	$size    = wp_get_attachment_image_src( $image, 'large' );
	if ( ! $size ) {
		return;
	}
	$heading = $s['heading'] ? $s['heading'] : ( $item['storyTitle'] ? $item['storyTitle'] : $item['name'] );
	$text    = $s['text'] ? $s['text'] : classicnav_opening( $details['storyText'] ? $details['storyText'] : $item['description'], 230 );
	$spots   = '';
	foreach ( $s['spots'] as $i => [ $x, $y, $name, $note ] ) {
		$spots .= sprintf( '<li><button type="button" data-spot="%s,%s" aria-pressed="%s"><strong>%s</strong><span>%s</span></button></li>', $x, $y, $i ? 'false' : 'true', esc_html( $name ), esc_html( $note ) );
	}
	[ $x, $y ] = $s['spots'][0] ?? array( 50, 42 );
	?>
<section class="cn-loupe wrap" aria-labelledby="loupe-title">
	<div class="loupe-photo" data-loupe style="--x:<?php echo esc_attr( $x ); ?>;--y:<?php echo esc_attr( $y ); ?>;--ratio:<?php echo esc_attr( round( $size[1] / max( 1, $size[2] ), 4 ) ); ?>"><?php echo classicnav_picture( $image, '(max-width: 800px) 88vw, 44vw', $item['name'] ); // phpcs:ignore ?><span class="loupe-glass" aria-hidden="true"></span></div>
	<div class="loupe-copy">
		<p class="loupe-name"><?php echo esc_html( $t( 'title' ) ); ?></p>
		<h2 id="loupe-title"><?php echo esc_html( $heading ); ?></h2>
		<p><?php echo esc_html( $text ); ?></p>
		<?php echo $spots ? '<ul class="loupe-spots">' . $spots . '</ul>' : ''; // phpcs:ignore ?>
		<p class="loupe-price"><strong><?php echo esc_html( classicnav_price_label( $item ) ); ?></strong><?php echo $item['price'] || $item['archive'] ? '<span>' . esc_html( classicnav_state_label( $item ) ) . '</span>' : ''; ?></p>
		<div class="loupe-links"><a class="button button-dark" href="<?php echo esc_url( $item['url'] ); ?>">دیدن این قطعه</a><?php if ( $item['storyTitle'] && $details['storyText'] ) : ?><a class="text-link" href="<?php echo esc_url( classicnav_stories_url( $item['id'] ) ); ?>">خواندن قصه‌اش</a><?php endif; ?></div>
	</div>
</section>
	<?php
}

/** ۵. ویترین منتخب: منتخب ما، تک‌نسخه‌ها (یا آنچه تنها یک عدد مانده) و (اگر در پیشخوان روشن باشد) تازه‌ها. */
function classicnav_home_shelf( array $s, callable $t ): void {
	$picks = array_values( array_filter( $s['products'], fn( $id ) => classicnav_item( 'pid', $id ) ) );
	$skip  = array_unique( array_merge( classicnav_featured_ids(), $picks ) );
	$used  = array_merge( $skip, classicnav_shown() );
	$new   = function_exists( 'cns_unique_items' ); // میان به‌روزرسانی، شاید افزونه هنوز نسخه‌ی قبل باشد.
	$rare  = $new ? cns_unique_items( 4, $used ) : array();
	$tabs  = array_filter( array(
		'picks'  => $picks,
		'single' => $rare,
		'last'   => $rare || ! $new ? array() : cns_last_items( 4, $used ), // تا مدیر تک‌نسخه‌ای انتخاب نکرده، چیزی تک‌نسخه خوانده نمی‌شود.
		'fresh'  => empty( $s['third'] ) ? array() : classicnav_fresh( 4, true, array_unique( array_merge( classicnav_featured_ids(), classicnav_shown() ) ) ),
	) );
	if ( ! $tabs ) {
		return;
	}
	$first   = array_key_first( $tabs );
	if ( 1 === count( $tabs ) ) { // یک فهرست تنها، زبانه نمی‌خواهد.
		printf( '<section class="cn-band wrap" data-tabs aria-labelledby="picks-title"><header class="cn-head"><h2 id="picks-title">%s</h2></header><div class="product-grid">%s</div></section>', esc_html( $t( 'title' ) ), classicnav_home_cards( $tabs[ $first ] ) ); // phpcs:ignore
		return;
	}
	$buttons = $panels = '';
	foreach ( $tabs as $key => $ids ) {
		$on       = $key === $first;
		$buttons .= sprintf( '<button type="button" class="filter%s" role="tab" id="tab-%2$s" aria-controls="panel-%2$s" aria-selected="%3$s"%4$s>%5$s</button>', $on ? ' active' : '', $key, $on ? 'true' : 'false', $on ? '' : ' tabindex="-1"', esc_html( $t( $key ) ) );
		$panels  .= sprintf( '<div class="product-grid" role="tabpanel" id="panel-%1$s" aria-labelledby="tab-%1$s"%2$s>%3$s</div>', $key, $on ? '' : ' hidden', classicnav_home_cards( $ids ) );
	}
	printf( '<section class="cn-band wrap" data-tabs aria-labelledby="picks-title"><header class="cn-head"><h2 id="picks-title">%s</h2><div class="filters" role="tablist" aria-labelledby="picks-title">%s</div></header>%s</section>', esc_html( $t( 'title' ) ), $buttons, $panels ); // phpcs:ignore
}

/** ۶. ورودی موزه: همان تصویر فیلم، بدون هیچ‌کدام از فایل‌های آن. */
function classicnav_home_museum( array $s, callable $t ): void {
	$url = classicnav_museum_url();
	if ( ! $url ) {
		return;
	}
	?>
<section class="cn-museum" aria-labelledby="museum-title">
	<picture><source media="(max-aspect-ratio: 105/100)" srcset="<?php echo esc_url( classicnav_asset( 'coin/museum-phone.webp' ) ); ?>"><img src="<?php echo esc_url( classicnav_asset( 'coin/museum.webp' ) ); ?>" alt="" width="1440" height="763" loading="lazy" decoding="async"></picture>
	<div class="wrap"><h2 id="museum-title"><?php echo esc_html( $t( 'title' ) ); ?></h2><p><?php echo esc_html( $t( 'text' ) ); ?></p><a class="film-button" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $t( 'button' ) ); ?></a></div>
</section>
	<?php
}

/** ۷. دیده‌شده‌ها: فهرست در مرورگر خود بازدیدکننده است؛ تا چیزی ندیده باشد، این بخش پنهان می‌ماند. */
function classicnav_home_recent( array $s, callable $t ): void {
	printf( '<section class="cn-recent wrap" data-recent hidden aria-labelledby="recent-title"><header class="cn-head"><h2 id="recent-title">%s</h2><button type="button" class="text-link" data-recent-clear>پاک کردن</button></header><div class="recent-row" data-recent-list tabindex="0" role="group" aria-labelledby="recent-title"></div></section>', esc_html( $t( 'title' ) ) );
}

/** روزگارها: پیوند ساده، یا بازشدنی با چهار کالای همان دوره. */
function classicnav_home_eras( array $s, callable $t ): void {
	$rows = '';
	foreach ( $s['items'] as $row ) {
		$url = $row['on'] ? classicnav_era_url( $row['era'] ) : '';
		if ( ! $url ) {
			continue;
		}
		$image = $row['image'] ? classicnav_picture( $row['image'], '(max-width: 700px) 112px, 270px' ) : classicnav_era_photo( $row['era'] );
		$line  = sprintf( '<strong>%s</strong><span>%s</span>%s', esc_html( $row['label'] ? $row['label'] : $row['era'] ), esc_html( $row['dates'] ), $image );
		if ( 'links' === $s['view'] ) {
			$rows .= sprintf( '<li><a href="%s">%s</a></li>', esc_url( $url ), $line );
			continue;
		}
		$found = classicnav_find( array( 'specs' => array( 'era' => $row['era'] ), 'photo' => true, 'per_page' => 4 ) );
		if ( $found['ids'] ) {
			$rows .= sprintf( '<li><details name="eras"><summary>%s</summary><div class="product-grid">%s</div><p class="cn-all"><a class="button button-dark" href="%s">همه‌ی قطعه‌های این دوره</a></p></details></li>', $line, classicnav_home_cards( $found['ids'] ), esc_url( $url ) );
		}
	}
	if ( $rows ) {
		printf( '<section class="%s wrap" aria-labelledby="eras-title"><h2 id="eras-title">%s</h2><ul>%s</ul></section>', 'links' === $s['view'] ? 'eras' : 'cn-eras', esc_html( $t( 'title' ) ), $rows ); // phpcs:ignore
	}
}

/** صفحه‌ی اختصاصی دوره، یا همان دوره در ویترین. دوره‌ای که هیچ کالایی ندارد، پیوندی هم ندارد. */
function classicnav_era_url( string $era ): string {
	static $known = null;
	$page = cns_era_page_url( $era );
	if ( $page ) {
		return $page;
	}
	$known ??= cns_find_options( array( 'era' ), array() )['era'] ?? array();
	return in_array( $era, $known, true ) ? add_query_arg( 'era', rawurlencode( $era ), classicnav_shop_url() ) : '';
}

/** عکس‌های امروز چهار دوره، در اندازه‌ای که این بخش لازم دارد. */
function classicnav_era_photo( string $era ): string {
	$files = array( 'قاجار' => array( 'coin-ahmad-front', 852, 856 ), 'پهلوی اول' => array( 'coin-reza-front', 856, 856 ), 'پهلوی دوم' => array( 'note-young-shah-front', 1052, 492 ), 'جمهوری اسلامی' => array( 'note-ten-thousand-front', 1058, 504 ) );
	if ( ! isset( $files[ $era ] ) ) {
		return '';
	}
	[ $file, $width, $height ] = $files[ $era ];
	return sprintf( '<img src="%s" alt="" loading="lazy" decoding="async" width="%d" height="%d">', esc_url( classicnav_asset( "home/$file-540.webp" ) ), $width, $height );
}

/** سه قصه، هر کدام با راه کالای خودش. */
function classicnav_home_stories( array $s, callable $t ): void {
	$ids = $s['products'] ? $s['products'] : classicnav_find( array( 'story' => true, 'archive' => null, 'sort' => 'new', 'per_page' => 3, 'count' => false ) )['ids'];
	$html = '';
	foreach ( classicnav_items( $ids ) as $item ) {
		$text = $item['storyTitle'] ? classicnav_item_details( $item )['storyText'] : '';
		if ( $text ) {
			$story = esc_url( classicnav_stories_url( $item['id'] ) );
			$html .= sprintf( '<article><a class="story-photo" href="%1$s" tabindex="-1" aria-hidden="true">%2$s</a><h3><a href="%1$s">%3$s</a></h3><p>%4$s</p><a class="text-link" href="%5$s">%6$s</a></article>', $story, classicnav_picture( $item['image'], '(max-width: 700px) 60vw, 26vw' ), esc_html( $item['storyTitle'] ), esc_html( classicnav_opening( $text, 150 ) ), esc_url( $item['url'] ), esc_html( $item['name'] ) );
		}
	}
	if ( $html ) {
		printf( '<section class="cn-stories cn-band wrap" aria-labelledby="stories-title"><header class="cn-head"><h2 id="stories-title">%s</h2><a class="text-link" href="%s">%s</a></header><div class="story-row">%s</div></section>', esc_html( $t( 'title' ) ), esc_url( classicnav_stories_url() ), esc_html( $t( 'more' ) ), $html ); // phpcs:ignore
	}
}

function classicnav_home_join( array $s, callable $t ): void {
	if ( is_user_logged_in() ) {
		return;
	}
	$url = esc_url( classicnav_account_url() );
	printf( '<section class="join" aria-labelledby="join-title"><div class="wrap join-card"><div class="join-copy"><h2 id="join-title">%s</h2><p>%s</p><ul><li>پیگیری همه‌ی سفارش‌ها در یک جا</li><li>آدرس‌تان ذخیره می‌شود و دوباره نمی‌نویسید</li><li>قطعه‌های دلخواه را نگه دارید</li></ul></div><div class="join-actions"><a class="film-button" href="%3$s">ساخت حساب</a><a class="film-link" href="%3$s">حساب دارم، وارد می‌شوم</a></div></div></section>', esc_html( $t( 'title' ) ), esc_html( $t( 'text' ) ), $url ); // phpcs:ignore
}

/** ۸. قول ما و راهنماهای پیش از خرید؛ اگر پشت سر هم باشند، یک بخش دیده می‌شوند. */
function classicnav_home_word( array $s, callable $t ): void {
	$rows = '';
	foreach ( cns_home_types()['word'][2]['items'][2] as $i => $default ) {
		$title = '' !== $s['items'][ $i ][0] ? $s['items'][ $i ][0] : $default[0];
		$text  = '' !== $s['items'][ $i ][1] ? $s['items'][ $i ][1] : $default[1];
		$rows .= sprintf( '<div><dt>%s</dt><dd>%s</dd></div>', esc_html( $title ), esc_html( $text ) );
	}
	printf( '<section class="word" aria-labelledby="word-title"><div class="wrap word-grid"><h2 id="word-title">%s</h2><dl>%s</dl></div></section>', esc_html( $t( 'title' ) ), $rows ); // phpcs:ignore
}

function classicnav_home_trust( array $s, callable $t ): void {
	$links = '';
	foreach ( cns_home_trust( $s ) as [ $title, $url ] ) {
		$links .= sprintf( '<li><a href="%s">%s</a></li>', esc_url( $url ), esc_html( $title ) );
	}
	if ( $links ) {
		printf( '<nav class="cn-trust" aria-labelledby="trust-title"><div class="wrap"><h2 id="trust-title">%s</h2><ul>%s</ul></div></nav>', esc_html( $t( 'title' ) ), $links ); // phpcs:ignore
	}
}

function classicnav_home_nightly( array $s, callable $t ): void {
	printf( '<section class="word cn-nightly"><div class="wrap nightly"><h2>%s</h2><a class="film-button" href="%s" target="_blank" rel="noopener noreferrer">%s</a></div></section>', esc_html( $t( 'title' ) ), esc_url( classicnav_instagram_url() ), esc_html( $t( 'button' ) ) );
}

/* ---- نوار پایین موبایل ---- */

function classicnav_dock(): void {
	$page  = classicnav_page_key();
	$icons = array(
		'home'    => '<path d="M4 11.2 12 4.5l8 6.7M6.2 9.6v9.9h11.6V9.6"/>',
		'shop'    => '<path d="M4.5 4.5h6v6h-6zM13.5 4.5h6v6h-6zM4.5 13.5h6v6h-6zM13.5 13.5h6v6h-6z"/>',
		'account' => '<circle cx="12" cy="8.5" r="3.8"/><path d="M4.5 20.5c1.2-3.6 4-5.4 7.5-5.4s6.3 1.8 7.5 5.4"/>',
	);
	$svg  = fn( $name ) => '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor">' . $icons[ $name ] . '</svg>';
	$link = fn( $key, $url, $name, $icon, $more = '' ) => sprintf( '<a href="%s"%s>%s<span>%s</span>%s</a>', esc_url( $url ), $page === $key ? ' aria-current="page"' : '', $icon, $name, $more );
	echo '<nav class="cn-dock" aria-label="دسترسی سریع">' // phpcs:ignore WordPress.Security.EscapeOutput -- همه ثابت یا بالا امن شده.
		. $link( 'home', home_url( '/' ), 'خانه', $svg( 'home' ) )
		. $link( 'shop', classicnav_shop_url(), 'ویترین', $svg( 'shop' ), '<b data-since-count hidden></b>' )
		. '<button type="button" data-open-search>' . classicnav_icon( 'find' ) . '<span>جست‌وجو</span></button>'
		. '<button type="button" data-open-saved>' . classicnav_icon( 'saved' ) . '<span>ذخیره‌شده‌ها</span><b data-save-count></b></button>'
		. $link( 'account', classicnav_account_url(), 'حساب من', $svg( 'account' ) )
		. '</nav>';
}
add_action( 'wp_footer', function () {
	if ( classicnav_has_dock() ) {
		classicnav_dock();
	}
}, 5 );

/* ---- صفحه‌ی اختصاصی یک دوره ---- */

function classicnav_page_era(): string {
	return is_page() && function_exists( 'cns_page_era' ) ? cns_page_era( get_queried_object_id() ) : '';
}
function classicnav_era_found( string $era ): array {
	static $found = null;
	return $found ??= classicnav_find( array( 'specs' => array( 'era' => $era ), 'page' => max( 1, (int) get_query_var( 'paged' ) ), 'span' => classicnav_shop_span() ) );
}
function classicnav_era_goods( string $era ): void {
	$page  = max( 1, (int) get_query_var( 'paged' ) );
	$found = classicnav_era_found( $era );
	if ( ! $found['ids'] ) {
		return;
	}
	$url = get_permalink();
	echo '<section class="cn-era" aria-labelledby="era-goods"><h2 id="era-goods">قطعه‌های این دوره در ویترین</h2><div class="product-grid" data-part="grid">';
	foreach ( classicnav_items( $found['ids'] ) as $item ) {
		echo classicnav_card( $item ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</div><div class="cn-more" data-part="more">' . classicnav_more( $page + classicnav_shop_span() - 1, $found['pages'], fn( $n ) => classicnav_paged_link( $url, $n ) ) . '</div></section>'; // phpcs:ignore WordPress.Security.EscapeOutput
	classicnav_era_links( $era );
}

/** زیر کالاهای یک دوره: زیردسته‌های همان دوره در ویترین و چند قصه‌ی همان دوره. */
function classicnav_era_links( string $era ): void {
	$links = array_map( fn( $term ) => array( $term->name, get_term_link( $term ) ), classicnav_shop_call( 'cns_era_categories', array(), $era ) );
	foreach ( classicnav_items( cns_find( array( 'specs' => array( 'era' => $era ), 'story' => true, 'archive' => null, 'per_page' => 6, 'count' => false ) )['ids'] ) as $item ) {
		$links[] = array( $item['storyTitle'], classicnav_stories_url( $item['id'] ) );
	}
	echo classicnav_topics( $links, 'دسته‌ها و قصه‌های این دوره' ); // phpcs:ignore WordPress.Security.EscapeOutput
}

/** زیردسته‌ای از ویترین که این کالا در آن است؛ مثل «سکه‌های قاجار». */
function classicnav_item_shelf_link( array $item ): string {
	$terms = isset( $item['era'] ) && '' !== $item['era'] ? classicnav_shop_call( 'cns_era_categories', array(), $item['era'] ) : array();
	foreach ( $terms as $term ) {
		if ( has_term( $term->term_id, 'product_cat', $item['pid'] ) ) {
			return '<a class="text-link" href="' . esc_url( (string) get_term_link( $term ) ) . '">' . esc_html( $term->name ) . ' <span>←</span></a>';
		}
	}
	return '';
}

/** پیوند یک یا چند کالا به زیردسته و صفحه‌ی دوره‌شان، بدون تکرار؛ زیر قصه و نوشته‌ی مجله. صفحه‌ی دوره فقط اگر واقعاً ساخته شده باشد. */
function classicnav_shelf_links( array $items ): string {
	$out = array();
	foreach ( $items as $item ) {
		$page  = classicnav_shop_call( 'cns_era_page_url', '', $item['era'] );
		$out[] = classicnav_item_shelf_link( $item );
		$out[] = $page ? '<a class="text-link" href="' . esc_url( $page ) . '">دوره‌ی ' . esc_html( $item['era'] ) . ' <span>←</span></a>' : '';
	}
	return implode( '', array_slice( array_unique( array_filter( $out ) ), 0, 6 ) );
}

/* ---- آنچه مرورگر بازدیدکننده برای «دیده‌شده‌ها» و «تازه از آخرین بازدید» لازم دارد ---- */

/**
 * هر دو در مرورگر خود او حساب می‌شوند: سایت فقط زمان انتشار کالاهای تازه را می‌فرستد و نمی‌داند چه کسی کی آمده یا چه دیده.
 * با صفحه‌ی اصلی قبلی، چیزی اضافه نمی‌شود.
 */
function classicnav_visitor_config(): array {
	if ( ! classicnav_new_home() ) {
		return array();
	}
	$item = 'product' === classicnav_page_key() ? classicnav_item( 'pid', get_queried_object_id() ) : null;
	return array( 'fresh' => cns_newest_times(), 'seen' => $item ? $item['id'] : '' );
}
