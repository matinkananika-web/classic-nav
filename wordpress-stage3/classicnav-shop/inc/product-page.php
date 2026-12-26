<?php
/**
 * «پیش از خرید» در صفحه‌ی کالا: اصالت، بسته‌بندی، ارسال، مرجوعی، مشاوره و عکس بیشتر.
 *
 * چهار ردیف اول تعهد فروشگاه‌اند و پیش‌نویس می‌مانند تا مدیر کل خودش هرکدام را در «ووکامرس › فروشگاه کلاسیک ناو» تأیید کند. پیش‌نویس
 * را فقط مدیر در صفحه‌ی کالا می‌بیند، با همین برچسب. متن‌های آغازین همان‌هایی‌اند که خود سایت از قبل در «درباره‌ی ما» گفته است؛
 * برای بسته‌بندی چیزی گفته نشده بود، پس خالی است.
 */

defined( 'ABSPATH' ) || exit;

/** [کلید => عنوان، متن، نامک برگه‌ای که اگر منتشر باشد پیوندش می‌آید، نام پیوند، آیا تعهد است و تأیید می‌خواهد] */
function cns_trust_defaults(): array {
	return array(
		'genuine' => array( 'اصل بودن، با ضمانت', 'اگر قطعه‌ای که خریده‌اید اصل نباشد، کل پولتان برمی‌گردد.', 'guide', 'راهنمای اصالت', true ),
		'pack'    => array( 'بسته‌بندی', '', '', '', true ),
		'ship'    => array( 'ارسال، رایگان', 'با پست پیشتاز به هر شهری از ایران.', 'shipping', 'شرایط ارسال', true ),
		'return'  => array( 'شرایط مرجوعی', 'کالای فروخته‌شده پس گرفته نمی‌شود، مگر آنکه اصل نباشد.', 'returns', 'شرایط مرجوعی', true ),
		'consult' => array( 'مشاوره‌ی پیش از خرید', 'سؤالی درباره‌ی این قطعه دارید؟ بپرسید.', '', '', false ),
		'photos'  => array( 'عکس بیشتر', 'عکس لبه، جزئیات یا هر جای دیگری از این قطعه را بخواهید.', '', '', false ),
	);
}

/** وضعیت یک ردیف: live، draft یا off. تیک «نشان داده شود» نسخه‌ی قبل، تأیید تعهد حساب نمی‌شود. */
function cns_trust_state( string $key, array $row ): string {
	$term  = cns_trust_defaults()[ $key ][4];
	$state = $row['state'] ?? ( 'no' === ( $row['on'] ?? 'yes' ) ? 'off' : ( $term ? 'draft' : 'live' ) );
	$text  = $row['text'] ?? cns_trust_defaults()[ $key ][1];
	return 'live' === $state && '' === $text ? 'draft' : $state;
}

/** ردیف‌هایی که این بازدیدکننده باید ببیند: [کلید => [title, text, url, link, draft]] */
function cns_trust(): array {
	$own    = (array) cns_options()['trust'];
	$editor = current_user_can( 'manage_options' );
	$out    = array();
	foreach ( cns_trust_defaults() as $key => [ $title, $text, $slug, $link ] ) {
		$row   = (array) ( $own[ $key ] ?? array() );
		$state = cns_trust_state( $key, $row );
		$text  = $row['text'] ?? $text;
		if ( 'live' !== $state && ! ( 'draft' === $state && $editor && '' !== $text ) ) {
			continue;
		}
		$page        = $slug ? get_page_by_path( $slug ) : null;
		$out[ $key ] = array(
			'title' => ! empty( $row['title'] ) ? $row['title'] : $title,
			'text'  => $text,
			'url'   => $page && 'publish' === $page->post_status ? (string) get_permalink( $page ) : '',
			'link'  => $link,
			'draft' => 'draft' === $state,
		);
	}
	return $out;
}

