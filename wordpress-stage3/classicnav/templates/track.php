<?php
/**
 * پیگیری سفارش با شماره‌ی سفارش و موبایل. فقط مسیر سفارش و مرسوله؛ بقیه‌ی اطلاعات در صفحه‌ی خود سفارش است.
 */
defined( 'ABSPATH' ) || exit;

$found = cns_track_find();
if ( $found instanceof WC_Order && cns_is_order_buyer( $found ) ) {
	wp_safe_redirect( cns_order_page( $found ) );
	exit;
}
$typed = fn( $key ) => is_string( $found ) && is_string( $_POST[ $key ] ?? null ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
get_header();
?>
<main id="main-content" class="cn-flow is-track" tabindex="-1">
<?php if ( $found instanceof WC_Order ) : [ $now, $mood ] = classicnav_order_now( $found ); ?>
	<header class="order-hello"><h1>سفارش <?php echo esc_html( classicnav_fa_digits( $found->get_order_number() ) ); ?></h1><?php if ( $now ) : ?><p class="order-now is-<?php echo esc_attr( $mood ); ?>"><?php echo esc_html( $found->has_status( 'cn-pay' ) ? 'در انتظار پرداخت.' : $now ); ?></p><?php endif; ?></header>
	<?php echo classicnav_order_parcel( $found ), classicnav_order_path( $found ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<p class="flow-note">برای پرداخت، فاکتور و جزئیات سفارش، لینک پیامک سفارش را باز کنید<?php echo $found->get_customer_id() ? ' یا <a href="' . esc_url( classicnav_account_url() ) . '">وارد حساب خود شوید</a>' : ''; ?>.</p>
	<p><a class="text-link" href="<?php echo esc_url( cns_track_url() ); ?>">پیگیری یک سفارش دیگر</a></p>
<?php else : ?>
	<header class="order-hello"><h1>پیگیری سفارش</h1><p>شماره‌ی سفارش و موبایلی را که هنگام خرید نوشته‌اید وارد کنید.</p></header>
	<form class="track-form cn-form" method="post" action="<?php echo esc_url( cns_track_url() ); ?>">
		<?php echo is_string( $found ) ? classicnav_alerts_html( array( $found ), true ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<label class="field"><span>شماره سفارش</span><input name="cns_order" inputmode="numeric" autocomplete="off" required maxlength="20" value="<?php echo $typed( 'cns_order' ); // phpcs:ignore ?>"></label>
		<label class="field"><span>شماره موبایل</span><input name="cns_phone" inputmode="tel" autocomplete="tel" required maxlength="20" placeholder="۰۹۱۲…" value="<?php echo $typed( 'cns_phone' ); // phpcs:ignore ?>"></label>
		<button class="button button-dark" type="submit">دیدن وضعیت سفارش</button>
	</form>
	<p class="flow-note">اگر با حساب خرید کرده‌اید، همه‌ی سفارش‌ها در <a href="<?php echo esc_url( classicnav_account_url() ); ?>">حساب شما</a> هست.</p>
<?php endif; ?>
</main>
<?php
get_footer();
