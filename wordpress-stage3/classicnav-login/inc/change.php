<?php
/**
 * عوض کردن شماره‌ی موبایل یا ایمیل ورود.
 *
 * مشتری مثل قبل فرم «اطلاعات حساب» را ذخیره می‌کند. اگر شماره یا ایمیل فرق کرده باشد، چیزی عوض نمی‌شود تا دو کد درست وارد شود:
 * اول کدی که به شماره یا ایمیل فعلی می‌رود (احراز دوباره‌ی صاحب حساب)، بعد کدی که به شماره یا ایمیل تازه می‌رود.
 */

defined( 'ABSPATH' ) || exit;

const CNL_CHANGE     = '_cnl_change';
const CNL_CHANGE_TTL = 1200; // مهلت کل کار: ۲۰ دقیقه.

/* ---- کاری که در جریان است: queue فهرست [نوع، مقدار تازه]، step مرحله ---- */

function cnl_change_get( int $user_id ): ?array {
	$c = get_user_meta( $user_id, CNL_CHANGE, true );
	if ( ! is_array( $c ) || empty( $c['queue'] ) || $c['until'] < time() || ! hash_equals( $c['session'], cnl_hide( wp_get_session_token() ) ) ) {
		return null;
	}
	return $c;
}

/** راه‌هایی که با آن‌ها می‌شود فهمید صاحب حساب خودش است: [نوع => مقدار فعلی]. */
function cnl_contacts( WP_User $user ): array {
	$phone = cnl_phone_of( $user->ID );
	return array_filter( array(
		'phone' => cnl_phone_ready() ? $phone : '',
		'email' => cnl_email_ready() ? $user->user_email : '',
	) );
}

function cnl_mask( string $type, string $value ): string {
	if ( 'phone' === $type ) {
		return substr( cnl_local( $value ), 0, 4 ) . '***' . substr( $value, -4 );
	}
	[ $name, $host ] = explode( '@', $value, 2 );
	return substr( $name, 0, 2 ) . '***@' . $host;
}

function cnl_label( string $type ): string {
	return 'phone' === $type ? 'شماره‌ی موبایل' : 'ایمیل';
}

/* ---- شروع از فرم «اطلاعات حساب» ---- */

/** تغییرهای خواسته‌شده در همین درخواست. */
function cnl_wanted( ?array $set = null ): array {
	static $wanted = array();
	return $wanted = $set ?? $wanted;
}

