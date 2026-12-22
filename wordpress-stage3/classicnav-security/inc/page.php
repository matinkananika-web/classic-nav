<?php
/**
 * «امنیت فروشگاه» در پیشخوان: وضعیت کارکنان و گزارش فعالیت‌ها. فقط برای مدیر کل.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_menu_page( 'امنیت فروشگاه', 'امنیت فروشگاه', 'manage_options', 'cnsec', 'cnsec_page', 'dashicons-shield', 71 );
} );

function cnsec_name( int $id ): string {
	$user = $id ? get_userdata( $id ) : null;
	return $user ? $user->display_name . ' (' . $user->user_login . ')' : ( $id ? "کاربر پاک‌شده #$id" : '—' );
}

function cnsec_page(): void {
	global $wpdb;
	// phpcs:disable WordPress.Security.NonceVerification -- فقط فیلتر نمایش.
	$event = sanitize_key( $_GET['event'] ?? '' );
	$page  = max( 1, absint( $_GET['paged'] ?? 1 ) );
	// phpcs:enable
	$event = isset( cnsec_events()[ $event ] ) || 'money' === $event ? $event : '';
	$where = 'money' === $event ? 'WHERE ' . cnsec_money_sql() : ( $event ? $wpdb->prepare( 'WHERE event = %s', $event ) : '' );
	$total = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . cnsec_table() . " $where" ); // phpcs:ignore WordPress.DB
	$rows  = $wpdb->get_results( 'SELECT * FROM ' . cnsec_table() . " $where ORDER BY id DESC LIMIT 50 OFFSET " . ( $page - 1 ) * 50 ); // phpcs:ignore WordPress.DB
	$staff = array_filter( get_users( array( 'role__not_in' => array( 'customer', 'subscriber' ) ) ), 'cnsec_is_staff' );
	?>
	<div class="wrap" dir="rtl">
		<h1>امنیت فروشگاه</h1>
		<h2>کارکنان</h2>
		<table class="widefat striped" style="max-width:900px"><thead><tr><th>حساب</th><th>نقش</th><th>ورود دومرحله‌ای</th><th>کد پشتیبان</th></tr></thead><tbody>
			<?php foreach ( $staff as $user ) : ?>
				<tr>
					<td><a href="<?php echo esc_url( get_edit_user_link( $user->ID ) ); ?>"><?php echo esc_html( cnsec_name( $user->ID ) ); ?></a></td>
					<td><?php echo esc_html( implode( '، ', array_map( fn( $r ) => translate_user_role( wp_roles()->role_names[ $r ] ?? $r ), $user->roles ) ) ); ?></td>
					<td><?php echo cnsec_enrolled( $user->ID ) ? 'روشن' : '<strong>هنوز راه نیفتاده؛ بدون دسترسی</strong>'; ?></td>
					<td><?php echo get_user_meta( $user->ID, '_two_factor_backup_codes', true ) ? 'دارد' : 'ندارد'; ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody></table>

		<h2>نقش‌های آماده</h2>
		<ul style="list-style:disc;padding-inline-start:20px">
			<?php foreach ( cnsec_roles() as [ $name, , $about ] ) : ?>
				<li><strong><?php echo esc_html( $name ); ?>:</strong> <?php echo esc_html( $about ); ?></li>
			<?php endforeach; ?>
			<li><strong>مدیر فروشگاه:</strong> سفارش، دیدن رسید و کالا؛ بدون تأیید پرداخت، بازپرداخت، کاربران، روش پرداخت و کلیدهای API</li>
		</ul>

		<h2>فعالیت‌های حساس</h2>
		<p>هر ردیف <?php echo (int) CNSEC_KEEP_DAYS; ?> روز می‌ماند. کارهای مالی پاک نمی‌شوند.</p>
		<form method="get"><input type="hidden" name="page" value="cnsec">
			<select name="event"><option value="">همه</option><option value="money" <?php selected( $event, 'money' ); ?>>فقط کارهای مالی</option>
				<?php foreach ( cnsec_events() as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $event, $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select> <button class="button">نمایش</button></form><br>
		<table class="widefat striped"><thead><tr><th>زمان</th><th>رویداد</th><th>انجام‌دهنده</th><th>درباره‌ی</th><th>توضیح</th><th>IP</th></tr></thead><tbody>
			<?php foreach ( $rows as $r ) : ?>
				<tr>
					<td><?php echo esc_html( wp_date( 'Y-m-d H:i:s', (int) $r->at ) ); ?></td>
					<td><?php echo esc_html( cnsec_events()[ $r->event ] ?? $r->event ); ?></td>
					<td><?php echo esc_html( cnsec_name( (int) $r->actor ) ); ?></td>
					<td><?php echo esc_html( cnsec_name( (int) $r->user_id ) ); ?></td>
					<td><?php echo esc_html( $r->note ); ?></td>
					<td dir="ltr"><?php echo esc_html( $r->ip ); ?></td>
				</tr>
			<?php endforeach; ?>
			<?php echo $rows ? '' : '<tr><td colspan="6">چیزی ثبت نشده است.</td></tr>'; ?>
		</tbody></table>
		<p><?php echo wp_kses_post( (string) paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $page, 'total' => (int) ceil( $total / 50 ) ) ) ); ?></p>
	</div>
	<?php
}
