<?php
/**
 * تنظیمات: ووکامرس › فروشگاه کلاسیک ناو (حالت آزمایشی، مهلت سفارش‌ها، سقف سفارش باز، پیامک‌ها).
 */

defined( 'ABSPATH' ) || exit;

const CNS_OPTION = 'cns_options';

function cns_option_defaults(): array {
	return array(
		'trial'          => 'no',
		'hours'          => array(
			'cn-stock'    => 24,
			'cn-pay'      => 48,
			'cn-review'   => 24,
			'processing'  => 48,
			'cn-ready'    => 48,
			'cn-shipped'  => 240,
			'cn-returned' => 72,
		),
		'remind'         => 12,
		'open_customer'  => 2,
		'open_ip'        => 5,
		'noshow'         => 2,
		'similar'        => 'yes',
		'trust'          => array(), // فقط تغییرهای مدیر؛ متن‌های تأییدشده در product-page.php است.
		'sms_mode'       => 'test',
		'sms'            => array(), // فقط تغییرهای مدیر؛ متن‌های پیش‌فرض در sms.php است.
	);
}

function cns_options(): array {
	$saved          = (array) get_option( CNS_OPTION, array() );
	$out            = array_merge( cns_option_defaults(), $saved );
	$out['hours']   = array_merge( cns_option_defaults()['hours'], (array) ( $saved['hours'] ?? array() ) );
	return $out;
}

/**
 * نسخه‌ی آزمایشی: کالایی که تعدادش تأیید نشده هم قابل خرید است.
 * فقط تا وقتی اثر دارد که سایت از موتورهای جست‌وجو پنهان باشد؛ پس با انتشار سایت، خودش بی‌اثر می‌شود.
 */
function cns_trial(): bool {
	return 'yes' === cns_options()['trial'] && ! (int) get_option( 'blog_public' );
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'woocommerce', 'فروشگاه کلاسیک ناو', 'فروشگاه کلاسیک ناو', 'manage_options', 'cns-settings', 'cns_settings_page' );
}, 61 );
add_filter( 'option_page_capability_cns', fn() => 'manage_options' );

add_action( 'admin_init', function () {
	register_setting( 'cns', CNS_OPTION, array( 'type' => 'array', 'sanitize_callback' => 'cns_sanitize_options' ) );
} );

function cns_sanitize_options( $in ): array {
	$in  = is_array( $in ) ? $in : array();
	$num = fn( $v, $max ) => min( $max, absint( cns_en_digits( $v ) ) );
	$out = array(
		'trial'         => 'yes' === ( $in['trial'] ?? '' ) ? 'yes' : 'no',
		'hours'         => array(),
		'remind'        => $num( $in['remind'] ?? 0, 720 ),
		'open_customer' => $num( $in['open_customer'] ?? 0, 100 ),
		'open_ip'       => $num( $in['open_ip'] ?? 0, 1000 ),
		'noshow'        => $num( $in['noshow'] ?? 0, 100 ),
		'similar'       => 'yes' === ( $in['similar'] ?? '' ) ? 'yes' : 'no',
		'sms_mode'      => in_array( $in['sms_mode'] ?? '', array( 'off', 'test', 'live' ), true ) ? $in['sms_mode'] : 'test',
		'sms'           => array(),
	);
	$old = cns_options();
	if ( ! isset( $in['sms_mode'] ) ) {
		$out['sms_mode'] = $old['sms_mode'];
	}
	$out['trust'] = isset( $in['trust'] ) ? cns_trust_clean( $in['trust'] ) : $old['trust'];
	foreach ( cns_option_defaults()['hours'] as $status => $default ) {
		$out['hours'][ $status ] = $num( $in['hours'][ $status ] ?? $default, 8760 );
	}
	if ( ! isset( $in['sms'] ) ) {
		$out['sms'] = $old['sms']; // با ملی‌پیامک، این بخش در صفحه‌ی خودش تنظیم می‌شود.
		return $out;
	}
	foreach ( cns_sms_events() as $key => $event ) {
		$text = trim( sanitize_textarea_field( $in['sms'][ $key ]['text'] ?? '' ) );
		$out['sms'][ $key ] = array(
			'on'   => 'yes' === ( $in['sms'][ $key ]['on'] ?? '' ) ? 'yes' : 'no',
			'text' => '' === $text ? $event['text'] : $text,
			'pattern' => preg_replace( '/\D/', '', (string) ( $in['sms'][ $key ]['pattern'] ?? $old['sms'][ $key ]['pattern'] ?? '' ) ),
		);
	}
	return $out;
}

