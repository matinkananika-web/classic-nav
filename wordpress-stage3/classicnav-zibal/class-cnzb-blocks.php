<?php
defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * نمایش زیبال در صفحه‌ی پرداخت بلوکی ووکامرس.
 */
final class CNZB_Blocks extends AbstractPaymentMethodType {
	protected $name = CNZB_ID;

	public function initialize() {
		$this->settings = cnzb_options();
	}
	public function is_active() {
		$gateway = WC()->payment_gateways()->payment_gateways()[ CNZB_ID ] ?? null;
		return $gateway && $gateway->is_available();
	}
	public function get_payment_method_script_handles() {
		wp_register_script( 'cnzb-blocks', plugins_url( 'blocks.js', __FILE__ ), array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities' ), CNZB_VERSION, true );
		return array( 'cnzb-blocks' );
	}
	public function get_payment_method_data() {
		return array( 'title' => $this->settings['title'], 'description' => $this->settings['description'] );
	}
}
