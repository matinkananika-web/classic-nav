<?php
defined( 'ABSPATH' ) || exit;

/**
 * روش پرداخت آنلاین زیبال.
 */
class CNZB_Gateway extends WC_Payment_Gateway {

	public function __construct() {
		$this->id                 = CNZB_ID;
		$this->method_title       = 'پرداخت آنلاین زیبال';
		$this->method_description = 'خریدار مستقیم به درگاه بانکی می‌رود و پرداخت موفق، خودکار و از سمت سرور تأیید می‌شود.';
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
		$text              = cnzb_options();
		$this->form_fields = array(
			'enabled'     => array( 'title' => 'فعال', 'type' => 'checkbox', 'label' => 'پرداخت آنلاین با زیبال فعال باشد', 'default' => 'no' ),
			'mode'        => array(
				'title'       => 'حالت',
				'type'        => 'select',
				'options'     => array( 'test' => 'آزمایشی (بدون پول واقعی)', 'live' => 'واقعی' ),
				'default'     => 'test',
				'description' => 'در حالت آزمایشی، این روش را فقط مدیر فروشگاه می‌بیند، مگر آنکه سایت برای موتورهای جست‌وجو بسته باشد؛ تا هیچ مشتری‌ای با پرداخت ساختگی خرید نکند.',
			),
			'merchant'    => array(
				'title'             => 'کد مرچنت',
				'type'              => 'text',
				'default'           => '',
				'description'       => 'کد مرچنت خودتان از پنل زیبال. فقط در حالت «واقعی» به کار می‌رود و در حالت آزمایشی، مرچنت عمومی زیبال جای آن را می‌گیرد.',
				'custom_attributes' => array( 'dir' => 'ltr', 'autocomplete' => 'off' ),
			),
			'title'       => array( 'title' => 'عنوان در صفحه‌ی پرداخت', 'type' => 'text', 'default' => $text['title'] ),
			'description' => array( 'title' => 'توضیح زیر عنوان', 'type' => 'textarea', 'default' => $text['description'] ),
		);
	}

	public function validate_merchant_field( $key, $value ) {
		$value = trim( sanitize_text_field( wp_unslash( (string) $value ) ) );
		if ( '' !== $value && ! cnzb_merchant_ok( $value ) ) {
			WC_Admin_Settings::add_error( 'کد مرچنت درست نیست و مقدار قبلی ماند. کد خودتان را از پنل زیبال بردارید؛ کد آزمایشی «zibal» در حالت واقعی پذیرفته نمی‌شود.' );
			return $this->get_option( 'merchant' );
		}
		return $value;
	}

	public function is_available() {
		if ( ! parent::is_available() || cnzb_rials( 1, get_woocommerce_currency() ) < 1 ) {
			return false;
		}
		if ( 'live' === $this->get_option( 'mode' ) ) {
			return cnzb_merchant_ok( trim( (string) $this->get_option( 'merchant' ) ) );
		}
		return current_user_can( 'manage_woocommerce' ) || ! (int) get_option( 'blog_public' );
	}

	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		cns_hold_start( $order );
		$order->update_status( 'cn-pay', 'منتظر پرداخت آنلاین.' );
		WC()->cart->empty_cart();
		// سفارش ثبت شده و کالا کنار گذاشته شده است؛ اگر درگاه همین لحظه جواب ندهد، خریدار از صفحه‌ی سفارش ادامه می‌دهد.
		$to = cnzb_start( $order );
		return array(
			'result'   => 'success',
			'redirect' => is_wp_error( $to ) ? add_query_arg( 'cn', 'gate', $this->get_return_url( $order ) ) : $to,
		);
	}

	public function admin_options() {
		parent::admin_options();
		cnzb_admin_help();
	}
}
