<?php
/**
 * میز سفارش‌ها: «ووکامرس › میز سفارش‌ها». هر گروه همان سفارش‌های ووکامرس است؛ این صفحه فقط آن‌ها را کنار هم می‌گذارد.
 * کار مالی اینجا انجام نمی‌شود؛ تأیید و رد پرداخت در صفحه‌ی خود سفارش است و همان محدودیت نقش‌ها را دارد.
 */

defined( 'ABSPATH' ) || exit;

const CNS_DESK_PER = 30;

/** گروه‌ها: کلید => [نام، توضیح، شرط‌های wc_get_orders]. */
function cns_desk_groups(): array {
	$out = array(
		'review'   => array( 'پرداخت‌های منتظر بررسی', 'رسیدهای کارت به کارت و تراکنش‌های آنلاینی که به نگاه شما نیاز دارند.', array( 'status' => CNS_O_REVIEW ) ),
		'due'      => array( 'نزدیک پایان مهلت', 'سفارش‌هایی که رزروشان تا ۱۵ دقیقه‌ی دیگر تمام می‌شود، و سفارش‌هایی که مهلت کارشان گذشته است.', null ),
		'pay'      => array( 'در انتظار پرداخت', 'کالا برای این خریداران کنار گذاشته شده است.', array( 'status' => CNS_O_PAY ) ),
		'new'      => array( 'پرداخت‌شده، منتظر آماده‌سازی', 'پرداخت تأیید شده و هنوز کار بسته‌بندی شروع نشده است.', array( 'status' => array( 'processing', CNS_O_PREP ) ) ),
		'ready'    => array( 'آماده ارسال', 'بسته‌بندی شده‌اند. شرکت حمل‌ونقل و کد رهگیری را در صفحه‌ی سفارش ثبت کنید.', array( 'status' => CNS_O_READY ) ),
		'shipped'  => array( 'ارسال‌شده', 'در راه مشتری.', array( 'status' => CNS_O_SHIPPED ) ),
		'returned' => array( 'مرجوعی و بازپرداخت', 'سفارش‌های مرجوع‌شده و بازپرداخت‌شده.', array( 'status' => array( CNS_O_RETURNED, 'refunded' ) ) ),
	);
	if ( wc_orders_count( CNS_O_STOCK ) ) { // فقط تا وقتی سفارشی از نسخه‌ی پیش مانده باشد.
		$out = array( 'stock' => array( 'منتظر تأیید موجودی', 'فقط سفارش‌های پیش از این نسخه. سفارش تازه به تأیید موجودی نیاز ندارد.', array( 'status' => CNS_O_STOCK ) ) ) + $out;
	}
	return $out;
}

