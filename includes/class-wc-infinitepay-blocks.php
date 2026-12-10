<?php
/**
 * Integração do gateway InfinitePay com o checkout em blocos do WooCommerce.
 *
 * @package SATDPAGA_InfinitePay
 */

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

final class SATDPAGA_InfinitePay_Blocks_Support extends AbstractPaymentMethodType {

	protected $name = 'satdpaga_infinitepay';

	/** @var array */
	protected $settings;

	public function initialize() {
		$this->settings = get_option( 'woocommerce_satdpaga_infinitepay_settings', array() );
	}

	public function is_active() {
		return 'BRL' === get_woocommerce_currency() && ! empty( $this->settings['enabled'] ) && 'yes' === $this->settings['enabled'] && ! empty( $this->settings['handle'] );
	}

	public function get_payment_method_script_handles() {
		$handle = 'satdpaga-blocks';

		wp_register_script(
			$handle,
			SATDPAGA_URL . 'assets/js/blocks.js',
			array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities', 'wp-i18n' ),
			SATDPAGA_VERSION,
			true
		);

		return array( $handle );
	}

	public function get_payment_method_data() {
		return array(
			'title'       => isset( $this->settings['title'] ) ? $this->settings['title'] : __( 'InfinitePay', 'satdz-payment-gateway' ),
			'description' => isset( $this->settings['description'] ) ? $this->settings['description'] : '',
			'supports'    => array( 'products' ),
		);
	}
}
