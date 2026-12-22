<?php
/**
 * صفحه‌ی «ووکامرس › پیامک ملی‌پیامک»: اتصال، پترن‌ها، پیامک آزمایشی و گزارش.
 */

defined( 'ABSPATH' ) || exit;

const CNL_MP_PAGE = 'cnl-melipayamak';

add_action( 'admin_menu', function () {
	add_submenu_page( 'woocommerce', 'پیامک ملی‌پیامک', 'پیامک ملی‌پیامک', 'manage_options', CNL_MP_PAGE, 'cnl_mp_page' );
}, 62 );

/** بررسی دسترسی و nonce، مشترک بین همه‌ی دکمه‌های صفحه. */
function cnl_mp_guard( string $action ): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.', 403 );
	}
	check_admin_referer( $action );
}
/** @param string $type success، warning یا error */
function cnl_mp_back( string $type, string $text ): void {
	set_transient( 'cnl_mp_msg_' . get_current_user_id(), array( $type, $text ), 60 );
	wp_safe_redirect( admin_url( 'admin.php?page=' . CNL_MP_PAGE ) );
	exit;
}
function cnl_digits( string $value ): string {
	return strtr( $value, array_combine( preg_split( '//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY ), str_split( '01234567890123456789' ) ) );
}

add_action( 'admin_post_cnl_mp_save', function () {
	cnl_mp_guard( 'cnl_mp_save' );
	$in   = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security -- هر خانه پایین‌تر جدا بررسی می‌شود.
	$text = fn( $k ) => is_string( $in[ $k ] ?? null ) ? trim( $in[ $k ] ) : '';
	$bad  = array();

	$phones = array();
	foreach ( preg_split( '/[\s,،]+/u', cnl_digits( $text( 'phones' ) ), -1, PREG_SPLIT_NO_EMPTY ) as $raw ) {
		$phone = cnl_phone( $raw );
		if ( $phone ) {
			$phones[] = cnl_local( $phone );
		} else {
			$bad[] = 'شماره‌ی آزمایشی «' . sanitize_text_field( $raw ) . '» درست نیست و ذخیره نشد.';
		}
	}
	$rows = array();
	foreach ( cnl_mp_events() as $key => $event ) {
		$row     = is_array( $in['rows'][ $key ] ?? null ) ? $in['rows'][ $key ] : array();
		$pattern = trim( cnl_digits( is_string( $row['pattern'] ?? null ) ? $row['pattern'] : '' ) );
		if ( ! preg_match( '/^\d{0,12}$/', $pattern ) ) {
			$bad[]   = 'کد پترن «' . $event['label'] . '» باید فقط عدد باشد. مقدار قبلی ماند.';
			$pattern = (string) $event['pattern'];
		}
		$rows[ $key ] = array( 'on' => empty( $row['on'] ) ? 'no' : 'yes', 'pattern' => $pattern );
	}

	$old     = cnl_settings();
	$changes = array(
		'provider'        => 'melipayamak',
		'username'        => sanitize_text_field( $text( 'username' ) ),
		'password'        => '' !== $text( 'key' ) ? $text( 'key' ) : ( 'melipayamak' === $old['provider'] || $old['username'] ? $old['password'] : '' ),
		'template'        => $rows['login']['pattern'],
		'notify_template' => $rows['notify']['pattern'],
		'mp'              => array(
			'mode'   => in_array( $text( 'mode' ), array( 'off', 'test', 'live' ), true ) ? $text( 'mode' ) : 'test',
			'phones' => array_slice( array_values( array_unique( $phones ) ), 0, 5 ),
			'login'  => $rows['login']['on'],
			'notify' => $rows['notify']['on'],
			'daily'  => min( 100000, absint( cnl_digits( $text( 'daily' ) ) ) ),
		),
	);
	cnl_save( $changes );
	/** هسته‌ی فروشگاه کد پترن و روشن‌بودن پیامک‌های سفارش را همین‌جا ذخیره می‌کند. */
	do_action( 'cnl_mp_save_events', $rows );
	delete_option( CNL_MP_PAUSE );
	delete_transient( CNL_MP_CREDIT );
	cnl_mp_back( $bad ? 'warning' : 'success', $bad ? implode( ' ', $bad ) : 'تنظیمات ذخیره شد.' );
} );

add_action( 'admin_post_cnl_mp_credit', function () {
	cnl_mp_guard( 'cnl_mp_credit' );
	$r = cnl_mp_credit( true );
	cnl_mp_back( is_wp_error( $r ) ? 'error' : 'success', is_wp_error( $r ) ? 'اتصال برقرار نشد: ' . $r->get_error_message() : 'اتصال برقرار است.' );
} );

add_action( 'admin_post_cnl_mp_test', function () {
	cnl_mp_guard( 'cnl_mp_test' );
	$event = sanitize_key( wp_unslash( $_POST['event'] ?? '' ) );
	$phone = cnl_phone( sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ) );
	$row   = cnl_mp_events()[ $event ] ?? null;
	if ( ! $phone || ! $row ) {
		cnl_mp_back( 'error', 'شماره‌ی موبایل را درست بنویسید؛ مثل 09123456789.' );
	}
	// دو بار زدن دکمه یا تازه کردن صفحه، پیامک دوم نمی‌فرستد.
	if ( cnl_hit( 'mptest|' . $event . $phone, array( CNL_RESEND => 1 ) ) || cnl_hit( 'mptest', array( HOUR_IN_SECONDS => 20 ) ) ) {
		cnl_mp_back( 'warning', 'همین پیامک تازه فرستاده شده. یک دقیقه بعد دوباره امتحان کنید.' );
	}
	$r = cnl_mp_send( $event, cnl_local( $phone ), $row['sample'], array( 'test' => true ) );
	cnl_mp_back(
		is_wp_error( $r ) ? 'error' : 'success',
		is_wp_error( $r ) ? 'پیامک آزمایشی فرستاده نشد: ' . $r->get_error_message() : 'ملی‌پیامک پیامک آزمایشی «' . $row['label'] . '» را پذیرفت. گوشی را نگاه کنید.'
	);
} );

/** یک ردیف جدول پیامک‌ها. */
function cnl_mp_row( string $key, array $event ): void {
	?>
	<tr>
		<th scope="row"><?php echo esc_html( $event['label'] ); ?></th>
		<td>
			<label><input type="checkbox" name="rows[<?php echo esc_attr( $key ); ?>][on]" value="1" <?php checked( 'yes', $event['on'] ); ?>> فعال</label>
			&nbsp; <label>کد پترن: <input name="rows[<?php echo esc_attr( $key ); ?>][pattern]" value="<?php echo esc_attr( (string) $event['pattern'] ); ?>" dir="ltr" inputmode="numeric" class="small-text" style="width:9em"></label>
			<?php if ( 'yes' === $event['on'] && '' === (string) $event['pattern'] ) : ?><span class="description">تا کد پترن خالی است، فرستاده نمی‌شود.</span><?php endif; ?>
			<p><textarea readonly rows="2" class="large-text" aria-label="<?php echo esc_attr( 'متن پترن ' . $event['label'] ); ?>" onfocus="this.select()"><?php echo esc_textarea( $event['body'] ); ?></textarea></p>
			<?php if ( ! empty( $event['help'] ) ) : ?><p class="description"><?php echo esc_html( $event['help'] ); ?></p><?php endif; ?>
		</td>
	</tr>
	<?php
}

function cnl_mp_page(): void {
	$s      = cnl_settings();
	$o      = cnl_mp_options();
	$events = cnl_mp_events();
	$post   = esc_url( admin_url( 'admin-post.php' ) );
	$msg    = get_transient( 'cnl_mp_msg_' . get_current_user_id() );
	delete_transient( 'cnl_mp_msg_' . get_current_user_id() );
	$ready  = cnl_mp_connected();
	$held   = $ready && 'live' === $o['mode'] && 'live' !== cnl_mp_mode();
	?>
	<div class="wrap" dir="rtl">
		<h1>پیامک ملی‌پیامک</h1>
		<?php if ( is_array( $msg ) ) : ?>
			<div class="notice notice-<?php echo esc_attr( $msg[0] ); ?>"><p><?php echo esc_html( $msg[1] ); ?></p></div>
		<?php endif; ?>
		<?php if ( ! cnl_mp_on() && $s['provider'] ) : ?>
			<div class="notice notice-warning inline"><p>الان پنل دیگری در «ورود با کد» انتخاب شده است. با ذخیره‌ی این صفحه، ملی‌پیامک جای آن را می‌گیرد.</p></div>
		<?php endif; ?>

		<?php if ( $ready ) : $credit = cnl_mp_credit(); ?>
			<h2>وضعیت</h2>
			<form method="post" action="<?php echo $post; // phpcs:ignore WordPress.Security.EscapeOutput ?>">
				<input type="hidden" name="action" value="cnl_mp_credit"><?php wp_nonce_field( 'cnl_mp_credit' ); ?>
				<p>
					<?php if ( is_wp_error( $credit ) ) : ?>
						<strong style="color:#b32d2e">اعتبار خوانده نشد:</strong> <?php echo esc_html( $credit->get_error_message() ); ?>
					<?php else : ?>
						اعتبار باقی‌مانده‌ی پنل: <strong><?php echo esc_html( number_format_i18n( floor( (float) $credit ) ) ); ?></strong>
					<?php endif; ?>
					&nbsp; <button class="button">بررسی اتصال و اعتبار</button>
				</p>
			</form>
		<?php endif; ?>

		<form method="post" action="<?php echo $post; // phpcs:ignore WordPress.Security.EscapeOutput ?>">
			<input type="hidden" name="action" value="cnl_mp_save"><?php wp_nonce_field( 'cnl_mp_save' ); ?>
			<h2>اتصال</h2>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><label for="cnl-mp-user">نام کاربری پنل</label></th><td><input id="cnl-mp-user" name="username" class="regular-text" dir="ltr" value="<?php echo esc_attr( $s['username'] ); ?>" autocomplete="off"></td></tr>
				<tr><th scope="row"><label for="cnl-mp-key">کلید API</label></th><td><input id="cnl-mp-key" name="key" type="password" class="regular-text" dir="ltr" value="" placeholder="<?php echo $s['password'] && cnl_mp_on() ? esc_attr( '•••••••• (ذخیره شده)' ) : ''; ?>" autocomplete="new-password">
					<p class="description">کلید API را از بخش وب‌سرویس پنل ملی‌پیامک بردارید، نه رمز ورود پنل. رمزشده ذخیره می‌شود و دیگر نشان داده نمی‌شود. خالی یعنی «همان قبلی».</p></td></tr>
				<tr><th scope="row">IP هاست</th><td><code dir="ltr"><?php echo esc_html( sanitize_text_field( wp_unslash( $_SERVER['SERVER_ADDR'] ?? '' ) ) ); ?></code>
					<p class="description">اگر ملی‌پیامک «IP مجاز» خواست، این را در پنلش ثبت کنید. اگر باز هم خطای IP گرفتید، IP خروجی را از پشتیبانی هاست بپرسید.</p></td></tr>
				<tr><th scope="row"><label for="cnl-mp-mode">حالت ارسال</label></th><td><select id="cnl-mp-mode" name="mode">
					<option value="off" <?php selected( 'off', $o['mode'] ); ?>>خاموش: هیچ پیامکی نرود</option>
					<option value="test" <?php selected( 'test', $o['mode'] ); ?>>آزمایشی: فقط به شماره‌های آزمایشی</option>
					<option value="live" <?php selected( 'live', $o['mode'] ); ?>>واقعی: به همه‌ی مشتری‌ها</option>
				</select>
				<?php if ( $held ) : ?><p class="description"><strong>چون «حالت آزمایشی» فروشگاه روشن است، فعلاً فقط به شماره‌های آزمایشی فرستاده می‌شود.</strong></p><?php endif; ?></td></tr>
				<tr><th scope="row"><label for="cnl-mp-phones">شماره‌های آزمایشی</label></th><td><input id="cnl-mp-phones" name="phones" class="regular-text" dir="ltr" value="<?php echo esc_attr( implode( ', ', $o['phones'] ) ); ?>" placeholder="09123456789">
					<p class="description">در حالت آزمایشی، پیامک ورود و سفارش فقط به این شماره‌ها می‌رود. حداکثر ۵ شماره، با ویرگول جدا کنید.</p></td></tr>
				<tr><th scope="row"><label for="cnl-mp-daily">سقف کد ورود در روز</label></th><td><input id="cnl-mp-daily" name="daily" type="number" min="0" class="small-text" dir="ltr" value="<?php echo esc_attr( (string) $o['daily'] ); ?>"> برای کل سایت
					<p class="description">جلوی خالی شدن اعتبار با درخواست‌های ساختگی را می‌گیرد. صفر یعنی بدون سقف. سقف هر شماره و هر IP مثل قبل جدا بررسی می‌شود.</p></td></tr>
			</table>

			<h2>پیامک‌های اصلی</h2>
			<p>هر متن را همان‌طور که هست در پنل ملی‌پیامک به‌عنوان پترن (خدمات اشتراکی) ثبت کنید. بعد از تأیید، کد پترن را این‌جا بنویسید. <code dir="ltr">{0}</code> و <code dir="ltr">{1}</code> را سایت پر می‌کند.</p>
			<table class="form-table" role="presentation"><?php foreach ( $events as $key => $event ) { if ( $event['main'] ) { cnl_mp_row( $key, $event ); } } ?></table>

			<h2>پیامک‌های دیگر (اختیاری)</h2>
			<table class="form-table" role="presentation"><?php foreach ( $events as $key => $event ) { if ( ! $event['main'] ) { cnl_mp_row( $key, $event ); } } ?></table>
			<?php submit_button( 'ذخیره' ); ?>
		</form>

		<?php if ( $ready ) : ?>
			<h2>پیامک آزمایشی</h2>
			<p>یک پیامک واقعی با مقدارهای نمونه به همین یک شماره می‌رود و از اعتبار پنل کم می‌شود.</p>
			<form method="post" action="<?php echo $post; // phpcs:ignore WordPress.Security.EscapeOutput ?>">
				<input type="hidden" name="action" value="cnl_mp_test"><?php wp_nonce_field( 'cnl_mp_test' ); ?>
				<select name="event" aria-label="کدام پیامک"><?php foreach ( $events as $key => $event ) : if ( '' !== (string) $event['pattern'] ) : ?><option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $event['label'] ); ?></option><?php endif; endforeach; ?></select>
				<input name="phone" dir="ltr" class="regular-text" style="width:12em" placeholder="09123456789" aria-label="شماره‌ی گیرنده" required>
				<button class="button">فرستادن پیامک آزمایشی</button>
			</form>
		<?php endif; ?>

		<h2>گزارش ارسال</h2>
		<?php cnl_mp_report( $events ); ?>
	</div>
	<?php
}

function cnl_mp_report( array $events ): void {
	global $wpdb;
	$rows  = $wpdb->get_results( 'SELECT * FROM ' . cnl_table( 'sms' ) . ' ORDER BY id DESC LIMIT 50' ); // phpcs:ignore WordPress.DB
	$names = array( 'ok' => 'پذیرفته شد', 'fail' => 'فرستاده نشد', 'unknown' => 'نامعلوم', 'open' => 'در حال ارسال' );
	if ( ! $rows ) {
		echo '<p>هنوز پیامکی فرستاده نشده است.</p>';
		return;
	}
	echo '<p>۵۰ پیامک آخر. متن پیامک و کد ورود ذخیره نمی‌شود و گزارش بعد از ۹۰ روز پاک می‌شود. «پذیرفته شد» یعنی ملی‌پیامک پیامک را گرفت؛ رسیدنش به گوشی را در پنل ملی‌پیامک ببینید.</p>';
	echo '<table class="widefat striped"><thead><tr><th>زمان</th><th>پیامک</th><th>سفارش</th><th>شماره</th><th>نتیجه</th><th>توضیح</th></tr></thead><tbody>';
	foreach ( $rows as $r ) {
		$order  = $r->order_id ? wc_get_order( $r->order_id ) : null;
		$status = 'open' === $r->status && $r->at < time() - 300 ? 'unknown' : $r->status;
		printf(
			'<tr><td>%s</td><td>%s%s</td><td>%s</td><td><bdi dir="ltr">%s</bdi></td><td>%s</td><td>%s</td></tr>',
			esc_html( wp_date( 'Y-m-d H:i', (int) $r->at ) ),
			esc_html( $events[ $r->event ]['label'] ?? $r->event ),
			$r->is_test ? ' (آزمایشی)' : '',
			$order ? '<a href="' . esc_url( $order->get_edit_order_url() ) . '">#' . esc_html( $order->get_order_number() ) . '</a>' : '',
			esc_html( $r->phone ),
			'ok' === $status ? esc_html( $names['ok'] ) : '<strong style="color:#b32d2e">' . esc_html( $names[ $status ] ?? $status ) . '</strong>',
			$r->note ? esc_html( $r->note ) : ( $r->ref ? 'شناسه: <bdi dir="ltr">' . esc_html( $r->ref ) . '</bdi>' : '' )
		);
	}
	echo '</tbody></table>';
}
