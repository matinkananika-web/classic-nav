<?php
/**
 * پیگیری بازپرداخت: ووکامرس می‌نویسد که بازپرداخت «ثبت شد»؛ این‌جا معلوم می‌شود پول واقعاً برگشته است یا نه، با شماره‌ی پیگیری،
 * تاریخ و مدرک آن. مدرک کنار رسیدهای بانکی، در پوشه‌ی خصوصی بیرون از بخش عمومی هاست می‌ماند و نشانی عمومی ندارد.
 *
 * هیچ پولی از این‌جا جابه‌جا نمی‌شود. شماره‌ی کارت یا شبای خریدار نوشته نمی‌شود.
 */

defined( 'ABSPATH' ) || exit;

const CNS_REFUND = '_cns_refund'; // روی خود ردیف بازپرداخت: [state, ref, date, how, note, file, by, time]

function cns_refund_info( WC_Order_Refund $refund ): array {
	$info = $refund->get_meta( CNS_REFUND );
	return ( is_array( $info ) ? $info : array() ) + array( 'state' => 'todo', 'ref' => '', 'date' => '', 'how' => '', 'note' => '', 'file' => '', 'by' => 0, 'time' => 0 );
}
function cns_refund_states(): array {
	return array( 'todo' => 'هنوز واریز نشده', 'paid' => 'وجه برگشت' );
}
function cns_refund_ways(): array {
	return array( 'card' => 'کارت به کارت یا شبا', 'gateway' => 'از پنل درگاه آنلاین', 'other' => 'راه دیگر' );
}

