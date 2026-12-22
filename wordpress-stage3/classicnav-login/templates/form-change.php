<?php
/**
 * تأیید شماره یا ایمیل تازه، داخل «حساب من» و با همان کارت ورود.
 */

defined( 'ABSPATH' ) || exit;

$user     = wp_get_current_user();
$change   = cnl_change_get( $user->ID );
$contacts = cnl_contacts( $user );
$owner    = 'owner' === $change['step'];
$label    = cnl_label( $change['queue'][0][0] );
$first    = (string) array_key_first( $contacts );
$new      = 'phone' === $change['queue'][0][0] ? cnl_local( $change['queue'][0][1] ) : $change['queue'][0][1];
?>
<section class="cnl" data-cnl-change data-step="<?php echo esc_attr( $change['step'] ); ?>" data-method="<?php echo esc_attr( $first ); ?>" aria-labelledby="cnl-title">
	<div class="cnl-card">
		<h1 id="cnl-title" data-title><?php echo $owner ? 'تأیید هویت' : esc_html( 'تأیید ' . $label . ' تازه' ); ?></h1>
		<p class="cnl-intro" data-intro>
			<?php if ( $owner ) : ?>
				برای تغییر <?php echo esc_html( $label ); ?>، اول با کد مطمئن می‌شویم صاحب حساب خودتان هستید. تا پایان کار، اطلاعات قبلی معتبر می‌ماند.
			<?php else : ?>
				کد را به <bdi dir="ltr"><?php echo esc_html( $new ); ?></bdi> می‌فرستیم. تا وارد کردن آن، اطلاعات قبلی معتبر می‌ماند.
			<?php endif; ?>
		</p>

		<?php if ( $owner && count( $contacts ) > 1 ) : ?>
			<div class="cnl-tabs" role="group" aria-label="راه فرستادن کد" data-on="phone">
				<button type="button" aria-selected="true" aria-pressed="true" data-method="phone">شماره‌ی موبایل</button>
				<button type="button" aria-selected="false" aria-pressed="false" data-method="email">ایمیل</button>
				<i class="cnl-tabs-ink" aria-hidden="true"></i>
			</div>
		<?php endif; ?>

		<div class="cnl-form" data-send>
			<?php if ( $owner ) : ?>
				<?php foreach ( $contacts as $type => $value ) : ?>
					<p class="cnl-sent" data-field="<?php echo esc_attr( $type ); ?>" <?php echo $type === $first ? '' : 'hidden'; ?>>کد به <bdi dir="ltr"><?php echo esc_html( cnl_mask( $type, $value ) ); ?></bdi> فرستاده می‌شود.</p>
				<?php endforeach; ?>
			<?php endif; ?>
			<button class="cnl-submit" type="button" data-go>فرستادن کد تأیید</button>
		</div>

		<form class="cnl-form" data-verify novalidate hidden>
			<p class="cnl-sent" data-sent>کد ۶ رقمی برای <bdi dir="ltr" data-sent-to></bdi> فرستاده شد.</p>
			<label class="cnl-field">
				<span>کد تأیید</span>
				<input name="code" class="cnl-code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" dir="ltr">
			</label>
			<button class="cnl-submit" type="button" data-check>تأیید</button>
		</form>

		<div class="cnl-again"><button type="button" data-cancel>انصراف</button><button type="button" data-resend hidden disabled>فرستادن دوباره <span data-timer></span></button></div>
		<p class="cnl-message" data-message role="status" aria-live="polite"></p>
	</div>
</section>