add_action( 'woocommerce_save_account_details_errors', function ( WP_Error $errors, $data ) {
	$user  = get_user_by( 'id', $data->ID );
	$queue = array();

	$raw   = isset( $_POST['cnl_phone'] ) && is_string( $_POST['cnl_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['cnl_phone'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$phone = cnl_phone( $raw );
	if ( '' !== $raw && ! $phone ) {
		$errors->add( 'cnl_phone', 'شماره‌ی موبایل درست نیست.' );
	} elseif ( $phone && $phone !== cnl_phone_of( $user->ID ) ) {
		$queue[] = array( 'phone', $phone );
		if ( ! cnl_phone_ready() ) {
			$errors->add( 'cnl_phone', 'فعلاً نمی‌شود شماره را تأیید کرد. شماره عوض نشد.' );
		}
	}

	$email = strtolower( (string) ( $data->user_email ?? '' ) );
	unset( $data->user_email ); // ایمیل از این فرم مستقیم ذخیره نمی‌شود.
	if ( $email && $email !== strtolower( $user->user_email ) ) {
		$queue[] = array( 'email', $email );
		if ( ! cnl_email_ready() ) {
			$errors->add( 'account_email', 'فعلاً نمی‌شود ایمیل را تأیید کرد. ایمیل عوض نشد.' );
		}
	}
	if ( ! $queue || $errors->has_errors() ) {
		return;
	}
	if ( cnl_is_staff( $user ) ) {
		$errors->add( 'cnl_staff', 'شماره و ایمیل کارکنان از این صفحه عوض نمی‌شود. از «شناسنامه» در پیشخوان استفاده کنید.' );
		return;
	}
	if ( ! cnl_contacts( $user ) ) {
		$errors->add( 'cnl_contact', 'حساب شما راه تأییدشده‌ای برای فرستادن کد ندارد. برای تغییر با ما تماس بگیرید.' );
		return;
	}
	cnl_wanted( $queue );
}, 10, 2 );

add_action( 'woocommerce_save_account_details', function ( $user_id ) {
	$queue = cnl_wanted();
	if ( ! $queue ) {
		return;
	}
	update_user_meta( $user_id, CNL_CHANGE, array(
		'queue'   => $queue,
		'step'    => 'owner',
		'until'   => time() + CNL_CHANGE_TTL,
		'session' => cnl_hide( wp_get_session_token() ),
	) );
	wp_safe_redirect( add_query_arg( 'verify', '1', wc_get_account_endpoint_url( 'edit-account' ) ) );
	exit;
}, 30 );

/** آیا همین تغییر ایمیل با کد تأیید شده است؟ */
function cnl_email_allowed( ?bool $set = null ): bool {
	static $ok = false;
	return $ok = $set ?? $ok;
}

/** هیچ راه دیگری (REST یا فرم افزونه‌ی دیگر) هم ایمیل مشتری را بی‌تأیید عوض نمی‌کند؛ چون با ایمیل می‌شود وارد حساب شد. */
add_filter( 'wp_pre_insert_user_data', function ( $data, $update, $user_id ) {
	if ( ! $update || cnl_email_allowed() || get_current_user_id() !== (int) $user_id ) {
		return $data;
	}
	$user = get_user_by( 'id', $user_id );
	if ( $user && ! cnl_is_staff( $user ) && isset( $data['user_email'] ) && $data['user_email'] !== $user->user_email ) {
		$data['user_email'] = $user->user_email;
	}
	return $data;
}, 99, 3 );

/* ---- صفحه‌ی تأیید: همان کارت ورود ---- */

function cnl_change_view(): ?array {
	return isset( $_GET['verify'] ) && is_user_logged_in() ? cnl_change_get( get_current_user_id() ) : null; // phpcs:ignore WordPress.Security.NonceVerification
}

add_filter( 'wc_get_template', function ( $template, $name ) {
	return 'myaccount/form-edit-account.php' === $name && cnl_change_view() ? __DIR__ . '/../templates/form-change.php' : $template;
}, 10, 2 );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! function_exists( 'is_account_page' ) || ! is_account_page() || ! cnl_change_view() ) {
		return;
	}
	$url = plugins_url( 'assets/', __DIR__ . '/../classicnav-login.php' );
	wp_enqueue_style( 'cnl-otp', $url . 'otp.css', array(), CNL_VERSION );
	wp_enqueue_script( 'cnl-otp', $url . 'otp.js', array(), CNL_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_enqueue_script( 'cnl-change', $url . 'change.js', array( 'cnl-otp' ), CNL_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_localize_script( 'cnl-change', 'CNL', array(
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'cnl_change' ),
	) );
}, 30 );

/** کد مرحله‌ی فعلی را می‌فرستد. */
function cnl_change_send( WP_User $user, array $change, string $via = '' ) {
	if ( 'owner' === $change['step'] ) {
		$contacts = cnl_contacts( $user );
		$type     = isset( $contacts[ $via ] ) ? $via : (string) array_key_first( $contacts );
		if ( ! $type ) {
			return new WP_Error( 'contact', 'راهی برای فرستادن کد نیست.' );
		}
		$sent = cnl_issue_code( 'owner', $type, $contacts[ $type ], $user->ID );
		$to   = cnl_mask( $type, $contacts[ $type ] );
	} else {
		[ $type, $value ] = $change['queue'][0];
		$sent             = cnl_issue_code( 'new', $type, $value, $user->ID );
		$to               = 'phone' === $type ? cnl_local( $value ) : $value;
	}
	return is_wp_error( $sent ) ? $sent : array( 'to' => $to, 'wait' => CNL_RESEND, 'step' => $change['step'], 'label' => cnl_label( $change['queue'][0][0] ) );
}