function cns_trust_clean( $in ): array {
	$old = (array) cns_options()['trust'];
	$out = array();
	foreach ( cns_trust_defaults() as $key => [ , , , , $term ] ) {
		$row   = is_array( $in[ $key ] ?? null ) ? $in[ $key ] : array();
		$was   = (array) ( $old[ $key ] ?? array() );
		$state = in_array( $row['state'] ?? '', array( 'live', 'draft', 'off' ), true ) ? $row['state'] : cns_trust_state( $key, $was );
		$text  = mb_substr( trim( sanitize_textarea_field( $row['text'] ?? '' ) ), 0, 300 );
		$state = 'live' === $state && '' === $text ? ( $term ? 'draft' : 'off' ) : $state;
		$one   = array(
			'state' => $state,
			'title' => mb_substr( sanitize_text_field( $row['title'] ?? '' ), 0, 60 ),
			'text'  => $text,
		);
		if ( $term && 'live' === $state ) {
			// چه کسی و کی همین متن را تأیید کرد. متن که عوض شود، تأیید تازه ثبت می‌شود.
			$same      = 'live' === ( $was['state'] ?? '' ) && ( $was['text'] ?? '' ) === $text && ( $was['title'] ?? '' ) === $one['title'] && ! empty( $was['ok'] );
			$one['ok'] = $same ? $was['ok'] : array( get_current_user_id(), time() );
		}
		$out[ $key ] = $one;
	}
	return $out;
}

function cns_trust_fields( string $name ): void {
	$own = (array) cns_options()['trust'];
	echo '<tr><th scope="row">پیش از خرید</th><td><p>این ردیف‌ها زیر مشخصات کالا می‌آیند و برای کالای فروخته‌شده نشان داده نمی‌شوند. اصالت، بسته‌بندی، ارسال و مرجوعی تعهد فروشگاه‌اند: تا خودتان «تأیید و نمایش» را نزنید پیش‌نویس می‌مانند و مشتری آن‌ها را نمی‌بیند. فقط چیزی را تأیید کنید که واقعاً به آن پایبندید.</p>';
	foreach ( cns_trust_defaults() as $key => [ $title, $text, $slug, $link, $term ] ) {
		$row    = (array) ( $own[ $key ] ?? array() );
		$base   = "{$name}[trust][{$key}]";
		$state  = cns_trust_state( $key, $row );
		$states = $term ? array( 'draft' => 'پیش‌نویس (مشتری نمی‌بیند)', 'live' => 'تأیید می‌کنم، نمایش داده شود', 'off' => 'خاموش' ) : array( 'live' => 'نمایش داده شود', 'off' => 'خاموش' );
		$select = '';
		foreach ( $states as $value => $label ) {
			$select .= sprintf( '<option value="%s"%s>%s</option>', $value, selected( $state, $value, false ), $label );
		}
		$by = ! empty( $row['ok'] ) && 'live' === $state ? get_userdata( (int) $row['ok'][0] ) : null;
		printf(
			'<div style="margin-top:20px"><label><strong>%2$s</strong> <select name="%1$s[state]">%3$s</select></label>%4$s<br><input type="text" class="regular-text" name="%1$s[title]" value="%5$s" placeholder="%2$s" aria-label="عنوان %2$s"><br><textarea class="large-text" rows="2" name="%1$s[text]" aria-label="متن %2$s" placeholder="%7$s">%6$s</textarea>%8$s</div>',
			esc_attr( $base ),
			esc_html( $title ),
			$select, // phpcs:ignore WordPress.Security.EscapeOutput
			$by ? ' <span class="description">تأیید: ' . esc_html( $by->display_name . '، ' . wp_date( 'Y/m/d H:i', (int) $row['ok'][1] ) ) . '</span>' : '',
			esc_attr( ! empty( $row['title'] ) ? $row['title'] : $title ),
			esc_textarea( $row['text'] ?? $text ),
			'pack' === $key ? 'هنوز متنی ندارد. بنویسید کالا واقعاً چطور بسته‌بندی می‌شود.' : '',
			$slug ? '<span class="description">پیوند «' . esc_html( $link ) . '» خودکار می‌آید، اگر برگه‌ای با نامک <code>' . esc_html( $slug ) . '</code> منتشر شده باشد.</span>' : ''
		);
	}
	echo '</td></tr>';
}
