<?php
/**
 * تکه‌های صفحه‌ی کالا: نشان‌ها، تصویر جایگزین، متن بازشونده و پیام‌های آماده‌ی واتس‌اپ.
 */

defined( 'ABSPATH' ) || exit;

function classicnav_line_icon( string $name ): string {
	$lines = array(
		'expand' => 'M4 9.5V4h5.5M20 9.5V4h-5.5M4 14.5V20h5.5M20 14.5V20h-5.5',
		'loupe'  => 'M17.4 10.7a6.7 6.7 0 1 1-13.4 0 6.7 6.7 0 0 1 13.4 0ZM15.6 15.6 20.5 20.5M10.7 8v5.4M8 10.7h5.4',
		'flip'   => 'M19.5 12a7.5 7.5 0 1 1-2.4-5.5M19.6 3.6v3.8h-3.8',
		'close'  => 'M5.5 5.5l13 13M18.5 5.5l-13 13',
		'plus'   => 'M12 5v14M5 12h14',
		'minus'  => 'M5 12h14',
		'next'   => 'M14.5 5.5 8 12l6.5 6.5',
		'prev'   => 'M9.5 5.5 16 12l-6.5 6.5',
		'share'  => 'M12 15V3.8M7.8 7.8 12 3.6l4.2 4.2M6.5 11.5H5v9h14v-9h-1.5',
	);
	return '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="' . $lines[ $name ] . '"/></svg>';
}

/** مشخصات بیشتر برای همین صفحه: متن تخصصی، ایرادها، «تنها یک عدد» و «تک‌نسخه». */
function classicnav_product_extra( WC_Product $product, array $item ): array {
	$text = fn( $key ) => trim( str_replace( "\r\n", "\n", wp_strip_all_tags( (string) $product->get_meta( $key ) ) ) );
	return array(
		'expert'  => $text( '_cn_expert' ),
		'defects' => $text( '_cn_defects' ),
		'last'    => $item['checkout'] && function_exists( 'cns_is_last_one' ) && cns_is_last_one( $product ), // تعداد تأییدشده، دقیقاً یک عدد
		'unique'  => ! $item['archive'] && function_exists( 'cns_is_unique' ) && cns_is_unique( $product ), // فقط با انتخاب مدیر
		'sold'    => 'sold' === classicnav_status( $product ),
	);
}

/** کلید دسته‌ی اصلی (coin، banknote…) برای شکل تصویر جایگزین. */
function classicnav_shape( ?WP_Term $term ): string {
	if ( ! $term || ! function_exists( 'cns_category_key' ) ) {
		return 'other';
	}
	$top = get_ancestors( $term->term_id, 'product_cat', 'taxonomy' );
	$key = cns_category_key( $top ? get_term( end( $top ), 'product_cat' ) : $term );
	return array( 'coin' => 'coin', 'medal' => 'coin', 'banknote' => 'note' )[ $key ] ?? 'other';
}

/** جای خالی عکس: خط‌های کنده‌کاری سکه یا اسکناس با نشان سایت در میان. شکل خود کالا وانمود نمی‌شود. */
function classicnav_no_photo( string $shape ): string {
	$frame = array(
		'coin'  => '<circle cx="200" cy="200" r="150"/><circle cx="200" cy="200" r="143" stroke-width="7" stroke-dasharray="1.6 4.4" opacity=".55"/><circle cx="200" cy="200" r="132"/>',
		'note'  => '<rect x="34" y="112" width="332" height="176" rx="5"/><rect x="43" y="121" width="314" height="158" rx="3" stroke-width="5" stroke-dasharray="1.6 4.4" opacity=".55"/><rect x="52" y="130" width="296" height="140" rx="2"/>',
		'other' => '<path d="M82 344V178a118 118 0 0 1 236 0v166Z"/><path d="M92 334V178a108 108 0 0 1 216 0v156Z" stroke-width="5" stroke-dasharray="1.6 4.4" opacity=".55"/><path d="M101 325V178a99 99 0 0 1 198 0v147Z"/>',
	);
	$size  = array( 'coin' => 172, 'note' => 104, 'other' => 132 )[ $shape ];
	return sprintf(
		'<svg class="no-photo-art" viewBox="0 0 400 400" aria-hidden="true" fill="none" stroke="currentColor">%s<image href="%s" x="%d" y="%d" width="%d" height="%d"/></svg>',
		$frame[ $shape ],
		esc_url( classicnav_asset( 'mark.svg' ) ),
		200 - $size / 2,
		200 - $size / 2,
		$size,
		$size
	);
}

/** متن چندبندی؛ اگر بلند باشد، ادامه‌اش با یک دکمه باز می‌شود. همه‌ی متن از اول در صفحه هست. */
function classicnav_read_more( string $text, string $label, int $show = 260 ): string {
	$parts = array_values( array_filter( array_map( 'trim', preg_split( '/\n\s*\n|\n/u', $text ) ) ) );
	$head  = array();
	$size  = 0;
	while ( $parts && ( ! $head || $size + mb_strlen( $parts[0] ) <= $show ) ) {
		if ( ! $head && mb_strlen( $parts[0] ) > $show + 120 ) {
			// بند اول خودش بلند است: پس از جمله‌ای که از اندازه می‌گذرد جدا می‌شود.
			$at = 0;
			foreach ( preg_split( '/(?<=[.؟!])\s+/u', $parts[0], -1, PREG_SPLIT_OFFSET_CAPTURE ) as [ $sentence, $byte ] ) {
				$at = $byte + strlen( $sentence );
				if ( mb_strlen( substr( $parts[0], 0, $at ) ) >= $show * .7 ) {
					break;
				}
			}
			$rest = trim( substr( $parts[0], $at ) );
			$head = array( trim( substr( $parts[0], 0, $at ) ) );
			array_shift( $parts );
			'' === $rest || array_unshift( $parts, $rest );
			break;
		}
		$size  += mb_strlen( $parts[0] );
		$head[] = array_shift( $parts );
	}
	if ( mb_strlen( implode( '', $parts ) ) < 90 ) { // چند کلمه‌ی آخر ارزش یک دکمه را ندارد.
		$head  = array_merge( $head, $parts );
		$parts = array();
	}
	$p = fn( $list ) => implode( '', array_map( fn( $one ) => '<p>' . esc_html( $one ) . '</p>', $list ) );
	return $p( $head ) . ( $parts ? '<details class="read-more"><summary><span>' . esc_html( $label ) . '</span></summary>' . $p( $parts ) . '</details>' : '' );
}

