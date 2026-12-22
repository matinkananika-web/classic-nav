<?php
defined( 'ABSPATH' ) || exit;

/**
 * روش پرداخت کارت به کارت.
 */
class CNCR_Gateway extends WC_Payment_Gateway {

	public function __construct() {
		$this->id                 = 'cncr';
		$this->method_title       = 'کارت به کارت با رسید';
		$this->method_description = 'خریدار بعد از ثبت سفارش شماره‌ی کارت را می‌بیند و عکس رسید را بارگذاری می‌کند. سفارش تا بررسی رسید «در انتظار بررسی» می‌ماند و کالا برای دیگران رزرو است.';
		$this->has_fields         = false;
		$this->supports           = array( 'products' );

		$this->init_form_fields();
		$this->init_settings();

		$this->title       = $this->get_option( 'title' );
		$this->description = $this->get_option( 'description' );
		$this->enabled     = $this->get_option( 'enabled' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	public function init_form_fields() {
		$this->form_fields = array(
			'enabled'     => array(
				'title'   => 'فعال',
				'type'    => 'checkbox',
				'label'   => 'پرداخت کارت به کارت فعال باشد',
				'default' => 'yes',
			),
			'title'       => array(
				'title'   => 'عنوان در صفحه‌ی پرداخت',
				'type'    => 'text',
				'default' => 'کارت به کارت',
			),
			'description' => array(
				'title'   => 'توضیح زیر عنوان',
				'type'    => 'textarea',
				'default' => 'بعد از ثبت سفارش، شماره‌ی کارت را می‌بینید. مبلغ را واریز کنید و عکس رسید را همان‌جا بفرستید.',
			),
			'card_number' => array(
				'title'       => 'شماره‌ی کارت',
				'type'        => 'text',
				'description' => 'به همان شکلی که می‌خواهید دیده شود، مثل 6037 9900 0000 0000. تا شماره‌ی کارت خالی باشد، این روش به خریدار نشان داده نمی‌شود.',
			),
			'card_holder' => array(
				'title' => 'نام صاحب کارت',
				'type'  => 'text',
			),
			'bank'        => array(
				'title' => 'بانک',
				'type'  => 'text',
			),
			'confirm_first' => array(
				'title'       => 'اول تأیید موجودی',
				'type'        => 'checkbox',
				'label'       => 'شماره‌ی کارت بعد از تأیید شما نشان داده شود',
				'default'     => 'yes',
				'description' => 'مثل سایت فعلی: خریدار اول «در انتظار تأیید موجودی» را می‌بیند. در صفحه‌ی سفارش دکمه‌ی «موجودی تأیید شد» را بزنید تا شماره‌ی کارت را ببیند.',
			),
			'cancel_days' => array(
				'title'       => 'لغو خودکار بعد از (روز)',
				'type'        => 'number',
				'default'     => '2',
				'description' => 'فقط وقتی «هسته‌ی فروشگاه» خاموش باشد. مهلت‌ها در «ووکامرس › فروشگاه کلاسیک ناو» تنظیم می‌شوند.',
			),
		);
	}

	/** بدون شماره‌ی کارت، خریدار نمی‌داند پول را کجا بزند؛ پس این روش دیده نمی‌شود. */
	public function is_available() {
		return '' !== trim( (string) $this->get_option( 'card_number' ) ) && parent::is_available();
	}

	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		$order->update_status( apply_filters( 'cncr_new_order_status', 'on-hold', $order ), 'منتظر رسید کارت به کارت.' );
		WC()->cart->empty_cart();
		return array(
			'result'   => 'success',
			'redirect' => $this->get_return_url( $order ),
		);
	}
}
