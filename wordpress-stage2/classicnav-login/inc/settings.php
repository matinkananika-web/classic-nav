<?php
/**
 * تنظیمات: ووکامرس › ورود با کد
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_submenu_page( 'woocommerce', 'ورود با کد', 'ورود با کد', 'manage_woocommerce', 'cnl-settings', 'cnl_settings_page' );
}, 60 );

add_action( 'admin_init', function () {
	register_setting( 'cnl', CNL_OPTION, array(
		'type'              => 'array',
		'sanitize_callback' => function ( $in ) {
			$in  = is_array( $in ) ? $in : array();
			$old = cnl_settings();
			$out = array();
			foreach ( array( 'api_key', 'username', 'sender', 'template', 'param' ) as $k ) {
				$out[ $k ] = sanitize_text_field( $in[ $k ] ?? '' );
			}
			$out['provider'] = in_array( $in['provider'] ?? '', array( 'kavenegar', 'ippanel', 'melipayamak' ), true ) ? $in['provider'] : '';
			// رمز خالی یعنی «همان قبلی».
			$out['password'] = '' !== ( $in['password'] ?? '' ) ? (string) $in['password'] : $old['password'];
			$out['email']    = empty( $in['email'] ) ? 'no' : 'yes';
			return $out;
		},
	) );
} );

// پیامک آزمایشی از صفحه‌ی تنظیمات.
add_action( 'admin_post_cnl_test', function () {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'دسترسی ندارید.' );
	}
	check_admin_referer( 'cnl_test' );
	$phone  = cnl_phone( sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ) );
	$result = $phone ? cnl_send_sms( $phone, (string) random_int( 100000, 999999 ) ) : new WP_Error( 'phone', 'شماره معتبر نیست.' );
	$notice = is_wp_error( $result ) ? 'fail:' . $result->get_error_message() : 'ok';
	wp_safe_redirect( add_query_arg( 'cnl_test', rawurlencode( $notice ), admin_url( 'admin.php?page=cnl-settings' ) ) );
	exit;
} );

function cnl_settings_page(): void {
	$s    = cnl_settings();
	$name = CNL_OPTION;
	$test = isset( $_GET['cnl_test'] ) ? sanitize_text_field( wp_unslash( $_GET['cnl_test'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	?>
	<div class="wrap" dir="rtl">
		<h1>ورود با کد</h1>
		<p>مشتری‌ها با شماره‌ی موبایل یا ایمیل و یک کد ۶ رقمی وارد می‌شوند. اگر حسابی نداشته باشند، همان لحظه ساخته می‌شود.</p>
		<?php if ( 'ok' === $test ) : ?>
			<div class="notice notice-success"><p>پیامک آزمایشی فرستاده شد. گوشی را نگاه کنید.</p></div>
		<?php elseif ( $test ) : ?>
			<div class="notice notice-error"><p>پیامک فرستاده نشد: <?php echo esc_html( substr( $test, 5 ) ); ?></p></div>
		<?php endif; ?>

		<form method="post" action="options.php">
			<?php settings_fields( 'cnl' ); ?>
			<table class="form-table" role="presentation">
				<tr><th scope="row">ورود با ایمیل</th><td><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[email]" value="1" <?php checked( 'yes', $s['email'] ); ?>> فعال</label>
					<p class="description">کد با ایمیل سایت فرستاده می‌شود. برای رسیدن مطمئن ایمیل‌ها، یک افزونه‌ی SMTP (مثل WP Mail SMTP) با ایمیل هاست راه بیندازید.</p></td></tr>
				<tr><th scope="row"><label for="cnl-provider">پنل پیامک</label></th><td>
					<select id="cnl-provider" name="<?php echo esc_attr( $name ); ?>[provider]">
						<option value="">— ورود با شماره خاموش —</option>
						<option value="kavenegar" <?php selected( 'kavenegar', $s['provider'] ); ?>>کاوه‌نگار</option>
						<option value="ippanel" <?php selected( 'ippanel', $s['provider'] ); ?>>آی‌پی‌پنل (فراز اس‌ام‌اس)</option>
						<option value="melipayamak" <?php selected( 'melipayamak', $s['provider'] ); ?>>ملی‌پیامک</option>
					</select></td></tr>
				<tr data-for="kavenegar ippanel"><th scope="row"><label for="cnl-key">کلید API</label></th><td><input id="cnl-key" class="regular-text" dir="ltr" name="<?php echo esc_attr( $name ); ?>[api_key]" value="<?php echo esc_attr( $s['api_key'] ); ?>" autocomplete="off"></td></tr>
				<tr data-for="melipayamak"><th scope="row"><label for="cnl-user">نام کاربری پنل</label></th><td><input id="cnl-user" class="regular-text" dir="ltr" name="<?php echo esc_attr( $name ); ?>[username]" value="<?php echo esc_attr( $s['username'] ); ?>" autocomplete="off"></td></tr>
				<tr data-for="melipayamak"><th scope="row"><label for="cnl-pass">رمز پنل (یا کلید API)</label></th><td><input id="cnl-pass" type="password" class="regular-text" dir="ltr" name="<?php echo esc_attr( $name ); ?>[password]" value="" placeholder="<?php echo $s['password'] ? '•••••••• (ذخیره شده)' : ''; ?>" autocomplete="new-password"></td></tr>
				<tr data-for="ippanel"><th scope="row"><label for="cnl-sender">شماره‌ی خط فرستنده</label></th><td><input id="cnl-sender" class="regular-text" dir="ltr" name="<?php echo esc_attr( $name ); ?>[sender]" value="<?php echo esc_attr( $s['sender'] ); ?>" placeholder="3000505"></td></tr>
				<tr data-for="kavenegar ippanel melipayamak"><th scope="row"><label for="cnl-template">الگوی پیامک</label></th><td><input id="cnl-template" class="regular-text" dir="ltr" name="<?php echo esc_attr( $name ); ?>[template]" value="<?php echo esc_attr( $s['template'] ); ?>">
					<p class="description">
						کاوه‌نگار: «نام الگو» در بخش اعتبارسنجی، با متنی مثل «کد ورود کلاسیک ناو: %token».<br>
						آی‌پی‌پنل: «کد الگو»، با متنی مثل «کد ورود کلاسیک ناو: %code%».<br>
						ملی‌پیامک: «کد متن» (bodyId) در بخش خدمات اشتراکی، با متنی مثل «کد ورود کلاسیک ناو: {0}».
					</p></td></tr>
				<tr data-for="ippanel"><th scope="row"><label for="cnl-param">نام متغیر در الگو</label></th><td><input id="cnl-param" class="small-text" dir="ltr" name="<?php echo esc_attr( $name ); ?>[param]" value="<?php echo esc_attr( $s['param'] ); ?>"> <span class="description">پیش‌فرض: code</span></td></tr>
			</table>
			<?php submit_button( 'ذخیره' ); ?>
		</form>

		<?php if ( cnl_phone_ready() ) : ?>
			<h2>پیامک آزمایشی</h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="cnl_test"><?php wp_nonce_field( 'cnl_test' ); ?>
				<input name="phone" dir="ltr" placeholder="09123456789" class="regular-text"> <?php submit_button( 'فرستادن کد آزمایشی', 'secondary', 'submit', false ); ?>
			</form>
		<?php endif; ?>
	</div>
	<script>
	(() => {
		const select = document.getElementById('cnl-provider');
		const rows = [...document.querySelectorAll('tr[data-for]')];
		const show = () => rows.forEach(r => { r.hidden = !r.dataset.for.split(' ').includes(select.value); });
		select.addEventListener('change', show); show();
	})();
	</script>
	<?php
}
