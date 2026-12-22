<?php
/**
 * تنظیمات: ووکامرس › ورود با کد
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_submenu_page( 'woocommerce', 'ورود با کد', 'ورود با کد', 'manage_options', 'cnl-settings', 'cnl_settings_page' );
}, 60 );

add_action( 'admin_init', function () {
	register_setting( 'cnl', CNL_OPTION, array(
		'type'              => 'array',
		'sanitize_callback' => function ( $in ) {
			if ( cnl_saving() ) {
				return $in; // از cnl_save() آمده و قبلاً بررسی شده است.
			}
			$in  = is_array( $in ) ? $in : array();
			$old = cnl_settings();
			$out = array( 'mp' => $old['mp'] );
			foreach ( array( 'username', 'sender', 'template', 'param', 'notify_template' ) as $k ) {
				$out[ $k ] = sanitize_text_field( $in[ $k ] ?? $old[ $k ] );
			}
			$out['provider'] = in_array( $in['provider'] ?? '', array( 'kavenegar', 'ippanel', 'melipayamak' ), true ) ? $in['provider'] : '';
			// رمز و کلید در صفحه نشان داده نمی‌شوند؛ خالی یعنی «همان قبلی».
			$out['password']  = cnl_reseal( 'password', '' !== ( $in['password'] ?? '' ) ? cnl_open( (string) $in['password'] ) : $old['password'] );
			$out['api_key']   = cnl_reseal( 'api_key', '' !== ( $in['api_key'] ?? '' ) ? cnl_open( sanitize_text_field( $in['api_key'] ) ) : $old['api_key'] );
			$out['ip_hourly'] = max( 5, absint( $in['ip_hourly'] ?? $old['ip_hourly'] ) );
			$out['email']    = empty( $in['email'] ) ? 'no' : 'yes';
			return $out;
		},
	) );
} );

/** بخشی از تنظیمات را از کد ذخیره می‌کند؛ بقیه‌ی خانه‌ها دست نمی‌خورند. */
function cnl_save( array $changes ): void {
	$new             = array_merge( cnl_settings(), $changes );
	$new['password'] = cnl_reseal( 'password', $new['password'] );
	$new['api_key']  = cnl_reseal( 'api_key', $new['api_key'] );
	cnl_saving( true );
	update_option( CNL_OPTION, $new );
	cnl_saving( false );
}
function cnl_saving( ?bool $set = null ): bool {
	static $on = false;
	$on = $set ?? $on;
	return $on;
}

// پیامک آزمایشی از صفحه‌ی تنظیمات.
add_action( 'admin_post_cnl_test', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.' );
	}
	check_admin_referer( 'cnl_test' );
	$phone  = cnl_phone( sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ) );
	$result = $phone ? cnl_send_sms( $phone, (string) random_int( 100000, 999999 ) ) : new WP_Error( 'phone', 'شماره معتبر نیست.' );
	set_transient( 'cnl_test_' . get_current_user_id(), is_wp_error( $result ) ? 'fail:' . $result->get_error_message() : 'ok', 60 );
	wp_safe_redirect( admin_url( 'admin.php?page=cnl-settings' ) );
	exit;
} );

