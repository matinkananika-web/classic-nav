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
			'cn-prep'     => 48,
			'cn-ready'    => 48,
			'cn-shipped'  => 240,
			'cn-returned' => 72,
		),
		'hold_online'    => 15, // دقیقه
		'hold_card'      => 30,
		'hold_remind'    => 10,
		'remind'         => 12,
		'open_customer'  => 2,
		'open_ip'        => 5,
		'noshow'         => 3,
		'ship_name'      => 'پست پیشتاز',
		'ship_cost'      => 'رایگان',
		'carriers'       => "پست پیشتاز | https://tracking.post.ir/",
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
 * نسخه‌ی آزمایشی: کالای قدیمی که تعداد واقعی‌اش وارد نشده هم برای آزمودن قابل خرید است و پیامک واقعی فرستاده نمی‌شود.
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
		'hold_online'   => max( 5, $num( $in['hold_online'] ?? 15, 1440 ) ),
		'hold_card'     => max( 5, $num( $in['hold_card'] ?? 30, 10080 ) ),
		'hold_remind'   => $num( $in['hold_remind'] ?? 10, 1440 ),
		'ship_name'     => mb_substr( sanitize_text_field( $in['ship_name'] ?? '' ), 0, 60 ),
		'ship_cost'     => mb_substr( sanitize_text_field( $in['ship_cost'] ?? '' ), 0, 60 ),
		'carriers'      => cns_carriers_clean( $in['carriers'] ?? '' ),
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
			? 'فروشگاه در حالت آزمایشی است: کالاهایی که تعدادشان وارد نشده هم قابل خریدند و پیامک واقعی به مشتری‌ها فرستاده نمی‌شود.'
			: 'حالت آزمایشی روشن است ولی اثر ندارد، چون سایت برای موتورهای جست‌وجو باز است. کالاهایی که تعدادشان وارد نشده قابل خرید نیستند.' ) . '</p></div>';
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
			<h2>نسخه‌ی آزمایشی</h2>
			<table class="form-table" role="presentation"><tr><th scope="row">حالت آزمایشی</th><td>
				<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[trial]" value="yes" <?php checked( 'yes', $o['trial'] ); ?>> کالاهایی که تعداد واقعی‌شان وارد نشده هم برای آزمودن قابل خرید باشند</label>
				<p class="description">در نسخه‌ی نهایی خاموش بماند. وقتی خاموش است، هر کالایی که قیمت و موجودی واقعی دارد همان لحظه خریدنی است و نیازی به تأیید شما نیست. اگر سایت برای موتورهای جست‌وجو باز باشد، این گزینه اثری ندارد.</p>
			</td></tr></table>

			<h2>رزرو کالا تا پرداخت (دقیقه)</h2>
			<p>کالا با افزودن به سبد رزرو نمی‌شود؛ رزرو با ثبت سفارش شروع می‌شود. اگر تا پایان این مهلت پرداختی انجام نشود، سفارش خودکار لغو و کالا آزاد می‌شود. اگر رسید رسیده باشد یا نتیجه‌ی تراکنش بانکی هنوز معلوم نباشد، کالا آزاد نمی‌شود.</p>
			<table class="form-table" role="presentation">
				<tr><th scope="row">پرداخت آنلاین</th><td><?php $num( '[hold_online]', $o['hold_online'] ); ?> دقیقه</td></tr>
				<tr><th scope="row">کارت به کارت</th><td><?php $num( '[hold_card]', $o['hold_card'] ); ?> دقیقه برای واریز و فرستادن رسید</td></tr>
				<tr><th scope="row">یادآوری کارت به کارت</th><td><?php $num( '[hold_remind]', $o['hold_remind'] ); ?> دقیقه پیش از پایان مهلت؛ صفر یعنی بدون یادآوری</td></tr>
			</table>

			<h2>ارسال</h2>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><label for="cns-ship-name">روش ارسال</label></th><td><input type="text" id="cns-ship-name" name="<?php echo esc_attr( $name ); ?>[ship_name]" value="<?php echo esc_attr( $o['ship_name'] ); ?>"></td></tr>
				<tr><th scope="row"><label for="cns-ship-cost">هزینه‌ی ارسال</label></th><td><input type="text" id="cns-ship-cost" name="<?php echo esc_attr( $name ); ?>[ship_cost]" value="<?php echo esc_attr( $o['ship_cost'] ); ?>"><p class="description">نوشته‌ای که در سبد، مرور سفارش و فاکتور دیده می‌شود. اگر در «ووکامرس › پیکربندی › حمل و نقل» روش و هزینه‌ای بسازید، همان نشان داده و حساب می‌شود.</p></td></tr>
				<tr><th scope="row"><label for="cns-carriers">شرکت‌های حمل‌ونقل</label></th><td><textarea class="large-text" rows="3" id="cns-carriers" name="<?php echo esc_attr( $name ); ?>[carriers]"><?php echo esc_textarea( $o['carriers'] ); ?></textarea><p class="description">هر خط یک شرکت: نام | نشانی صفحه‌ی پیگیری. اگر نشانی شرکت کد را هم می‌گیرد، جای کد بنویسید {کد}.</p></td></tr>
			</table>

			<h2>مهلت بقیه‌ی وضعیت‌ها (ساعت)</h2>
			<p>صفر یعنی بدون مهلت. این سفارش‌ها هیچ‌وقت خودکار لغو نمی‌شوند؛ فقط علامت «مهلت گذشته» می‌گیرند و به شما ایمیل می‌شود. مهلت یک سفارش خاص را در صفحه‌ی همان سفارش تمدید کنید.</p>
			<table class="form-table" role="presentation">
				<?php foreach ( cns_option_defaults()['hours'] as $status => $default ) : ?>
					<tr><th scope="row"><?php echo esc_html( 'cn-pay' === $status ? 'رسید رد شده و منتظر رسید تازه' : wc_get_order_status_name( $status ) ); ?></th><td><?php $num( "[hours][$status]", $o['hours'][ $status ] ); ?> <?php echo 'cn-stock' === $status ? 'لغو خودکار؛ فقط سفارش‌های پیش از این نسخه' : 'خبر به مدیر برای بررسی'; ?></td></tr>
				<?php endforeach; ?>
				<tr hidden><td><?php $num( '[remind]', $o['remind'] ); ?></td></tr>
			</table>

			<h2>جلوگیری از رزرو غیرواقعی</h2>
			<p>صفر یعنی بدون سقف.</p>
			<table class="form-table" role="presentation">
				<tr><th scope="row">سفارش باز هر مشتری</th><td><?php $num( '[open_customer]', $o['open_customer'] ); ?> برای هر حساب یا شماره‌ی موبایل</td></tr>
				<tr><th scope="row">سفارش باز هر اینترنت (IP)</th><td><?php $num( '[open_ip]', $o['open_ip'] ); ?> کاربران اینترنت همراه گاهی IP مشترک دارند؛ خیلی کم نگذارید.</td></tr>
				<tr><th scope="row">سفارش رهاشده در ۳۰ روز</th><td><?php $num( '[noshow]', $o['noshow'] ); ?> سفارش کارت به کارتی که پرداخت نشد و لغو شد. بعد از این تعداد، سفارش تازه فقط با تماس.</td></tr>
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
