<?php
/**
 * صفحه‌ی «حساب من»: فرم ورود با کد به‌جای فرم رمز، و شماره‌ی موبایل در اطلاعات حساب.
 */

defined( 'ABSPATH' ) || exit;

// فرم ورود و ثبت‌نام ووکامرس با فرم ورود با کد عوض می‌شود.
add_filter( 'wc_get_template', function ( $template, $name ) {
	if ( 'myaccount/form-login.php' === $name && ( cnl_phone_ready() || cnl_email_ready() ) ) {
		return __DIR__ . '/../templates/form-login.php';
	}
	return $template;
}, 10, 2 );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
		return;
	}
	$url = plugins_url( 'assets/', __DIR__ . '/../classicnav-login.php' );
	wp_enqueue_style( 'cnl', $url . 'login.css', array(), CNL_VERSION );
	if ( ! is_user_logged_in() ) {
		wp_enqueue_style( 'cnl-otp', $url . 'otp.css', array(), CNL_VERSION );
		wp_enqueue_script( 'cnl-otp', $url . 'otp.js', array(), CNL_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_enqueue_script( 'cnl', $url . 'login.js', array( 'cnl-otp' ), CNL_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_localize_script( 'cnl', 'CNL', array(
			'ajax'  => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'cnl' ),
		) );
	}
}, 30 ); // بعد از سبک قالب، تا ترتیب سبک‌ها همان سایت اصلی باشد.

// فهرست کنار پنل: «دانلودها» برای فروشگاه سکه لازم نیست.
add_filter( 'woocommerce_account_menu_items', function ( $items ) {
	unset( $items['downloads'] );
	$labels = array(
		'dashboard'       => 'پیشخوان',
		'orders'          => 'سفارش‌های من',
		'edit-address'    => 'آدرس‌ها',
		'edit-account'    => 'اطلاعات حساب',
		'customer-logout' => 'خروج',
	);
	foreach ( $labels as $key => $label ) {
		if ( isset( $items[ $key ] ) ) {
			$items[ $key ] = $label;
		}
	}
	return $items;
}, 20 );

// بعد از اولین ورود: خوش‌آمد و درخواست نام.
add_action( 'woocommerce_before_edit_account_form', function () {
	if ( isset( $_GET['welcome'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		echo '<p class="cnl-welcome">خوش آمدید! نام و نام خانوادگی‌تان را بنویسید تا سفارش‌ها به نام شما ثبت شود.</p>';
	}
} );

// شماره‌ی موبایل در «اطلاعات حساب».
add_action( 'woocommerce_edit_account_form_start', function () {
	$user  = wp_get_current_user();
	$phone = get_user_meta( $user->ID, CNL_PHONE_META, true );
	?>
	<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
		<label for="cnl_phone">شماره‌ی موبایل</label>
		<input type="tel" class="woocommerce-Input input-text" name="cnl_phone" id="cnl_phone" dir="ltr" inputmode="tel" autocomplete="tel" value="<?php echo esc_attr( $phone ? cnl_local( $phone ) : '' ); ?>">
	</p>
	<?php
} );

// کسی که با شماره ثبت‌نام کرده، مجبور به وارد کردن ایمیل نیست.
add_filter( 'woocommerce_save_account_details_required_fields', function ( $fields ) {
	if ( get_user_meta( get_current_user_id(), CNL_PHONE_META, true ) ) {
		unset( $fields['account_email'] );
	}
	unset( $fields['account_display_name'] );
	return $fields;
} );

add_action( 'woocommerce_save_account_details_errors', function ( WP_Error $errors, $user ) {
	$raw = sanitize_text_field( wp_unslash( $_POST['cnl_phone'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( '' === $raw ) {
		if ( empty( $user->user_email ) && ! get_user_meta( $user->ID, CNL_PHONE_META, true ) ) {
			$errors->add( 'cnl_phone', 'شماره‌ی موبایل یا ایمیل لازم است.' );
		}
		return;
	}
	$phone = cnl_phone( $raw );
	if ( ! $phone ) {
		$errors->add( 'cnl_phone', 'شماره‌ی موبایل درست نیست.' );
		return;
	}
	$taken = get_users( array( 'meta_key' => CNL_PHONE_META, 'meta_value' => $phone, 'exclude' => array( $user->ID ), 'number' => 1, 'fields' => 'ID' ) ); // phpcs:ignore
	if ( $taken ) {
		$errors->add( 'cnl_phone', 'این شماره به حساب دیگری وصل است.' );
	}
}, 10, 2 );

add_action( 'woocommerce_save_account_details', function ( $user_id ) {
	$phone = cnl_phone( sanitize_text_field( wp_unslash( $_POST['cnl_phone'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! $phone ) {
		return;
	}
	$old = get_user_meta( $user_id, CNL_PHONE_META, true );
	update_user_meta( $user_id, CNL_PHONE_META, $phone );
	if ( ! get_user_meta( $user_id, 'billing_phone', true ) || $old !== $phone ) {
		update_user_meta( $user_id, 'billing_phone', cnl_local( $phone ) );
	}
} );

// نام نمایشی از نام و نام خانوادگی ساخته می‌شود.
add_action( 'woocommerce_save_account_details', function ( $user_id ) {
	$u = get_userdata( $user_id );
	$n = trim( $u->first_name . ' ' . $u->last_name );
	if ( $n && $u->display_name !== $n ) {
		wp_update_user( array( 'ID' => $user_id, 'display_name' => $n ) );
	}
}, 20 );