function cnl_settings_page(): void {
	$s    = cnl_settings();
	$name = CNL_OPTION;
	$test = (string) get_transient( 'cnl_test_' . get_current_user_id() );
	delete_transient( 'cnl_test_' . get_current_user_id() );
	?>
	<div class="wrap" dir="rtl">
		<h1>ورود با کد</h1>
		<p>مشتری‌ها با شماره‌ی موبایل یا ایمیل و یک کد ۶ رقمی وارد می‌شوند. اگر حسابی نداشته باشند، همان لحظه ساخته می‌شود.</p>
		<?php if ( 'ok' === $test ) : ?>
			<div class="notice notice-success"><p>پیامک آزمایشی فرستاده شد. گوشی را نگاه کنید.</p></div>
		<?php elseif ( $test ) : ?>
			<div class="notice notice-error"><p>پیامک فرستاده نشد: <?php echo esc_html( substr( $test, 5 ) ); ?></p></div>
		<?php endif; ?>

		<?php
		// شماره‌هایی که در نسخه‌ی قبل به چند حساب وصل بوده‌اند؛ تا صاحبش با کد وارد نشود به هیچ حسابی وصل نیست.
		global $wpdb;
		$loose = $wpdb->get_results( $wpdb->prepare( "SELECT m.user_id, m.meta_value FROM {$wpdb->usermeta} m LEFT JOIN " . cnl_table( 'phones' ) . " p ON p.user_id = m.user_id WHERE m.meta_key = %s AND m.meta_value <> '' AND p.user_id IS NULL LIMIT 50", CNL_PHONE_META ) ); // phpcs:ignore WordPress.DB
		if ( $loose ) :
			?>
			<div class="notice notice-warning"><p>این حساب‌ها در نسخه‌ی قبل شماره‌ی مشترک داشتند. شماره به هیچ‌کدام وصل نیست و باید صاحب واقعی آن را روشن کنید:</p><ul>
				<?php foreach ( $loose as $r ) : ?>
					<li><a href="<?php echo esc_url( get_edit_user_link( (int) $r->user_id ) ); ?>"><?php echo esc_html( get_userdata( (int) $r->user_id )->user_login ?? '' ); ?></a> · <bdi dir="ltr"><?php echo esc_html( cnl_mask( 'phone', $r->meta_value ) ); ?></bdi></li>
				<?php endforeach; ?>
			</ul></div>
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
				<tr data-for="kavenegar ippanel"><th scope="row"><label for="cnl-key">کلید API</label></th><td><input id="cnl-key" type="password" class="regular-text" dir="ltr" name="<?php echo esc_attr( $name ); ?>[api_key]" value="" placeholder="<?php echo $s['api_key'] ? '•••••••• (ذخیره شده)' : ''; ?>" autocomplete="new-password"></td></tr>
				<tr data-for="melipayamak"><th scope="row">تنظیمات ملی‌پیامک</th><td><a href="<?php echo esc_url( admin_url( 'admin.php?page=cnl-melipayamak' ) ); ?>">ووکامرس › پیامک ملی‌پیامک</a>
					<p class="description">کلید اتصال، کد پترن‌ها، پیامک آزمایشی و گزارش ارسال در آن صفحه است.</p></td></tr>
				<tr data-for="ippanel"><th scope="row"><label for="cnl-sender">شماره‌ی خط فرستنده</label></th><td><input id="cnl-sender" class="regular-text" dir="ltr" name="<?php echo esc_attr( $name ); ?>[sender]" value="<?php echo esc_attr( $s['sender'] ); ?>" placeholder="3000505"></td></tr>
				<tr data-for="kavenegar ippanel"><th scope="row"><label for="cnl-template">الگوی پیامک</label></th><td><input id="cnl-template" class="regular-text" dir="ltr" name="<?php echo esc_attr( $name ); ?>[template]" value="<?php echo esc_attr( $s['template'] ); ?>">
					<p class="description">
						کاوه‌نگار: «نام الگو» در بخش اعتبارسنجی، با متنی مثل «کد ورود کلاسیک ناو: %token».<br>
						آی‌پی‌پنل: «کد الگو»، با متنی مثل «کد ورود کلاسیک ناو: %code%».
					</p></td></tr>
				<tr data-for="ippanel"><th scope="row"><label for="cnl-param">نام متغیر در الگو</label></th><td><input id="cnl-param" class="small-text" dir="ltr" name="<?php echo esc_attr( $name ); ?>[param]" value="<?php echo esc_attr( $s['param'] ); ?>"> <span class="description">پیش‌فرض: code</span></td></tr>
				<tr data-for="kavenegar ippanel"><th scope="row"><label for="cnl-notify">الگوی خبر تغییر شماره</label></th><td><input id="cnl-notify" class="regular-text" dir="ltr" name="<?php echo esc_attr( $name ); ?>[notify_template]" value="<?php echo esc_attr( $s['notify_template'] ); ?>">
					<p class="description">به شماره‌ی <strong>قبلی</strong> فرستاده می‌شود. متن پیشنهادی: «شماره‌ی ورود حساب شما در کلاسیک ناو به شماره‌ی منتهی به %token تغییر کرد. اگر کار شما نبود، فوری با ما تماس بگیرید.» متغیر را مثل الگوی بالا بنویسید.<?php echo '' === $s['notify_template'] ? '<br><strong>تا این خانه خالی است، مشتری بی‌ایمیل از تغییر شماره با پیامک خبردار نمی‌شود.</strong>' : ''; ?></p></td></tr>
				<tr><th scope="row"><label for="cnl-ip">سقف کد از یک IP در ساعت</label></th><td><input id="cnl-ip" type="number" min="5" class="small-text" dir="ltr" name="<?php echo esc_attr( $name ); ?>[ip_hourly]" value="<?php echo esc_attr( (string) cnl_ip_hourly() ); ?>">
					<p class="description">در اینترنت همراه، چند مشتری یک IP مشترک دارند؛ خیلی کم نگذارید. جدا از این، هر شماره یا ایمیل در ساعت ۵ و در روز ۱۰ کد می‌گیرد.</p></td></tr>
			</table>
			<?php submit_button( 'ذخیره' ); ?>
		</form>

		<?php if ( cnl_phone_ready() && ! cnl_mp_on() ) : ?>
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