/** @return array{0:int[],1:int} شناسه‌های یک صفحه و تعداد کل */
function cns_desk_ids( string $group, int $page = 1 ): array {
	[ , , $query ] = cns_desk_groups()[ $group ];
	$extra         = array();
	if ( null === $query ) {
		foreach ( cns_held_orders() as $id ) {
			$order = wc_get_order( $id );
			$due   = $order ? cns_due( $order ) : 0;
			if ( $due && $due - time() < 15 * MINUTE_IN_SECONDS ) {
				$extra[ $id ] = $due;
			}
		}
		asort( $extra );
		$extra = array_keys( $extra );
		$late  = wc_get_orders( array( 'status' => array_keys( array_filter( cns_deadlines() ) ), 'meta_key' => CNS_OVERDUE, 'meta_value' => 1, 'limit' => 200, 'orderby' => 'date', 'order' => 'ASC', 'return' => 'ids' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		$extra = array_values( array_unique( array_merge( $extra, array_map( 'intval', $late ) ) ) );
		return array( array_slice( $extra, ( $page - 1 ) * CNS_DESK_PER, CNS_DESK_PER ), count( $extra ) );
	}
	if ( 'review' === $group ) {
		$extra = array_values( array_unique( array_map( 'intval', apply_filters( 'cns_desk_review_ids', array() ) ) ) ); // تراکنش‌های بانکی که آدم باید ببیند.
	}
	$found = wc_get_orders( $query + array( 'type' => 'shop_order', 'limit' => CNS_DESK_PER, 'paged' => $page, 'paginate' => true, 'orderby' => 'date', 'order' => in_array( $group, array( 'shipped', 'returned' ), true ) ? 'DESC' : 'ASC', 'return' => 'ids', 'exclude' => $extra ) );
	return array( array_merge( 1 === $page ? $extra : array(), array_map( 'intval', $found->orders ) ), (int) $found->total + count( $extra ) );
}

add_action( 'admin_menu', function () {
	$wait  = current_user_can( 'edit_shop_orders' ) ? cns_desk_waiting() : 0;
	$badge = $wait ? ' <span class="awaiting-mod"><span class="pending-count">' . cns_fa_digits( $wait ) . '</span></span>' : '';
	add_submenu_page( 'woocommerce', 'میز سفارش‌ها', 'میز سفارش‌ها' . $badge, 'edit_shop_orders', 'cns-desk', 'cns_desk_page', 1 );
}, 62 );

/** عدد کنار منو: پرداخت‌هایی که منتظر بررسی‌اند. */
function cns_desk_waiting(): int {
	return (int) wc_orders_count( CNS_O_REVIEW ) + count( array_unique( apply_filters( 'cns_desk_review_ids', array() ) ) );
}

function cns_desk_url( array $args = array() ): string {
	return add_query_arg( array( 'page' => 'cns-desk' ) + $args, admin_url( 'admin.php' ) );
}

/** آخرین یادداشت داخلی که آدم نوشته، نه سیستم. */
function cns_desk_note( int $order_id ): ?object {
	foreach ( wc_get_order_notes( array( 'order_id' => $order_id, 'type' => 'internal', 'limit' => 60 ) ) as $note ) {
		if ( ! $note->customer_note && get_comment_meta( $note->id, 'cns_staff', true ) ) {
			return $note;
		}
	}
	return null;
}
/** یادداشتی که خود کارمند نوشته، نه گزارش خودکار؛ از همین میز یا از کادر یادداشت‌های سفارش. */
add_action( 'woocommerce_order_note_added', function ( $note_id ) {
	if ( doing_action( 'admin_post_cns_desk_note' ) || doing_action( 'wp_ajax_woocommerce_add_order_note' ) ) {
		add_comment_meta( $note_id, 'cns_staff', 1, true );
	}
} );

function cns_desk_page(): void {
	$groups = cns_desk_groups();
	// phpcs:disable WordPress.Security.NonceVerification -- فقط خواندن.
	$group = sanitize_key( $_GET['g'] ?? '' );
	$group = isset( $groups[ $group ] ) ? $group : (string) array_key_first( $groups );
	$page  = max( 1, absint( $_GET['p'] ?? 1 ) );
	$say   = array( 'ok' => 'ثبت شد.', 'no' => 'انجام نشد؛ وضعیت سفارش عوض شده است.', 'empty' => 'یادداشت خالی بود.' )[ sanitize_key( $_GET['say'] ?? '' ) ] ?? '';
	// phpcs:enable
	[ $ids, $total ] = cns_desk_ids( $group, $page );
	?>
	<div class="wrap cns-desk" dir="rtl">
		<h1>میز سفارش‌ها</h1>
		<?php if ( $say ) : ?><div class="notice notice-<?php echo 'ثبت شد.' === $say ? 'success' : 'warning'; ?> is-dismissible"><p><?php echo esc_html( $say ); ?></p></div><?php endif; ?>
		<ul class="cns-desk-tabs">
			<?php foreach ( $groups as $key => [ $label ] ) : $n = $key === $group ? $total : cns_desk_ids( $key )[1]; ?>
				<li><a href="<?php echo esc_url( cns_desk_url( array( 'g' => $key ) ) ); ?>"<?php echo $key === $group ? ' class="is-on" aria-current="page"' : ''; ?>><b><?php echo esc_html( cns_fa_digits( $n ) ); ?></b><span><?php echo esc_html( $label ); ?></span></a></li>
			<?php endforeach; ?>
		</ul>
		<p class="description"><?php echo esc_html( $groups[ $group ][1] ); ?></p>
		<?php if ( ! $ids ) : ?>
			<p class="cns-desk-empty">در این گروه سفارشی نیست.</p>
		<?php else : ?>
		<table class="wp-list-table widefat striped">
			<thead><tr><th>سفارش</th><th>کالا</th><th>مبلغ و روش پرداخت</th><th>وضعیت و مهلت</th><th>آخرین سابقه</th><th>یادداشت داخلی</th></tr></thead>
			<tbody>
			<?php
			foreach ( $ids as $id ) {
				$order = wc_get_order( $id );
				if ( $order instanceof WC_Order ) {
					cns_desk_row( $order, $group );
				}
			}
			?>
			</tbody>
		</table>
		<?php
			$pages = (int) ceil( $total / CNS_DESK_PER );
			if ( $pages > 1 ) {
				echo '<div class="tablenav"><div class="tablenav-pages">' . paginate_links( array( 'base' => add_query_arg( 'p', '%#%', cns_desk_url( array( 'g' => $group ) ) ), 'format' => '', 'current' => $page, 'total' => $pages ) ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
		endif;
		?>
	</div>
	<style>
		.cns-desk-tabs{display:flex;flex-wrap:wrap;gap:8px;margin:16px 0}
		.cns-desk-tabs li{margin:0}
		.cns-desk-tabs a{display:flex;align-items:center;gap:8px;padding:10px 14px;background:#fff;border:1px solid #c3c4c7;border-radius:4px;color:#1d2327;text-decoration:none}
		.cns-desk-tabs a:hover,.cns-desk-tabs a:focus{border-color:#6d1f2f}
		.cns-desk-tabs a.is-on{background:#6d1f2f;border-color:#6d1f2f;color:#fff}
		.cns-desk-tabs b{font-size:18px}
		.cns-desk-empty{background:#fff;border:1px solid #c3c4c7;padding:24px;text-align:center}
		.cns-desk td{vertical-align:top}
		.cns-desk td .description{display:block}
		.cns-desk form{display:flex;gap:4px;margin-top:6px}
		.cns-desk form input[type=text]{flex:1;min-width:90px}
		.cns-desk .is-late{color:#b32d2e;font-weight:600}
		.cns-desk .cns-desk-act{margin-top:6px}
		@media(max-width:782px){.cns-desk table,.cns-desk tbody,.cns-desk tr,.cns-desk td{display:block;width:auto}.cns-desk thead{display:none}.cns-desk td{padding:6px 12px}.cns-desk tr{padding:8px 0;border-bottom:1px solid #c3c4c7}}
	</style>
	<?php
}

function cns_desk_row( WC_Order $order, string $group ): void {
	$id    = $order->get_id();
	$due   = cns_due( $order );
	$list  = cns_history( $order );
	$last  = $list ? end( $list ) : null;
	$note  = cns_desk_note( $id );
	$items = array_map( fn( $item ) => $item->get_name() . ( $item->get_quantity() > 1 ? ' × ' . cns_fa_digits( $item->get_quantity() ) : '' ), $order->get_items() );
	$next  = array( 'processing' => array( CNS_O_PREP, 'شروع آماده‌سازی' ), CNS_O_PREP => array( CNS_O_READY, 'بسته‌بندی شد' ) )[ $order->get_status() ] ?? null;
	$time  = $order->get_date_created() ? cns_jalali( $order->get_date_created()->getTimestamp() ) : '';
	?>
	<tr>
		<td><a href="<?php echo esc_url( $order->get_edit_order_url() ); ?>"><strong>#<?php echo esc_html( cns_fa_digits( $order->get_order_number() ) ); ?></strong> <?php echo esc_html( $order->get_formatted_billing_full_name() ); ?></a><span class="description"><?php echo esc_html( $time ); ?></span></td>
		<td><?php echo esc_html( implode( '، ', array_slice( $items, 0, 3 ) ) . ( count( $items ) > 3 ? ' و ' . cns_fa_digits( count( $items ) - 3 ) . ' کالای دیگر' : '' ) ); ?></td>
		<td><?php echo esc_html( cns_fa_digits( number_format( (float) $order->get_total(), 0, '.', '٬' ) ) . ' تومان' ); ?><span class="description"><?php echo esc_html( $order->get_payment_method_title() ); ?></span></td>
		<td>
			<?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?>
			<?php if ( $due ) : ?><span class="description<?php echo $due < time() ? ' is-late' : ''; ?>"><?php echo esc_html( $due < time() ? 'مهلت گذشته' : cns_span( $due - time() ) . ' مانده' ); ?></span><?php endif; ?>
			<?php do_action( 'cns_desk_status', $order ); ?>
			<?php if ( $next ) : ?><a class="button button-small cns-desk-act" href="<?php echo esc_url( wp_nonce_url( admin_url( "admin-post.php?action=cns_desk_next&order_id=$id&g=$group" ), "cns_desk_$id" ) ); ?>"><?php echo esc_html( $next[1] ); ?></a>
			<?php elseif ( 'ready' === $group || 'review' === $group ) : ?><a class="button button-small cns-desk-act" href="<?php echo esc_url( $order->get_edit_order_url() ); ?>"><?php echo 'ready' === $group ? 'ثبت ارسال' : 'بررسی'; ?></a><?php endif; ?>
		</td>
		<td><?php if ( $last ) : ?><?php echo esc_html( cns_step_names()[ $last['k'] ] ?? $last['k'] ); ?><span class="description"><?php echo esc_html( cns_jalali( (int) $last['t'] ) ); ?></span><?php endif; ?></td>
		<td>
			<?php if ( $note ) : ?><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $note->content ), 24 ) ); ?><span class="description"><?php echo esc_html( $note->added_by . '، ' . cns_jalali( $note->date_created->getTimestamp() ) ); ?></span><?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="cns_desk_note"><input type="hidden" name="order_id" value="<?php echo (int) $id; ?>"><input type="hidden" name="g" value="<?php echo esc_attr( $group ); ?>">
				<?php wp_nonce_field( "cns_desk_$id", '_wpnonce', false ); ?>
				<input type="text" name="note" maxlength="500" aria-label="یادداشت داخلی سفارش <?php echo esc_attr( $order->get_order_number() ); ?>" placeholder="فقط کارکنان می‌بینند"><button class="button">ثبت</button>
			</form>
		</td>
	</tr>
	<?php
}

/** سفارشی که از این صفحه انتخاب شده، بعد از بررسی دسترسی و nonce. */
function cns_desk_order(): WC_Order {
	$id = absint( $_REQUEST['order_id'] ?? 0 );
	check_admin_referer( "cns_desk_$id" );
	$order = current_user_can( 'edit_shop_orders' ) ? wc_get_order( $id ) : null;
	if ( ! $order instanceof WC_Order || 'shop_order' !== $order->get_type() ) {
		wp_die( 'اجازه‌ی این کار را ندارید.', '', array( 'response' => 403 ) );
	}
	return $order;
}
function cns_desk_back( string $say ): void {
	wp_safe_redirect( cns_desk_url( array( 'g' => sanitize_key( $_REQUEST['g'] ?? '' ), 'say' => $say ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	exit;
}
add_action( 'admin_post_cns_desk_next', function () {
	$order = cns_desk_order();
	$order = cns_lock_order( $order->get_id() );
	$to    = array( 'processing' => CNS_O_PREP, CNS_O_PREP => CNS_O_READY )[ $order ? $order->get_status() : '' ] ?? '';
	cns_desk_back( $to && $order->update_status( $to, '', true ) ? 'ok' : 'no' );
} );
add_action( 'admin_post_cns_desk_note', function () {
	$order = cns_desk_order();
	$note  = trim( mb_substr( sanitize_textarea_field( wp_unslash( is_string( $_POST['note'] ?? null ) ? $_POST['note'] : '' ) ), 0, 500 ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( '' === $note ) {
		cns_desk_back( 'empty' );
	}
	$order->add_order_note( $note, 0, true );
	cns_desk_back( 'ok' );
} );
