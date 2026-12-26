<?php
/**
 * قالب عنوان و توضیح گوگل، برای صفحه‌هایی که مدیر برایشان متن اختصاصی ننوشته است.
 *
 * نشانه‌ها مثل {نام} یا {سال} از اطلاعات واقعی همان کالا پر می‌شوند. تکه‌ای که داخل [ ] است، اگر یکی از نشانه‌هایش خالی باشد، نوشته
 * نمی‌شود؛ پس جای خالی، حدس یا نشانه‌ی پرنشده در گوگل دیده نمی‌شود.
 */

defined( 'ABSPATH' ) || exit;

const CNS_SEO_OPTION = 'cns_seo';

/** [کلید => نام، متن پیش‌فرض، نشانه‌ها] */
function cns_seo_templates(): array {
	$item = array( 'نام', 'سال', 'سریال', 'دوره', 'پادشاه', 'کشور', 'جنس', 'دسته', 'کد' );
	return array(
		'product_title' => array( 'عنوان کالا', '{نام}[، {سال}][، سریال {سریال}]', $item ),
		'product_text'  => array( 'توضیح کالایی که توضیح کوتاه دارد', '{توضیح کوتاه}[. {مشخصات}.]', array_merge( $item, array( 'توضیح کوتاه', 'مشخصات' ) ) ),
		'product_bare'  => array( 'توضیح کالایی که توضیح کوتاه ندارد', '{نام}[؛ {مشخصات}]. عکس و مشخصات همین قطعه در کلاسیک ناو.', array_merge( $item, array( 'مشخصات' ) ) ),
		'term_title'    => array( 'عنوان دسته', '{نام}[، {دسته‌ی مادر}]', array( 'نام', 'دسته‌ی مادر' ) ),
		'term_text'     => array( 'توضیح دسته‌ای که توضیح ندارد', '{نام}[ از {دوره‌ها}] در ویترین کلاسیک ناو، همراه با عکس، مشخصات و قیمت هر نمونه.', array( 'نام', 'دسته‌ی مادر', 'دوره‌ها' ) ),
	);
}

function cns_seo_options(): array {
	return (array) get_option( CNS_SEO_OPTION, array() ) + array( 'templates' => array(), 'footer' => 'yes', 'google' => array() );
}

function cns_seo_template( string $key ): string {
	$own = trim( (string) ( cns_seo_options()['templates'][ $key ] ?? '' ) );
	return '' !== $own ? $own : cns_seo_templates()[ $key ][1];
}

/**
 * @param array $words [نشانه => مقدار واقعی]
 * @param int   $max   تکه‌ی اختیاری‌ای که متن را از این درازتر کند نوشته نمی‌شود.
 * @param bool  $once  تکه‌ای که مقدارش (سال یا سریال) از قبل در متن هست، تکرار نمی‌شود.
 */
function cns_seo_fill( string $template, array $words, int $max = 0, bool $once = false ): string {
	$plain = fn( $text ) => preg_replace( '/[^\p{L}\p{N}]+/u', '', cns_en_digits( $text ) );
	$out   = '';
	foreach ( preg_split( '/(\[[^\[\]]*\])/u', $template, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY ) as $part ) {
		$option = '[' === $part[0] && str_ends_with( $part, ']' );
		$part   = $option ? mb_substr( $part, 1, -1 ) : $part;
		$skip   = false;
		$part   = preg_replace_callback( '/\{([^{}]+)\}/u', function ( $m ) use ( $words, $once, $plain, $out, &$skip ) {
			$value = trim( (string) ( $words[ $m[1] ] ?? '' ) );
			$known = 'سال' === $m[1] ? ( preg_match( '/\d{2,}/', cns_en_digits( $value ), $n ) ? $n[0] : '' ) : $plain( $value );
			$skip  = $skip || '' === $value || ( $once && ( '' === $known || str_contains( $plain( $out ), $known ) ) );
			return $value;
		}, $part );
		if ( ! $option || ( ! $skip && ( ! $max || mb_strlen( $out . $part ) < $max ) ) ) {
			$out .= $part;
		}
	}
	return trim( preg_replace( array( '/\s+/u', '/\.(\s*\.)+/u' ), array( ' ', '.' ), $out ) );
}