// فهرست کالاهای قالب نگه داشته می‌شود؛ با عوض شدن این دو تنظیم باید تازه شود.
foreach ( array( 'update_option_' . CNS_OPTION, 'add_option_' . CNS_OPTION, 'update_option_blog_public' ) as $cns_hook ) {
	add_action( $cns_hook, function () {
		do_action( 'cns_rules_changed' );
	} );
}

add_action( 'admin_notices', function () {
	if ( current_user_can( 'manage_woocommerce' ) && 'yes' === cns_options()['trial'] ) {
		echo '<div class="notice notice-info"><p>' . esc_html( cns_trial()
			? 'فروشگاه در حالت آزمایشی است: کالاهای با تعداد تأییدنشده هم قابل خریدند و پیامک واقعی به مشتری‌ها فرستاده نمی‌شود.'
			: 'حالت آزمایشی روشن است ولی اثر ندارد، چون سایت برای موتورهای جست‌وجو باز است. کالاهای با تعداد تأییدنشده قابل خرید نیستند.' ) . '</p></div>';
	}
} );

function cns_settings_page(): void {
	$o    = cns_options();
	$name = CNS_OPTION;
	$num  = function ( $key, $value ) use ( $name ) {
		printf( '<input type="number" min="0" class="small-text" name="%s" value="%d">', esc_attr( $name . $key ), (int) $value );
	};
	?>
	<div class="wrap" dir="rtl">
		<h1>فروشگاه کلاسیک ناو</h1>
		<?php settings_errors(); ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'cns' ); ?>
			<h2>موجودی تأییدنشده</h2>
			<table class="form-table" role="presentation"><tr><th scope="row">حالت آزمایشی</th><td>
				<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[trial]" value="yes" <?php checked( 'yes', $o['trial'] ); ?>> کالاهای با «تعداد تأیید نشده» هم قابل خرید باشند</label>
				<p class="description">در نسخه‌ی نهایی خاموش بماند. وقتی خاموش است، هر کالا فقط بعد از زدن تیک «تعداد تأیید شده» قابل خرید می‌شود. اگر سایت برای موتورهای جست‌وجو باز باشد، این گزینه اثری ندارد.</p>
			</td></tr></table>

			<h2>مهلت وضعیت‌های سفارش (ساعت)</h2>
			<p>صفر یعنی بدون مهلت. فقط سفارشی که موجودی‌اش تأیید نشده و امکان پرداخت نداشته، بعد از مهلت خودکار لغو می‌شود. بقیه فقط علامت «مهلت گذشته» می‌گیرند و به شما ایمیل می‌شود. مهلت یک سفارش خاص را در صفحه‌ی همان سفارش تمدید کنید.</p>
			<table class="form-table" role="presentation">
				<?php foreach ( cns_option_defaults()['hours'] as $status => $default ) : ?>
					<tr><th scope="row"><?php echo esc_html( wc_get_order_status_name( $status ) ); ?></th><td><?php $num( "[hours][$status]", $o['hours'][ $status ] ); ?> <?php echo 'cn-stock' === $status ? 'لغو خودکار و آزاد شدن کالا' : 'خبر به مدیر برای بررسی'; ?></td></tr>
				<?php endforeach; ?>
				<tr><th scope="row">یادآوری مهلت پرداخت</th><td><?php $num( '[remind]', $o['remind'] ); ?> ساعت پیش از پایان مهلت پرداخت</td></tr>
			</table>

			<h2>جلوگیری از رزرو غیرواقعی</h2>
			<p>صفر یعنی بدون سقف.</p>
			<table class="form-table" role="presentation">
				<tr><th scope="row">سفارش باز هر مشتری</th><td><?php $num( '[open_customer]', $o['open_customer'] ); ?> برای هر حساب یا شماره‌ی موبایل</td></tr>
				<tr><th scope="row">سفارش باز هر اینترنت (IP)</th><td><?php $num( '[open_ip]', $o['open_ip'] ); ?> کاربران اینترنت همراه گاهی IP مشترک دارند؛ خیلی کم نگذارید.</td></tr>
				<tr><th scope="row">سفارش رهاشده در ۳۰ روز</th><td><?php $num( '[noshow]', $o['noshow'] ); ?> سفارشی که موجودی‌اش تأیید شد ولی پرداخت نشد و لغو شد. بعد از این تعداد، سفارش تازه فقط با تماس.</td></tr>
			</table>

			<h2>صفحه‌ی کالا</h2>
			<table class="form-table" role="presentation"><tr><th scope="row">کالاهای مشابه</th><td>
				<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[similar]" value="yes" <?php checked( 'yes', $o['similar'] ); ?>> زیر قصه‌ی هر کالا، تا چهار کالای مشابه نشان داده شود</label>
				<p class="description">از روی دسته، مشخصات واقعی مشترک (پادشاه، دوره، سال، جنس…) و بازه‌ی قیمت، و فقط کالاهای موجود. اگر چیزی مشابه نباشد، بخشی دیده نمی‌شود.</p>
			</td></tr><?php cns_trust_fields( $name ); ?></table>

			<h2>پیامک‌های سفارش</h2>
			<?php if ( cns_mp() ) : ?>
				<p>پیامک‌ها با ملی‌پیامک فرستاده می‌شوند. روشن و خاموش کردن، کد پترن‌ها و گزارش ارسال در <a href="<?php echo esc_url( admin_url( 'admin.php?page=cnl-melipayamak' ) ); ?>">ووکامرس › پیامک ملی‌پیامک</a> است.</p>
			<?php else : ?>
			<table class="form-table" role="presentation"><tr><th scope="row">حالت ارسال</th><td><select name="<?php echo esc_attr( $name ); ?>[sms_mode]">
				<option value="off" <?php selected( 'off', $o['sms_mode'] ); ?>>خاموش</option>
				<option value="test" <?php selected( 'test', $o['sms_mode'] ); ?>>آزمایشی: فقط در یادداشت سفارش نوشته شود</option>
				<option value="live" <?php selected( 'live', $o['sms_mode'] ); ?>>واقعی: با پنل پیامک فرستاده شود</option>
			</select><p class="description">ملی‌پیامک در «ووکامرس › پیامک ملی‌پیامک» و پنل‌های دیگر در «ووکامرس › ورود با کد» وارد می‌شوند. تا پنل وارد نشده یا حالت آزمایشی روشن است، پیامک واقعی فرستاده نمی‌شود.</p></td></tr></table>
			<p>در متن‌ها می‌توانید بنویسید: <?php echo esc_html( implode( ' ', array_keys( cns_sms_words() ) ) ); ?></p>
			<table class="form-table" role="presentation">
				<?php foreach ( cns_sms_events() as $key => $event ) : $now = cns_sms_event( $key ); ?>
					<tr><th scope="row"><?php echo esc_html( $event['label'] ); ?></th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( "{$name}[sms][$key][on]" ); ?>" value="yes" <?php checked( 'yes', $now['on'] ); ?>> فعال</label><br>
						<textarea class="large-text" rows="2" name="<?php echo esc_attr( "{$name}[sms][$key][text]" ); ?>" aria-label="<?php echo esc_attr( 'متن پیامک ' . $event['label'] ); ?>"><?php echo esc_textarea( $now['text'] ); ?></textarea>
					</td></tr>
				<?php endforeach; ?>
			</table>
			<?php endif; ?>
			<?php submit_button( 'ذخیره' ); ?>
		</form>
	</div>
	<?php
}