/** سفارش‌هایی که بازپرداختشان ثبت شده و واریزش هنوز نه. از این نسخه به بعد حساب می‌شود. @return int[] */
function cns_refunds_open(): array {
	static $ids = null;
	return $ids ??= array_values( array_unique( array_map( fn( $refund ) => $refund->get_parent_id(), wc_get_orders( array( 'type' => 'shop_order_refund', 'limit' => 200, 'meta_key' => '_cns_refund_open', 'meta_value' => '1' ) ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
}
add_action( 'woocommerce_order_refunded', function ( $order_id, $refund_id ) {
	$refund = wc_get_order( $refund_id );
	if ( $refund instanceof WC_Order_Refund && (float) $refund->get_amount() > 0 ) {
		$refund->update_meta_data( '_cns_refund_open', '1' );
		$refund->save_meta_data();
	}
}, 20, 2 );

/** شماره و تاریخ واریز، برای صفحه‌ی سفارش خریدار؛ خالی یعنی هنوز ثبت نشده. */
function cns_refund_line( WC_Order $order ): string {
	$out = array();
	foreach ( $order->get_refunds() as $refund ) {
		$info = cns_refund_info( $refund );
		if ( 'paid' === $info['state'] ) {
			$out[] = 'واریز شد' . ( $info['date'] ? ' در ' . cns_fa_digits( $info['date'] ) : '' ) . ( $info['ref'] ? '، شماره‌ی پیگیری ' . cns_fa_digits( $info['ref'] ) : '' );
		}
	}
	return $out ? implode( '. ', $out ) . '.' : '';
}

cns_order_box( 'cns-refunds', 'بازپرداخت', function ( WC_Order $order ) {
	$list = $order->get_refunds();
	if ( ! $list ) {
		echo '<p>بازپرداختی ثبت نشده است.</p><p class="description">برای ثبت، دکمه‌ی «بازپرداخت» زیر کالاهای سفارش را بزنید. خود پول را در پنل درگاه یا بانک برگردانید؛ سایت پولی جابه‌جا نمی‌کند.</p>';
		return;
	}
	$money = cns_can_money();
	foreach ( $list as $refund ) {
		$id   = $refund->get_id();
		$info = cns_refund_info( $refund );
		$who  = $info['by'] ? get_userdata( $info['by'] ) : null;
		printf( '<div style="border-bottom:1px solid #f0f0f1;padding-bottom:10px;margin-bottom:10px"><p><strong>%s</strong><br><span style="color:%s">%s</span><br><span class="description">%s · %s</span></p>', wp_kses_post( wc_price( $refund->get_amount() ) ), 'paid' === $info['state'] ? '#1e7b34' : '#b32d2e', esc_html( cns_refund_states()[ $info['state'] ] ), esc_html( $refund->get_date_created() ? cns_jalali( $refund->get_date_created()->getTimestamp() ) : '' ), esc_html( $refund->get_reason() ) );
		foreach ( array_filter( array( 'راه' => cns_refund_ways()[ $info['how'] ] ?? '', 'شماره‌ی پیگیری' => $info['ref'], 'تاریخ واریز' => cns_fa_digits( $info['date'] ), 'توضیح' => $info['note'], 'ثبت' => $who ? $who->display_name . '، ' . cns_jalali( (int) $info['time'] ) : '' ) ) as $label => $value ) {
			printf( '<p style="margin:2px 0">%s: %s</p>', esc_html( $label ), esc_html( $value ) );
		}
		if ( $info['file'] && $money ) {
			printf( '<p><a class="button" target="_blank" href="%s">دیدن مدرک</a></p>', esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cns_refund_doc&id=' . $id ), 'cns_refund_doc_' . $id ) ) );
		} elseif ( $info['file'] ) {
			echo '<p>مدرک دارد.</p>';
		}
		if ( $money ) {
			$form = 'form="cns-refund-' . $id . '"';
			// phpcs:disable WordPress.Security.EscapeOutput -- فقط شناسه‌ی عددی و مقدارهای امن‌شده.
			echo "<details><summary>ثبت وضعیت و مدرک</summary><p><label>وضعیت<br><select name=\"state\" $form class=\"widefat\">";
			foreach ( cns_refund_states() as $key => $label ) {
				printf( '<option value="%s"%s>%s</option>', esc_attr( $key ), selected( $key, $info['state'], false ), esc_html( $label ) );
			}
			echo "</select></label></p><p><label>راه برگشت پول<br><select name=\"how\" $form class=\"widefat\">";
			foreach ( cns_refund_ways() as $key => $label ) {
				printf( '<option value="%s"%s>%s</option>', esc_attr( $key ), selected( $key, $info['how'], false ), esc_html( $label ) );
			}
			echo "</select></label></p><p><label>شماره‌ی پیگیری<br><input type=\"text\" name=\"ref\" $form class=\"widefat\" dir=\"ltr\" maxlength=\"40\" value=\"" . esc_attr( $info['ref'] ) . "\"></label></p><p><label>تاریخ واریز<br><input type=\"text\" name=\"date\" $form class=\"widefat\" maxlength=\"20\" placeholder=\"۱۴۰۵/۱۰/۰۵\" value=\"" . esc_attr( $info['date'] ) . "\"></label></p><p><label>توضیح داخلی<br><input type=\"text\" name=\"note\" $form class=\"widefat\" maxlength=\"150\" value=\"" . esc_attr( $info['note'] ) . '"></label></p>';
			echo function_exists( 'cncr_store' ) ? "<p><label>تصویر یا PDF مدرک<br><input type=\"file\" name=\"doc\" $form accept=\"image/jpeg,image/png,image/webp,application/pdf\"></label></p>" : '';
			echo "<p><button class=\"button\" $form>ذخیره</button></p><p class=\"description\">شماره‌ی کارت یا شبای خریدار را این‌جا ننویسید.</p></details>";
			add_action( 'admin_footer', function () use ( $id ) {
				printf( '<form method="post" enctype="multipart/form-data" id="cns-refund-%1$d" action="%2$s"><input type="hidden" name="action" value="cns_refund_save"><input type="hidden" name="id" value="%1$d">%3$s</form>', $id, esc_url( admin_url( 'admin-post.php' ) ), wp_nonce_field( 'cns_refund_' . $id, '_wpnonce', false, false ) );
			} );
			// phpcs:enable
		}
		echo '</div>';
	}
} );

/** بازپرداخت این درخواست، بعد از بررسی نقش مالی و nonce. */
function cns_refund_asked( string $nonce ): WC_Order_Refund {
	$id = absint( $_REQUEST['id'] ?? 0 );
	check_admin_referer( $nonce . $id );
	$refund = wc_get_order( $id );
	if ( ! cns_can_money() || ! $refund instanceof WC_Order_Refund ) {
		do_action( 'classicnav_audit', 'refund_denied', array( 'note' => "مدرک بازپرداخت $id" ) );
		wp_die( 'این کار فقط با مدیر کل یا مسئول مالی است.', '', array( 'response' => 403 ) );
	}
	return $refund;
}

add_action( 'admin_post_cns_refund_save', function () {
	$refund = cns_refund_asked( 'cns_refund_' );
	$order  = wc_get_order( $refund->get_parent_id() );
	$old    = cns_refund_info( $refund );
	$text   = fn( $key, $max ) => mb_substr( sanitize_text_field( is_string( $_POST[ $key ] ?? null ) ? wp_unslash( $_POST[ $key ] ) : '' ), 0, $max ); // phpcs:ignore WordPress.Security
	$new    = array(
		'state' => isset( cns_refund_states()[ $text( 'state', 10 ) ] ) ? $text( 'state', 10 ) : 'todo',
		'how'   => isset( cns_refund_ways()[ $text( 'how', 10 ) ] ) ? $text( 'how', 10 ) : '',
		'ref'   => preg_replace( '/[^A-Za-z0-9\-]/', '', cns_en_digits( $text( 'ref', 40 ) ) ),
		'date'  => preg_replace( '#[^0-9/\-]#', '', cns_en_digits( $text( 'date', 20 ) ) ),
		'note'  => $text( 'note', 150 ),
		'file'  => $old['file'],
		'by'    => get_current_user_id(),
		'time'  => time(),
	);
	$bad = '';
	// شماره‌ی کارت (۱۶ رقم درست) یا شبا نباید در سایت بماند.
	foreach ( array( $new['ref'], cns_en_digits( $new['note'] ) ) as $value ) {
		if ( preg_match( '/IR\d{24}/i', preg_replace( '/[\s\-]/', '', $value ) ) || preg_match( '/(?<!\d)(?:\d[\s\-]?){15}\d(?!\d)/', $value ) ) {
			$bad = 'ذخیره نشد: چیزی شبیه شماره‌ی کارت یا شبا نوشته شده است. فقط شماره‌ی پیگیری واریز را بنویسید.';
		}
	}
	if ( 'paid' === $new['state'] && '' === $new['ref'] && '' === $new['note'] ) {
		$bad = 'ذخیره نشد: برای «وجه برگشت» شماره‌ی پیگیری یا توضیح بنویسید.';
	}
	$tmp = $_FILES['doc'] ?? null; // phpcs:ignore WordPress.Security
	if ( ! $bad && is_array( $tmp ) && is_string( $tmp['tmp_name'] ?? null ) && '' !== $tmp['tmp_name'] ) {
		$ext = is_uploaded_file( $tmp['tmp_name'] ) && $tmp['size'] <= 8 * MB_IN_BYTES && function_exists( 'cncr_real_type' ) ? cncr_real_type( $tmp['tmp_name'] ) : '';
		$new['file'] = $ext ? cncr_store( $tmp['tmp_name'], $ext ) : '';
		$bad         = $new['file'] ? '' : 'مدرک ذخیره نشد. فقط عکس یا PDF سالم تا ۸ مگابایت پذیرفته می‌شود.';
	} elseif ( is_array( $tmp ) && ! in_array( $tmp['error'] ?? 0, array( UPLOAD_ERR_OK, UPLOAD_ERR_NO_FILE ), true ) ) {
		$bad = 'مدرک بارگذاری نشد؛ حجم فایل را کمتر کنید.';
	}
	if ( $bad ) {
		set_transient( 'cns_note_' . get_current_user_id(), $bad, 60 );
	} else {
		$refund->update_meta_data( CNS_REFUND, $new );
		'paid' === $new['state'] ? $refund->delete_meta_data( '_cns_refund_open' ) : $refund->update_meta_data( '_cns_refund_open', '1' );
		$refund->save_meta_data();
		$say = cns_refund_states()[ $new['state'] ] . ( $new['ref'] ? '، پیگیری ' . $new['ref'] : '' ) . ( $new['file'] !== $old['file'] ? '، با مدرک تازه' : '' );
		$order->add_order_note( 'بازپرداخت ' . wp_strip_all_tags( wc_price( $refund->get_amount() ) ) . ': ' . $say, 0, true );
		cns_money_log( 'refund_updated', $order, $say, $refund->get_amount() );
	}
	wp_safe_redirect( $order->get_edit_order_url() );
	exit;
} );

add_action( 'admin_post_cns_refund_doc', function () {
	$refund = cns_refund_asked( 'cns_refund_doc_' );
	$file   = cns_refund_info( $refund )['file'];
	$path   = $file && function_exists( 'cncr_path' ) ? cncr_path( $file ) : '';
	if ( ! $path ) {
		wp_die( 'مدرکی پیدا نشد.', '', array( 'response' => 404 ) );
	}
	$ext = cncr_real_type( $path );
	do_action( 'classicnav_audit', 'refund_viewed', array( 'note' => 'سفارش ' . $refund->get_parent_id() ) );
	while ( ob_get_level() ) {
		ob_end_clean();
	}
	nocache_headers();
	header( 'Cache-Control: no-store, private, max-age=0' );
	header( 'Content-Type: ' . ( cncr_types()[ $ext ] ?? 'application/octet-stream' ) );
	header( 'Content-Length: ' . filesize( $path ) );
	header( 'Content-Disposition: ' . ( $ext && 'pdf' !== $ext ? 'inline' : 'attachment' ) . '; filename="refund-' . $refund->get_id() . '.' . ( $ext ? $ext : 'bin' ) . '"' );
	header( 'X-Content-Type-Options: nosniff' );
	header( "Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox" );
	readfile( $path ); // phpcs:ignore
	exit;
} );

/* ---- هشدار مالی در پیشخوان: تراکنش نامشخص و بازپرداخت واریزنشده ---- */

add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'edit_shop_orders' ) ) {
		return;
	}
	$bank = array_values( array_unique( array_map( 'intval', apply_filters( 'cns_desk_review_ids', array() ) ) ) );
	$back = cns_refunds_open();
	$link = function ( array $ids ) {
		$out = array();
		foreach ( array_slice( $ids, 0, 5 ) as $id ) {
			$order = wc_get_order( $id );
			$out[] = $order ? '<a href="' . esc_url( $order->get_edit_order_url() ) . '">سفارش ' . esc_html( cns_fa_digits( $order->get_order_number() ) ) . '</a>' : '';
		}
		return implode( '، ', array_filter( $out ) ) . ( count( $ids ) > 5 ? ' و ' . cns_fa_digits( count( $ids ) - 5 ) . ' سفارش دیگر' : '' );
	};
	if ( $bank ) {
		echo '<div class="notice notice-error"><p><strong>' . esc_html( cns_fa_digits( count( $bank ) ) ) . ' تراکنش بانکی نیاز به پیگیری دارد:</strong> ' . $link( $bank ) . '. نتیجه را در پنل درگاه ببینید و پرونده را در صفحه‌ی همان سفارش ببندید. <a href="' . esc_url( cns_desk_url( array( 'g' => 'review' ) ) ) . '">میز سفارش‌ها</a></p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	if ( $back && cns_can_money() ) {
		echo '<div class="notice notice-warning"><p><strong>' . esc_html( cns_fa_digits( count( $back ) ) ) . ' بازپرداخت هنوز واریز نشده است:</strong> ' . $link( $back ) . '.</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
} );
