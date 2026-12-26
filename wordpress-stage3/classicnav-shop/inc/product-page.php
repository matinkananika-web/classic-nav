<?php
/**
 * «پیش از خرید» در صفحه‌ی کالا: اصالت، ارسال، مرجوعی، مشاوره و عکس بیشتر.
 *
 * متن‌های آغازین همان‌هایی‌اند که خود سایت از قبل در صفحه‌ی اصلی و «درباره‌ی ما» گفته است. تعهد تازه‌ای این‌جا ساخته نمی‌شود؛
 * مدیر در «ووکامرس › فروشگاه کلاسیک ناو» هر ردیف را عوض یا خاموش می‌کند.
 */

defined( 'ABSPATH' ) || exit;

/** [کلید => عنوان، متن، نامک برگه‌ای که اگر منتشر باشد پیوندش می‌آید، نام پیوند] */
function cns_trust_defaults(): array {
	return array(
		'genuine' => array( 'اصل بودن، با ضمانت', 'اگر قطعه‌ای که خریده‌اید اصل نباشد، کل پولتان برمی‌گردد.', 'guide', 'راهنمای اصالت' ),
		'ship'    => array( 'ارسال، رایگان', 'با پست پیشتاز به هر شهری از ایران.', 'shipping', 'شرایط ارسال' ),
		'return'  => array( 'شرایط مرجوعی', 'کالای فروخته‌شده پس گرفته نمی‌شود، مگر آنکه اصل نباشد.', 'returns', 'شرایط مرجوعی' ),
		'consult' => array( 'مشاوره‌ی پیش از خرید', 'سؤالی درباره‌ی این قطعه دارید؟ بپرسید.', '', '' ),
		'photos'  => array( 'عکس بیشتر', 'عکس لبه، جزئیات یا هر جای دیگری از این قطعه را بخواهید.', '', '' ),
	);
}

/** ردیف‌های روشن: [کلید => [title, text, url, link]] */
function cns_trust(): array {
	$own = (array) cns_options()['trust'];
	$out = array();
	foreach ( cns_trust_defaults() as $key => [ $title, $text, $slug, $link ] ) {
		$row = (array) ( $own[ $key ] ?? array() );
		if ( 'no' === ( $row['on'] ?? 'yes' ) ) {
			continue;
		}
		$page        = $slug ? get_page_by_path( $slug ) : null;
		$out[ $key ] = array(
			'title' => ! empty( $row['title'] ) ? $row['title'] : $title,
			'text'  => $row['text'] ?? $text,
			'url'   => $page && 'publish' === $page->post_status ? (string) get_permalink( $page ) : '',
			'link'  => $link,
		);
	}
	return $out;
}

function cns_trust_clean( $in ): array {
	$out = array();
	foreach ( array_keys( cns_trust_defaults() ) as $key ) {
		$row         = is_array( $in[ $key ] ?? null ) ? $in[ $key ] : array();
		$out[ $key ] = array(
			'on'    => 'yes' === ( $row['on'] ?? '' ) ? 'yes' : 'no',
			'title' => mb_substr( sanitize_text_field( $row['title'] ?? '' ), 0, 60 ),
			'text'  => mb_substr( trim( sanitize_textarea_field( $row['text'] ?? '' ) ), 0, 300 ),
		);
	}
	return $out;
}

function cns_trust_fields( string $name ): void {
	$own = (array) cns_options()['trust'];
	echo '<tr><th scope="row">پیش از خرید</th><td><p>این ردیف‌ها زیر مشخصات کالا می‌آیند. فقط چیزی را بنویسید که واقعاً به آن پایبندید. برای کالای فروخته‌شده نشان داده نمی‌شوند.</p>';
	foreach ( cns_trust_defaults() as $key => [ $title, $text, $slug, $link ] ) {
		$row  = (array) ( $own[ $key ] ?? array() );
		$base = "{$name}[trust][{$key}]";
		printf(
			'<p style="margin-top:16px"><label><input type="checkbox" name="%1$s[on]" value="yes"%2$s> نشان داده شود</label><br><input type="text" class="regular-text" name="%1$s[title]" value="%3$s" placeholder="%4$s" aria-label="عنوان %4$s"><br><textarea class="large-text" rows="2" name="%1$s[text]" aria-label="متن %4$s">%5$s</textarea>%6$s</p>',
			esc_attr( $base ),
			checked( 'no' !== ( $row['on'] ?? 'yes' ), true, false ),
			esc_attr( ! empty( $row['title'] ) ? $row['title'] : $title ),
			esc_attr( $title ),
			esc_textarea( $row['text'] ?? $text ),
			$slug ? '<span class="description">پیوند «' . esc_html( $link ) . '» خودکار می‌آید، اگر برگه‌ای با نامک <code>' . esc_html( $slug ) . '</code> منتشر شده باشد.</span>' : ''
		);
	}
	echo '</td></tr>';
}