add_action( 'wp_ajax_cnl_change', function () {
	check_ajax_referer( 'cnl_change', 'nonce' );
	$user   = wp_get_current_user();
	$change = cnl_change_get( $user->ID );
	$back   = wc_get_account_endpoint_url( 'edit-account' );
	$op     = sanitize_key( $_POST['op'] ?? '' );
	$via    = sanitize_key( $_POST['method'] ?? '' );
	if ( 'cancel' === $op ) {
		delete_user_meta( $user->ID, CNL_CHANGE );
		wp_send_json_success( array( 'redirect' => $back ) );
	}
	if ( ! $change || cnl_is_staff( $user ) ) {
		wp_send_json_error( array( 'message' => 'مهلت این تغییر تمام شد. از «اطلاعات حساب» دوباره شروع کنید.' ), 400 );
	}

	if ( 'send' === $op ) {
		$sent = cnl_change_send( $user, $change, $via );
		is_wp_error( $sent ) ? cnl_fail( $sent ) : wp_send_json_success( $sent );
	}
	if ( 'verify' !== $op ) {
		wp_send_json_error( array( 'message' => 'درخواست نامعتبر است.' ), 400 );
	}

	if ( 'owner' === $change['step'] ) {
		$contacts = cnl_contacts( $user );
		if ( ! isset( $contacts[ $via ] ) ) {
			wp_send_json_error( array( 'message' => 'درخواست نامعتبر است.' ), 400 );
		}
		$used = cnl_use_code( 'owner', $via, $contacts[ $via ], cnl_posted_code(), $user->ID );
		if ( is_wp_error( $used ) ) {
			cnl_fail( $used );
		}
		$change['step'] = 'new';
	} else {
		[ $type, $value ] = $change['queue'][0];
		$used             = cnl_use_code( 'new', $type, $value, cnl_posted_code(), $user->ID );
		if ( is_wp_error( $used ) ) {
			cnl_fail( $used );
		}
		$done = cnl_change_apply( $user, $type, $value );
		if ( is_wp_error( $done ) ) {
			delete_user_meta( $user->ID, CNL_CHANGE );
			cnl_fail( $done );
		}
		array_shift( $change['queue'] );
	}

	if ( ! $change['queue'] ) {
		delete_user_meta( $user->ID, CNL_CHANGE );
		wc_add_notice( 'اطلاعات ورود شما عوض شد.' );
		wp_send_json_success( array( 'redirect' => $back ) );
	}
	update_user_meta( $user->ID, CNL_CHANGE, $change );
	$sent = cnl_change_send( $user, $change );
	// اگر کد دوم فرستاده نشد، مرحله عوض شده و با «فرستادن دوباره» می‌شود ادامه داد.
	wp_send_json_success( is_wp_error( $sent )
		? array( 'step' => 'new', 'to' => '', 'label' => cnl_label( $change['queue'][0][0] ), 'problem' => $sent->get_error_message(), 'wait' => (int) ( $sent->get_error_data()['wait'] ?? 0 ) )
		: $sent );
} );

/** تغییر تأییدشده را ثبت می‌کند، به راه قبلی خبر می‌دهد و دستگاه‌های دیگر را بیرون می‌کند. */
function cnl_change_apply( WP_User $user, string $type, string $value ) {
	$old = 'phone' === $type ? cnl_phone_of( $user->ID ) : $user->user_email;
	if ( 'phone' === $type ) {
		if ( ! cnl_claim_phone( $user->ID, $value ) ) {
			return new WP_Error( 'taken', 'این شماره به حساب دیگری وصل است. شماره‌ی قبلی شما سر جایش ماند.', array( 'status' => 409 ) );
		}
	} else {
		cnl_email_allowed( true );
		add_filter( 'send_email_change_email', '__return_false' ); // خبر خودمان پایین‌تر می‌رود.
		$saved = wp_update_user( array( 'ID' => $user->ID, 'user_email' => $value ) );
		cnl_email_allowed( false );
		if ( is_wp_error( $saved ) ) {
			return new WP_Error( 'taken', 'این ایمیل به حساب دیگری وصل است. ایمیل قبلی شما سر جایش ماند.', array( 'status' => 409 ) );
		}
		update_user_meta( $user->ID, 'billing_email', $value );
	}
	wp_destroy_other_sessions();
	$told = cnl_tell_owner( $user, $type, $old, $value );
	do_action( 'classicnav_audit', $type . '_changed', array( 'user' => $user->ID, 'note' => 'خبر به صاحب حساب: ' . ( $told ? implode( '، ', $told ) : 'فرستاده نشد' ) ) );
	return true;
}

/** @return string[] راه‌هایی که خبر از آن‌ها رفت. */
function cnl_tell_owner( WP_User $user, string $type, string $old, string $new ): array {
	$told  = array();
	$email = 'email' === $type ? $old : $user->user_email;
	if ( $email ) {
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$body = '<div dir="rtl" style="font-family:Tahoma,sans-serif;font-size:15px;line-height:2"><p>' . esc_html( cnl_label( $type ) ) . ' ورود حساب شما در ' . esc_html( $site ) . ' عوض شد.</p><p>' . esc_html( cnl_label( $type ) ) . ' تازه: <bdi dir="ltr">' . esc_html( cnl_mask( $type, $new ) ) . '</bdi></p><p>اگر کار شما نبود، فوری با ما تماس بگیرید.</p></div>';
		if ( wp_mail( $email, cnl_label( $type ) . ' حساب شما در ' . $site . ' عوض شد', $body, array( 'Content-Type: text/html; charset=UTF-8' ) ) ) {
			$told[] = 'ایمیل';
		}
	}
	if ( 'phone' === $type && $old ) {
		$sent = cnl_send_notice_sms( $old, substr( $new, -4 ) );
		if ( true === $sent ) {
			$told[] = 'پیامک به شماره‌ی قبلی';
		} else {
			cnl_log( 'Phone change notice not sent: ' . $sent->get_error_message() );
		}
	}
	return $told;
}
