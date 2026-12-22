<?php
/**
 * بازیابی حساب مشتری.
 *
 * مشتری‌ای که ایمیل هم در حسابش دارد، خودش با کد ایمیل وارد می‌شود و شماره را عوض می‌کند (inc/change.php).
 * کسی که هیچ راهی ندارد با فروشگاه تماس می‌گیرد؛ مدیر کل بعد از احراز هویت، شماره‌ی تازه را در صفحه‌ی همان کاربر می‌نویسد.
 * مدیر وارد حساب مشتری نمی‌شود: ورود باز هم با کدی است که به شماره‌ی تازه می‌رود.
 */

defined( 'ABSPATH' ) || exit;

function cnl_can_recover( WP_User $user ): bool {
	return current_user_can( 'manage_options' ) && get_current_user_id() !== $user->ID && ! cnl_is_staff( $user );
}

add_action( 'edit_user_profile', function ( WP_User $user ) {
	if ( ! cnl_can_recover( $user ) ) {
		return;
	}
	$phone = cnl_phone_of( $user->ID );
	?>
	<h2>بازیابی حساب مشتری</h2>
	<p>فقط وقتی مشتری به شماره و ایمیل قبلی دسترسی ندارد. اول هویت او را با اطلاعات سفارش‌های قبلی و تماس مستقیم بررسی کنید. به شماره و ایمیل قبلی خبر داده می‌شود، همه‌ی دستگاه‌ها از حساب بیرون می‌روند و کار در گزارش امنیت ثبت می‌شود.</p>
	<table class="form-table" role="presentation">
		<tr><th><label for="cnl_new_phone">شماره‌ی ورود تازه</label></th><td><input type="tel" name="cnl_new_phone" id="cnl_new_phone" dir="ltr" class="regular-text" autocomplete="off"><p class="description">شماره‌ی فعلی: <bdi dir="ltr"><?php echo esc_html( $phone ? cnl_mask( 'phone', $phone ) : 'ندارد' ); ?></bdi></p></td></tr>
		<tr><th><label for="cnl_new_phone2">تکرار شماره</label></th><td><input type="tel" name="cnl_new_phone2" id="cnl_new_phone2" dir="ltr" class="regular-text" autocomplete="off"></td></tr>
		<tr><th><label for="cnl_reason">چطور هویت مشتری را بررسی کردید؟</label></th><td><input type="text" name="cnl_reason" id="cnl_reason" class="regular-text" maxlength="150" autocomplete="off"></td></tr>
		<tr><th><label for="cnl_reauth"><?php echo apply_filters( 'cnl_reauth_uses_code', false ) ? 'کد ۶ رقمی برنامه‌ی کدساز خودتان' : 'رمز پیشخوان خودتان'; ?></label></th><td><input type="password" name="cnl_reauth" id="cnl_reauth" dir="ltr" class="regular-text" autocomplete="off"></td></tr>
	</table>
	<?php
} );

// user-edit.php پیش از این قلاب، nonce همین فرم را بررسی کرده است.
add_action( 'user_profile_update_errors', function ( WP_Error $errors, $update, $data ) {
	// phpcs:disable WordPress.Security.NonceVerification
	$read = fn( $key ) => is_string( $_POST[ $key ] ?? null ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	// phpcs:enable
	$raw  = $read( 'cnl_new_phone' );
	$user = $update && '' !== $raw ? get_user_by( 'id', $data->ID ?? 0 ) : null;
	if ( ! $user || ! cnl_can_recover( $user ) ) {
		return;
	}
	$phone  = cnl_phone( $raw );
	$reason = $read( 'cnl_reason' );
	if ( ! $phone || $phone !== cnl_phone( $read( 'cnl_new_phone2' ) ) ) {
		$errors->add( 'cnl_new_phone', 'شماره‌ی تازه درست نیست یا با تکرارش یکی نیست. شماره عوض نشد.' );
	}
	if ( mb_strlen( $reason ) < 5 ) {
		$errors->add( 'cnl_reason', 'بنویسید هویت مشتری را چطور بررسی کردید. شماره عوض نشد.' );
	}
	if ( $errors->has_errors() ) {
		return;
	}
	// مدیر دوباره ثابت می‌کند خودش است؛ وگرنه هر کس پشت پیشخوان باز بنشیند حساب مشتری را می‌گیرد.
	$proof = is_string( $_POST['cnl_reauth'] ?? null ) ? wp_unslash( $_POST['cnl_reauth'] ) : ''; // phpcs:ignore WordPress.Security
	$tries = cnl_hit( 'reauth' . get_current_user_id(), array( HOUR_IN_SECONDS => 5 ) );
	if ( $tries || '' === $proof || ! apply_filters( 'cnl_reauth_ok', wp_check_password( $proof, wp_get_current_user()->user_pass, get_current_user_id() ), $proof ) ) {
		do_action( 'classicnav_audit', 'recover_denied', array( 'user' => $user->ID ) );
		$errors->add( 'cnl_reauth', $tries ? 'تلاش زیاد بود. یک ساعت بعد دوباره امتحان کنید. شماره عوض نشد.' : 'کد یا رمز خودتان درست نبود. شماره عوض نشد.' );
		return;
	}
	$old = cnl_phone_of( $user->ID );
	if ( ! cnl_claim_phone( $user->ID, $phone ) ) {
		$errors->add( 'cnl_new_phone', 'این شماره به حساب دیگری وصل است. شماره عوض نشد.' );
		return;
	}
	WP_Session_Tokens::get_instance( $user->ID )->destroy_all();
	delete_user_meta( $user->ID, CNL_CHANGE );
	$told = cnl_tell_owner( $user, 'phone', $old, $phone );
	do_action( 'classicnav_audit', 'phone_recovered', array(
		'user' => $user->ID,
		'note' => $reason . ' | خبر به صاحب حساب: ' . ( $told ? implode( '، ', $told ) : 'فرستاده نشد' ),
	) );
}, 99, 3 );
