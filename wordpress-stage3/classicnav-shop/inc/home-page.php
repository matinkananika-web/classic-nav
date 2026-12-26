<?php
/**
 * صفحه‌ی «نمایش › صفحه‌ی اصلی» در پیشخوان: چیدن بخش‌ها، پیش‌نمایش، انتشار و برگشت به صفحه‌ی قبلی.
 */

defined( 'ABSPATH' ) || exit;

const CNS_HOME_PAGE = 'cns-home';

add_action( 'admin_menu', function () {
	add_theme_page( 'صفحه‌ی اصلی', 'صفحه‌ی اصلی', 'manage_options', CNS_HOME_PAGE, 'cns_home_page' );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'appearance_page_' . CNS_HOME_PAGE !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'cns-home', plugins_url( 'assets/home-admin.css', CNS_FILE ), array(), CNS_VERSION );
	wp_enqueue_script( 'cns-home', plugins_url( 'assets/home-admin.js', CNS_FILE ), array( 'jquery-ui-sortable' ), CNS_VERSION, true );
	wp_localize_script( 'cns-home', 'CNS_HOME', array(
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'cns_home_find' ),
	) );
} );

/* ---- ذخیره ---- */

add_action( 'admin_post_cns_home', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'اجازه‌ی این کار را ندارید.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'cns_home' );
	$do   = isset( $_POST['do'] ) && is_string( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';
	$list = isset( $_POST['home'] ) && is_array( $_POST['home'] ) ? wp_unslash( $_POST['home'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- در cns_home_clean پاک می‌شود.
	$done = $do;
	switch ( $do ) {
		case 'preset_a':
		case 'preset_b':
			update_option( CNS_HOME_DRAFT, cns_home_preset( substr( $do, -1 ) ), false );
			break;
		case 'off':
			update_option( CNS_HOME, array( 'use' => 'now' ) + (array) get_option( CNS_HOME, array() ) );
			break;
		case 'pages':
			$done = 'pages' . cns_home_make_pages();
			break;
		case 'draft':
		case 'publish':
			if ( ! $list ) {
				$done = 'empty';
				break;
			}
			// ترتیب بخش‌ها همان ترتیب خانه‌های فرم است.
			$list = cns_home_clean( array( 'nav' => ! empty( $_POST['nav'] ), 'sections' => array_values( $list ) ) );
			update_option( CNS_HOME_DRAFT, $list, false );
			if ( 'publish' === $do ) {
				update_option( CNS_HOME, array( 'use' => 'own' ) + $list );
				do_action( 'cns_rules_changed' );
			}
			break;
		default:
			$done = '';
	}
	wp_safe_redirect( add_query_arg( array( 'page' => CNS_HOME_PAGE, 'done' => $done ), admin_url( 'themes.php' ) ) );
	exit;
} );

/** جست‌وجوی کالا یا قصه برای انتخاب؛ همان جست‌وجوی ویترین، با وضعیت واقعی هر کالا. */
add_action( 'wp_ajax_cns_home_find', function () {
	check_ajax_referer( 'cns_home_find' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( null, 403 );
	}
	$text  = isset( $_GET['q'] ) && is_string( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
	$story = 'story' === ( $_GET['kind'] ?? '' );
	$found = cns_find( array( 'search' => $text, 'archive' => $story ? null : 0, 'story' => $story, 'sort' => '' === $text ? 'new' : 'featured', 'per_page' => 8, 'count' => false ) );
	wp_send_json_success( array_values( array_filter( array_map( 'cns_home_product_card', $found['ids'] ) ) ) );
} );

/** @return ?array{id:int,name:string,note:string,image:string} */
function cns_home_product_card( int $id ): ?array {
	$product = wc_get_product( $id );
	if ( ! $product || 'publish' !== $product->get_status() ) {
		return null;
	}
	$story = trim( (string) $product->get_meta( '_cn_story_title' ) );
	$note  = cns_statuses()[ cns_status( $product ) ];
	return array(
		'id'    => $id,
		'name'  => $product->get_name(),
		'note'  => $story ? $note . ' · قصه: ' . $story : $note . ' · بدون قصه',
		'image' => (string) wp_get_attachment_image_url( (int) $product->get_image_id(), 'thumbnail' ),
	);
}

/* ---- پیش‌نویس برگه‌ها ---- */

/** فقط از روی آنچه سایت از قبل گفته و همان مسیر سفارش خود فروشگاه. پیش‌نویس می‌سازد تا مدیر بخواند و خودش منتشر کند. */
function cns_home_page_texts(): array {
	return array(
		'buying'   => array( 'راهنمای خرید', array(
			'کالایی که دکمه‌ی «افزودن به سبد خرید» دارد، همین حالا آنلاین خریدنی است. بقیه را با دکمه‌ی «استعلام» از ما بپرسید.',
			array( 'کالا را به سبد خرید اضافه کنید و مشخصات گیرنده را بنویسید.', 'سفارش را مرور کنید و روش پرداخت را انتخاب کنید.', 'در پرداخت آنلاین به درگاه بانک می‌روید و نتیجه خودکار ثبت می‌شود. در کارت‌به‌کارت، شماره‌ی کارت بلافاصله در صفحه‌ی سفارش می‌آید و عکس رسید را همان‌جا می‌فرستید.', 'پرداخت که تأیید شد، سفارش آماده و فرستاده می‌شود و کد رهگیری در صفحه‌ی سفارش می‌آید.' ),
			'اگر درباره‌ی قطعه‌ای مطمئن نیستید، پیش از ثبت سفارش بپرسید.',
		) ),
		'shipping' => array( 'شرایط ارسال', array(
			'همه‌ی سفارش‌ها با پست پیشتاز به هر شهری از ایران فرستاده می‌شوند.',
			'هزینه‌ی ارسال با کلاسیک ناو است و مبلغی جدا پرداخت نمی‌کنید.',
			'بعد از فرستادن بسته، کد رهگیری پست در صفحه‌ی همان سفارش نوشته می‌شود.',
		) ),
		'museum'   => array( 'موزه کلاسیک ناو', array(), 'templates/page-museum.php' ),
		'returns'  => array( 'شرایط مرجوعی', array(
			'هر قطعه تک است و عکس رو و پشتش پیش از خرید در سایت هست؛ برای همین کالای فروخته‌شده پس گرفته نمی‌شود.',
			'تنها استثنا اصالت است: اگر قطعه‌ای که خریده‌اید اصل نباشد، کل پولتان برمی‌گردد.',
			'پیش از خرید، عکس‌ها و شناسنامه‌ی کالا را ببینید و هر سؤالی دارید بپرسید.',
		) ),
	);
}

function cns_home_make_pages(): int {
	$made = 0;
	foreach ( cns_home_page_texts() as $slug => $page ) {
		[ $title, $parts ] = $page;
		if ( get_posts( array( 'post_type' => 'page', 'name' => $slug, 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ), 'fields' => 'ids', 'numberposts' => 1 ) ) ) {
			continue;
		}
		$body = '';
		foreach ( $parts as $part ) {
			$body .= is_array( $part )
				? "<!-- wp:list {\"ordered\":true} -->\n<ol class=\"wp-block-list\">" . implode( '', array_map( fn( $li ) => "<!-- wp:list-item -->\n<li>" . esc_html( $li ) . "</li>\n<!-- /wp:list-item -->", $part ) ) . "</ol>\n<!-- /wp:list -->\n\n"
				: "<!-- wp:paragraph -->\n<p>" . esc_html( $part ) . "</p>\n<!-- /wp:paragraph -->\n\n";
		}
		$id    = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_name' => $slug, 'post_title' => $title, 'post_content' => trim( $body ), 'page_template' => $page[2] ?? '' ) );
		$made += $id && ! is_wp_error( $id ) ? 1 : 0;
	}
	return $made;
}

/* ---- خود صفحه ---- */

function cns_home_page(): void {
	$saved = (array) get_option( CNS_HOME, array() );
	$own   = 'own' === ( $saved['use'] ?? '' );
	$done  = isset( $_GET['done'] ) && is_string( $_GET['done'] ) ? sanitize_key( $_GET['done'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$words = array(
		'draft'    => 'پیش‌نویس ذخیره شد. سایت برای بازدیدکننده‌ها عوض نشده است.',
		'publish'  => 'منتشر شد. صفحه‌ی اصلی سایت حالا همین چیدمان است.',
		'off'      => 'صفحه‌ی اصلی قبلی برگشت. چیدمان شما این پایین می‌ماند.',
		'preset_a' => 'طرح A در پیش‌نویس گذاشته شد.',
		'preset_b' => 'طرح B در پیش‌نویس گذاشته شد.',
		'pages0'   => 'همه‌ی برگه‌ها از قبل هستند.',
		'empty'    => 'چیزی ذخیره نشد، چون فرم کامل نرسید. صفحه را تازه کنید و دوباره امتحان کنید.',
	);
	$note  = $words[ $done ] ?? ( preg_match( '/^pages[1-9]$/', $done ) ? 'پیش‌نویس برگه‌ها ساخته شد. در «برگه‌ها» بخوانید، اصلاح کنید و منتشر کنید.' : '' );
	$see   = fn( $name ) => esc_url( add_query_arg( 'cn_home', $name, home_url( '/' ) ) );
	?>
	<div class="wrap cnh" dir="rtl">
		<h1>صفحه‌ی اصلی</h1>
		<?php if ( $note ) : ?><div class="notice notice-<?php echo 'empty' === $done ? 'error' : 'success'; ?> is-dismissible"><p><?php echo esc_html( $note ); ?></p></div><?php endif; ?>
		<p class="cnh-now">الان در سایت: <strong><?php echo $own ? 'چیدمان شما' : 'صفحه‌ی اصلی قبلی، بدون تغییر'; ?></strong></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="cnh-form">
			<input type="hidden" name="action" value="cns_home">
			<?php wp_nonce_field( 'cns_home' ); ?>
			<div class="cnh-bar">
				<button class="button button-primary" name="do" value="draft">ذخیره‌ی پیش‌نویس</button>
				<a class="button" href="<?php echo $see( 'draft' ); // phpcs:ignore ?>" target="_blank" rel="noopener">دیدن پیش‌نمایش</a>
				<button class="button" name="do" value="publish" data-confirm="این چیدمان جای صفحه‌ی اصلی سایت را می‌گیرد. منتشر شود؟">انتشار در سایت</button>
				<?php if ( $own ) : ?><button class="button" name="do" value="off" data-confirm="صفحه‌ی اصلی قبلی برگردد؟ چیدمان شما پاک نمی‌شود.">برگشت به صفحه‌ی قبلی</button><?php endif; ?>
				<span class="cnh-dirty" hidden>تغییر ذخیره‌نشده دارید؛ پیش‌نمایش آن را هنوز نشان نمی‌دهد.</span>
			</div>
			<p class="description">سکه‌ی تعاملی همیشه اول صفحه می‌ماند. بقیه‌ی بخش‌ها را با کشیدن یا با دکمه‌های بالا و پایین جابه‌جا کنید.</p>
			<?php $draft = cns_home_draft(); ?>
			<p><label class="cnh-line"><input type="checkbox" name="nav" value="1" <?php checked( $draft['nav'] ); ?>> نوار پایین موبایل (خانه، ویترین، جست‌وجو، ذخیره‌شده‌ها، حساب من) روشن باشد</label></p>
			<ol class="cnh-list">
				<?php
				foreach ( $draft['sections'] as $i => $section ) {
					cns_home_section_box( $i, $section );
				}
				?>
			</ol>
			<h2>شروع از یک طرح آماده</h2>
			<p>پیش‌نویس بالا با این طرح پر می‌شود. تا «انتشار» را نزنید، سایت عوض نمی‌شود.</p>
			<p>
				<button class="button" name="do" value="preset_a" data-confirm="پیش‌نویس فعلی با طرح A عوض شود؟">طرح A: کمترین تغییر</button> <a href="<?php echo $see( 'a' ); // phpcs:ignore ?>" target="_blank" rel="noopener">دیدن</a>
				&nbsp; <button class="button" name="do" value="preset_b" data-confirm="پیش‌نویس فعلی با طرح B عوض شود؟">طرح B: کامل‌تر</button> <a href="<?php echo $see( 'b' ); // phpcs:ignore ?>" target="_blank" rel="noopener">دیدن</a>
			</p>
			<h2>برگه‌های لازم</h2>
			<p>برگه‌ی «موزه کلاسیک ناو» و سه برگه‌ی «راهنمای خرید»، «شرایط ارسال» و «شرایط مرجوعی» را به‌صورت پیش‌نویس می‌سازد. متن سه برگه فقط از روی چیزی است که سایت همین حالا در «درباره‌ی ما» گفته است.</p>
			<p><button class="button" name="do" value="pages">ساخت پیش‌نویس برگه‌ها</button></p>
		</form>
	</div>
	<?php
}

function cns_home_section_box( int $i, array $section ): void {
	[ $name, $help, $fields ] = cns_home_types()[ $section['type'] ];
	$base = "home[$i]";
	$fixed = 'hero' === $section['type'];
	?>
	<li class="cnh-section<?php echo $section['on'] ? '' : ' is-off'; ?>"<?php echo $fixed ? ' data-fixed' : ''; ?>>
		<div class="cnh-head">
			<?php if ( ! $fixed ) : ?><span class="cnh-move" aria-hidden="true">☰</span><?php endif; ?>
			<label class="cnh-on"><input type="checkbox" name="<?php echo esc_attr( $base ); ?>[on]" value="1" <?php checked( $section['on'] ); disabled( $fixed ); ?>> <strong><?php echo esc_html( $name ); ?></strong></label>
			<?php if ( ! $fixed ) : ?><span class="cnh-steps"><button type="button" class="button-link" data-up aria-label="<?php echo esc_attr( $name . '، یک پله بالاتر' ); ?>">↑</button><button type="button" class="button-link" data-down aria-label="<?php echo esc_attr( $name . '، یک پله پایین‌تر' ); ?>">↓</button></span><?php endif; ?>

		</div>
		<input type="hidden" name="<?php echo esc_attr( $base ); ?>[type]" value="<?php echo esc_attr( $section['type'] ); ?>">
		<details><summary>تنظیم این بخش</summary><p class="description"><?php echo esc_html( $help ); ?></p>
		<?php foreach ( $fields as $key => $field ) : ?>
			<div class="cnh-field"><?php 'spots' === $field[0] ? cns_home_spots_field( "{$base}[{$key}]", $field, $section ) : cns_home_field( "{$base}[{$key}]", $field, $section[ $key ] ); ?></div>
		<?php endforeach; ?>
		</details>
	</li>
	<?php
}

function cns_home_image_field( string $name, int $id, string $label ): void {
	$url = $id ? (string) wp_get_attachment_image_url( $id, 'thumbnail' ) : '';
	printf(
		'<span class="cnh-image" data-image><input type="hidden" name="%1$s" value="%2$d"><img src="%3$s" alt=""%4$s><button type="button" class="button button-small" data-choose aria-label="%5$s">انتخاب تصویر</button><button type="button" class="button-link button-link-delete" data-clear%4$s>برداشتن</button></span>',
		esc_attr( $name ),
		$url ? $id : 0,
		esc_url( $url ),
		$url ? '' : ' hidden',
		esc_attr( $label )
	);
}

/** جزئیات «زیر ذره‌بین»: روی عکس کلیک کنید تا جای هر نکته مشخص شود. */
function cns_home_spots_field( string $name, array $field, array $section ): void {
	$image = $section['image'] ? $section['image'] : (int) get_post_thumbnail_id( $section['product'][0] ?? 0 );
	$url   = $image ? (string) wp_get_attachment_image_url( $image, 'medium_large' ) : '';
	echo '<div data-spots><span>' . esc_html( $field[1] ) . '</span><p class="description">یک ردیف را انتخاب کنید و بعد روی همان نقطه‌ی عکس بزنید. ردیفی که نام ندارد، ذخیره نمی‌شود. فقط چیزی را بنویسید که در عکس یا قصه‌ی کالا هست.</p>';
	echo $url ? '<div class="cnh-photo"><img src="' . esc_url( $url ) . '" alt="">' . str_repeat( '<i></i>', (int) $field[2] ) . '</div>' : '<p>اول کالا را انتخاب و پیش‌نویس را ذخیره کنید تا عکس اینجا بیاید.</p>';
	for ( $i = 0; $i < $field[2]; $i++ ) {
		$row = $section['spots'][ $i ] ?? array( 50, 50, '', '' );
		printf(
			'<div class="cnh-pair cnh-spot"><label><input type="radio" name="cnh-spot"%6$s> %7$s</label><input type="hidden" name="%1$s[%2$d][0]" value="%3$s" data-x><input type="hidden" name="%1$s[%2$d][1]" value="%4$s" data-y><input type="text" maxlength="40" name="%1$s[%2$d][2]" value="%5$s" placeholder="نام کوتاه، مثل «تاریخ ضرب»" aria-label="نام نکته"><input type="text" class="large-text" maxlength="240" name="%1$s[%2$d][3]" value="%8$s" placeholder="یک جمله درباره‌ی آن" aria-label="توضیح نکته"></div>',
			esc_attr( $name ), (int) $i, esc_attr( $row[0] ), esc_attr( $row[1] ), esc_attr( $row[2] ), checked( 0, $i, false ), esc_html( cns_fa_digits( $i + 1 ) ), esc_attr( $row[3] )
		);
	}
	echo '</div>';
}

function cns_home_field( string $name, array $field, $value ): void {
	[ $kind, $label, $default ] = $field + array( 2 => '' );
	$n = esc_attr( $name );
	switch ( $kind ) {
		case 'text':
			printf( '<label>%s<input type="text" class="regular-text" maxlength="120" name="%s" value="%s" placeholder="%s"></label>', esc_html( $label ), $n, esc_attr( $value ), esc_attr( $default ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			break;
		case 'area':
			printf( '<label>%s<textarea class="large-text" rows="3" maxlength="600" name="%s" placeholder="%s">%s</textarea></label>', esc_html( $label ), $n, esc_attr( $default ), esc_textarea( $value ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			break;
		case 'choice':
			echo '<fieldset><legend>' . esc_html( $label ) . '</legend>';
			foreach ( $default as $key => $title ) {
				printf( '<label class="cnh-line"><input type="radio" name="%s" value="%s"%s> %s</label>', $n, esc_attr( $key ), checked( $key, $value, false ), esc_html( $title ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</fieldset>';
			break;
		case 'count':
			printf( '<label>%s<input type="number" class="small-text" min="1" max="%d" name="%s" value="%d"></label>', esc_html( $label ), (int) $default, $n, (int) $value ); // phpcs:ignore WordPress.Security.EscapeOutput
			break;
		case 'check':
			printf( '<label class="cnh-line"><input type="checkbox" name="%s" value="1"%s> %s</label>', $n, checked( $value, true, false ), esc_html( $label ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			break;
		case 'time':
			printf( '<label>%s<input type="datetime-local" name="%s" value="%s"><span class="description" data-jalali></span></label>', esc_html( $label ), $n, esc_attr( $value ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			break;
		case 'image':
			echo '<span>' . esc_html( $label ) . '</span>';
			cns_home_image_field( $name, $value, $label );
			break;
		case 'product':
		case 'story':
			printf( '<div class="cnh-pick" data-pick="%s" data-max="%d" data-name="%s[]"><span>%s</span><ul>', esc_attr( $kind ), (int) $default, $n, esc_html( $label ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			foreach ( $value as $id ) {
				$card = cns_home_product_card( $id );
				if ( $card ) {
					printf( '<li data-id="%1$d"><input type="hidden" name="%2$s[]" value="%1$d"><img src="%3$s" alt=""><span>%4$s<small>%5$s</small></span><button type="button" class="button-link" data-up aria-label="بالاتر">↑</button><button type="button" class="button-link button-link-delete" data-drop>برداشتن</button></li>', (int) $id, $n, esc_url( $card['image'] ), esc_html( $card['name'] ), esc_html( $card['note'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
				}
			}
			printf( '</ul><input type="search" placeholder="%s" aria-label="%s" autocomplete="off"><div class="cnh-found" hidden></div></div>', 'story' === $kind ? 'جست‌وجوی قصه یا کالا…' : 'جست‌وجوی نام، دوره، سال یا کد کالا…', esc_attr( 'جست‌وجو برای ' . $label ) );
			break;
		case 'pairs':
			echo '<span>' . esc_html( $label ) . '</span>';
			foreach ( $default as $i => [ $title, $text ] ) {
				printf( '<div class="cnh-pair"><input type="text" name="%1$s[%2$d][0]" value="%3$s" placeholder="%4$s" aria-label="تیتر"><input type="text" class="large-text" name="%1$s[%2$d][1]" value="%5$s" placeholder="%6$s" aria-label="نوشته"></div>', $n, (int) $i, esc_attr( $value[ $i ][0] ), esc_attr( $title ), esc_attr( $value[ $i ][1] ), esc_attr( $text ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			break;
		case 'links':
			echo '<table class="cnh-rows"><tbody>';
			foreach ( cns_home_links() as $key => [ $title, $slug ] ) {
				$row  = $value[ $key ];
				$auto = get_page_by_path( $slug );
				$now  = $row['page'] ? get_post( $row['page'] ) : $auto;
				printf( '<tr><td><label class="cnh-line"><input type="checkbox" name="%1$s[%2$s][on]" value="1"%3$s> %4$s</label></td><td><input type="text" name="%1$s[%2$s][title]" value="%5$s" placeholder="%4$s" aria-label="نوشته‌ی پیوند"></td><td>', $n, esc_attr( $key ), checked( $row['on'], true, false ), esc_html( $title ), esc_attr( $row['title'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
				wp_dropdown_pages( array( 'name' => $n . '[' . $key . '][page]', 'id' => 'cnh-' . $key, 'selected' => (int) $row['page'], 'show_option_none' => $auto ? 'خودکار: ' . $auto->post_title : 'خودکار: برگه‌ای پیدا نشد', 'option_none_value' => 0, 'post_status' => array( 'publish', 'draft' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
				echo '</td><td>' . ( $now && 'publish' === $now->post_status ? 'دیده می‌شود' : ( $now ? 'پیش‌نویس است؛ دیده نمی‌شود' : 'برگه ندارد؛ دیده نمی‌شود' ) ) . '</td></tr>';
			}
			echo '</tbody></table>';
			break;
		case 'cats':
			$counts = cns_category_counts();
			echo '<table class="cnh-rows" data-sort><thead><tr><th></th><th>دسته</th><th>نام دیگر در صفحه‌ی اصلی</th><th>تصویر</th><th></th></tr></thead><tbody>';
			foreach ( cns_home_category_rows( $value ) as $row ) {
				$id = $row['term']->term_id;
				printf( '<tr><td class="cnh-move">☰</td><td><label class="cnh-line"><input type="checkbox" name="%1$s[%2$d][on]" value="1"%3$s> %4$s</label></td><td><input type="text" name="%1$s[%2$d][title]" value="%5$s" placeholder="%4$s" aria-label="نام دیگر"></td><td>', $n, (int) $id, checked( $row['on'], true, false ), esc_html( $row['term']->name ), esc_attr( $row['title'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
				cns_home_image_field( "{$name}[{$id}][image]", $row['image'], 'انتخاب تصویر ' . $row['term']->name );
				$count = $counts[ $id ] ?? 0;
				echo '</td><td>' . esc_html( $count ? cns_fa_digits( $count ) . ' کالا' : 'کالایی ندارد؛ در سایت دیده نمی‌شود' ) . '</td></tr>';
			}
			echo '</tbody></table><p class="description">بدون تصویر، عکس تازه‌ترین کالای همان دسته می‌آید.</p>';
			break;
		case 'eras':
			$known = cns_find_options( array( 'era' ), array( 'archive' => null ) )['era'];
			echo '<table class="cnh-rows" data-sort data-name="' . $n . '"><thead><tr><th></th><th>دوره‌ی کالاها</th><th>نام در صفحه</th><th>سال‌ها</th><th>تصویر</th><th></th></tr></thead><tbody>'; // phpcs:ignore WordPress.Security.EscapeOutput
			foreach ( array_merge( $value, array( null ) ) as $i => $row ) {
				$one = "{$name}[" . ( $row ? $i : '__i__' ) . ']';
				$row = $row ?? array( 'era' => '', 'label' => '', 'dates' => '', 'image' => 0, 'on' => true );
				ob_start();
				$options = '<option value="">انتخاب کنید…</option>';
				foreach ( array_unique( array_filter( array_merge( $known, array( $row['era'] ) ) ) ) as $era ) {
					$options .= '<option' . selected( $era, $row['era'], false ) . '>' . esc_html( $era ) . '</option>';
				}
				printf( '<tr><td class="cnh-move">☰</td><td><label class="cnh-line"><input type="checkbox" name="%1$s[on]" value="1"%2$s aria-label="نمایش"></label><select name="%1$s[era]" aria-label="دوره">%3$s</select></td><td><input type="text" name="%1$s[label]" value="%4$s" aria-label="نام در صفحه"></td><td><input type="text" name="%1$s[dates]" value="%5$s" aria-label="سال‌ها"></td><td>', esc_attr( $one ), checked( $row['on'], true, false ), $options, esc_attr( $row['label'] ), esc_attr( $row['dates'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
				cns_home_image_field( "{$one}[image]", $row['image'], 'انتخاب تصویر دوره' );
				echo '</td><td><button type="button" class="button-link button-link-delete" data-drop>برداشتن</button></td></tr>';
				$html = ob_get_clean();
				echo $row['era'] ? $html : '</tbody></table><template data-row>' . $html . '</template><p><button type="button" class="button button-small" data-add>افزودن دوره</button></p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- بالا امن شده است.
			}
			break;
	}
}