/** پیام آماده در واتس‌اپ یا تلگرام: نام، کد و پیوند همین کالا در متن هست و مشتری فقط می‌فرستد. */
function classicnav_ask_url( array $item, string $about, string $app = 'whatsapp' ): string {
	$name = "«{$item['name']}» (کد " . strtoupper( $item['id'] ) . ')';
	$text = array(
		'price'    => "سلام، قیمت و موجودی {$name} را می‌خواستم.",
		'stock'    => "سلام، موجودی {$name} را می‌خواستم.",
		'question' => "سلام، درباره‌ی {$name} سؤال دارم.",
		'photos'   => "سلام، از {$name} عکس بیشتری می‌خواستم.",
		'cancel'   => "سلام، می‌خواهم درخواست «خبرم کنید» را برای {$name} لغو کنم.",
	);
	$message = $text[ $about ] . ' ' . home_url( '/?p=' . $item['pid'] );
	return 'telegram' === $app ? classicnav_telegram_url( $message ) : classicnav_whatsapp_url( $message ); // نشانی کوتاه؛ نشانی فارسی در پیام به رشته‌ای از ٪ تبدیل می‌شود.
}

/** فرم «نمونه‌ی مشابه رسید، خبرم کن» برای کالای فروخته‌شده. */
function classicnav_wanted_form( array $item ): string {
	if ( ! function_exists( 'cns_wanted_is_mine' ) ) {
		return '';
	}
	$result  = isset( $_GET['wanted'] ) && is_string( $_GET['wanted'] ) ? sanitize_key( $_GET['wanted'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$mine    = cns_wanted_is_mine( $item['pid'] );
	$result  = $mine && 'code' !== $result ? 'mine' : ( 'mine' === $result ? '' : $result );
	$message = cns_wanted_messages()[ $result ] ?? '';
	$phone   = is_user_logged_in() ? cns_wanted_verified_phone() : '';
	$phone   = $phone ? $phone : ( is_user_logged_in() ? cns_wanted_phone( (string) get_user_meta( get_current_user_id(), 'billing_phone', true ) ) : '' );
	$done    = in_array( $result, array( 'ok', 'mine' ), true );
	ob_start();
	?>
<form class="wanted" id="wanted" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-wanted="<?php echo $done ? 'done' : ( 'code' === $result ? 'code' : 'new' ); ?>" data-mine="<?php echo esc_attr( cns_wanted_messages()['mine'] ); ?>">
	<h2>نمونه‌ی مشابه رسید، خبرم کنید</h2>
	<p>شماره‌ی موبایلتان فقط برای همین خبر نگه داشته می‌شود.</p>
	<input type="hidden" name="action" value="cns_wanted"><input type="hidden" name="product" value="<?php echo (int) $item['pid']; ?>"><input type="hidden" name="time" value="<?php echo esc_attr( cns_wanted_stamp() ); ?>"><input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'cns_wanted' ) ); ?>">
	<label class="cn-hp" aria-hidden="true">این خانه را خالی بگذارید<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
	<div class="wanted-row" data-wanted-phone<?php echo $done ? ' hidden' : ''; ?>><label><span>شماره‌ی موبایل</span><input type="tel" name="phone" inputmode="tel" autocomplete="tel" maxlength="20" required placeholder="۰۹۱۲۳۴۵۶۷۸۹" value="<?php echo esc_attr( $phone ); ?>" aria-describedby="wanted-status"></label><button class="button button-dark"<?php echo 'code' === $result ? ' hidden' : ''; ?>>خبرم کنید</button></div>
	<p class="wanted-status<?php echo $done || in_array( $result, array( 'off', 'code' ), true ) ? ' is-ok' : ''; ?>" id="wanted-status" role="status"><?php echo esc_html( $message ); ?></p>
	<div class="wanted-row" data-wanted-code<?php echo 'code' === $result ? '' : ' hidden'; ?>><label><span>کد پیامک‌شده</span><input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="12" aria-describedby="wanted-status"></label><button class="button button-dark" name="do" value="cancel">لغو درخواست</button></div>
	<div class="wanted-links" data-wanted-links<?php echo $done ? '' : ' hidden'; ?>><button class="text-link" name="do" value="cancel" data-wanted-cancel formnovalidate>لغو درخواست</button><button class="text-link" type="button" data-wanted-other hidden>ثبت با شماره‌ی دیگر</button></div>
	<a class="text-link wanted-ask" href="<?php echo esc_url( classicnav_ask_url( $item, 'cancel' ) ); ?>" target="_blank" rel="noopener noreferrer" data-wanted-ask<?php echo 'contact' === $result ? '' : ' hidden'; ?>>پیام در واتس‌اپ</a>
</form>
	<?php
	return trim( ob_get_clean() );
}
