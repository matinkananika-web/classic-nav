<?php
/**
 * فرستادن کد با پنل پیامک. هر سه پنل با «الگو» (قالب تأییدشده) کار می‌کنند،
 * چون پیامک کد ورود در ایران فقط از راه الگو بی‌وقفه می‌رسد.
 */

defined( 'ABSPATH' ) || exit;

/** @return true|WP_Error */
function cnl_send_sms( string $phone, string $code, ?array $s = null ) {
	$s     = $s ?? cnl_settings();
	$local = cnl_local( $phone );
	$args  = array( 'timeout' => 15 );

	switch ( $s['provider'] ) {
		case 'kavenegar':
			// https://api.kavenegar.com/v1/{API-KEY}/verify/lookup.json
			// با POST، تا کد و شماره در نشانی و گزارش سرورهای میان راه نماند.
			$r    = wp_remote_post( 'https://api.kavenegar.com/v1/' . rawurlencode( $s['api_key'] ) . '/verify/lookup.json', $args + array(
				'body' => array(
					'receptor' => $local,
					'token'    => $code,
					'template' => $s['template'],
				),
			) );
			$data = is_wp_error( $r ) ? null : json_decode( wp_remote_retrieve_body( $r ), true );
			$ok   = 200 === (int) ( $data['return']['status'] ?? 0 );
			return $ok ? true : cnl_sms_error( $r, $data['return']['message'] ?? '' );

		case 'ippanel':
			// https://edge.ippanel.com/v1/api/send  (sending_type: pattern)
			$r = wp_remote_post( 'https://edge.ippanel.com/v1/api/send', $args + array(
				'headers' => array( 'Authorization' => $s['api_key'], 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( array(
					'sending_type' => 'pattern',
					'from_number'  => cnl_ippanel_number( $s['sender'] ),
					'code'         => $s['template'],
					'recipients'   => array( $phone ),
					'params'       => array( ( $s['param'] ?: 'code' ) => $code ),
				) ),
			) );
			$http = (int) wp_remote_retrieve_response_code( $r );
			$data = is_wp_error( $r ) ? null : json_decode( wp_remote_retrieve_body( $r ), true );
			$ok   = $http >= 200 && $http < 300 && false !== ( $data['meta']['status'] ?? true );
			return $ok ? true : cnl_sms_error( $r, $data['meta']['message'] ?? '' );

		case 'melipayamak':
			// https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber  (خدمات اشتراکی / الگو)
			$r    = wp_remote_post( 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber', $args + array(
				'body' => array(
					'username' => $s['username'],
					'password' => $s['password'],
					'text'     => $code,
					'to'       => $local,
					'bodyId'   => $s['template'],
				),
			) );
			$data = is_wp_error( $r ) ? null : json_decode( wp_remote_retrieve_body( $r ), true );
			// موفق: شناسه‌ی پیامک (عددی بلند)؛ ناموفق: کد خطای کوتاه.
			$ok   = strlen( (string) ( $data['Value'] ?? '' ) ) > 15;
			return $ok ? true : cnl_sms_error( $r, (string) ( $data['StrRetStatus'] ?? $data['Value'] ?? '' ) );
	}
	return new WP_Error( 'sms', 'پنل پیامک انتخاب نشده.' );
}

/** خبر تغییر شماره به شماره‌ی قبلی. الگوی جدا می‌خواهد؛ متغیرش چهار رقم آخر شماره‌ی تازه است. */
function cnl_send_notice_sms( string $phone, string $last4 ) {
	$s = cnl_settings();
	if ( ! cnl_phone_ready() || '' === $s['notify_template'] ) {
		return new WP_Error( 'sms', 'notify template is empty' );
	}
	$s['template'] = $s['notify_template'];
	return cnl_send_sms( $phone, $last4, $s );
}

function cnl_ippanel_number( string $number ): string {
	$n = preg_replace( '/\D/', '', $number );
	if ( str_starts_with( $n, '98' ) ) {
		return '+' . $n;
	}
	return '+98' . ltrim( $n, '0' );
}

function cnl_sms_error( $response, string $message ): WP_Error {
	if ( is_wp_error( $response ) ) {
		return $response;
	}
	$http = wp_remote_retrieve_response_code( $response );
	return new WP_Error( 'sms', trim( "HTTP $http $message" ) );
}
