<?php
defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * نمایش کارت به کارت در صفحه‌ی پرداخت بلوکی ووکامرس.
 */
final class CNCR_Blocks extends AbstractPaymentMethodType {
	protected $name = 'cncr';

	public function initialize() {
		$this->settings = get_option( 'woocommerce_cncr_settings', array() );
	}

	public function is_active() {
		return 'yes' === ( $this->settings['enabled'] ?? 'yes' ) && '' !== trim( (string) ( $this->settings['card_number'] ?? '' ) );
	}

	public function get_payment_method_script_handles() {
		wp_register_script(
			'cncr-blocks',
			plugins_url( 'blocks.js', __FILE__ ),
			array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities' ),
			'1.1.0',
			true
		);
		return array( 'cncr-blocks' );
	}

	public function get_payment_method_data() {
		return array(
			'title'       => $this->settings['title'] ?? 'کارت به کارت',
			'description' => $this->settings['description'] ?? '',
		);
	}
}
