<?php
/**
 * Plugin Name: Gateway de Pagamentos para InfinitePay e WooCommerce
 * Description: Meio de pagamento InfinitePay (Checkout Integrado) para WooCommerce. Redireciona o cliente para o checkout da InfinitePay e confirma o pagamento de volta na loja.
 * Version:     1.4.0
 * Author:      Diego ZANQUIN
 * Author URI:  https://satdzz.com.br
 * License:     GPLv2 or later
 * Crédito da base original: Flavio.
 * Text Domain: gateway-de-pagamentos-para-infinitepay-e-woocommerce
 * Domain Path: /languages
 * Requires Plugins: woocommerce
 * WC requires at least: 6.0
 * Requires PHP: 7.4
 * Requires at least: 6.0
 *
 * @package WC_InfinitePay
 */

defined( 'ABSPATH' ) || exit;

define( 'WC_INFINITEPAY_VERSION', '1.4.0' );
define( 'WC_INFINITEPAY_FILE', __FILE__ );
define( 'WC_INFINITEPAY_PATH', plugin_dir_path( __FILE__ ) );
define( 'WC_INFINITEPAY_URL', plugin_dir_url( __FILE__ ) );


/**
 * Verifica se o WooCommerce está ativo antes de carregar o gateway.
 */
add_action( 'plugins_loaded', 'wc_infinitepay_init', 11 );

function wc_infinitepay_init() {
	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p>';
			esc_html_e( 'O plugin "InfinitePay para WooCommerce" requer o WooCommerce ativo.', 'gateway-de-pagamentos-para-infinitepay-e-woocommerce' );
			echo '</p></div>';
		} );
		return;
	}

	require_once WC_INFINITEPAY_PATH . 'includes/class-wc-infinitepay-api.php';
	require_once WC_INFINITEPAY_PATH . 'includes/class-wc-infinitepay-gateway.php';

	// Registra o gateway no WooCommerce.
	add_filter( 'woocommerce_payment_gateways', function ( $gateways ) {
		$gateways[] = 'WC_InfinitePay_Gateway';
		return $gateways;
	} );

	// Register callbacks independently of checkout gateway instantiation.
	add_action( 'woocommerce_api_wc_infinitepay', function () { wc_infinitepay_gateway()->handle_callback(); } );
	add_action( 'template_redirect', function () {
		if ( is_order_received_page() ) wc_infinitepay_gateway()->maybe_process_return();
	}, 1 );
	add_action( 'wp_enqueue_scripts', function () {
		if ( is_order_received_page() ) wp_enqueue_style( 'wc-infinitepay-return', WC_INFINITEPAY_URL . 'assets/return.css', array(), WC_INFINITEPAY_VERSION );
	} );
	add_action( 'woocommerce_before_thankyou', function ( $id ) { wc_infinitepay_gateway()->render_confirmation( $id ); }, 5 );
	add_action( 'woocommerce_thankyou_infinitepay', function ( $id ) { wc_infinitepay_gateway()->render_confirmation( $id ); }, 5 );
	add_action( 'wc_infinitepay_retry', function ( $id, $tx, $slug, $attempt ) { wc_infinitepay_gateway()->retry_payment( $id, $tx, $slug, $attempt ); }, 10, 4 );

	load_plugin_textdomain( 'gateway-de-pagamentos-para-infinitepay-e-woocommerce', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}

/**
 * Link "Configurações" na lista de plugins.
 */
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	$url = admin_url( 'admin.php?page=wc-settings&tab=checkout&section=infinitepay' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Configurações', 'gateway-de-pagamentos-para-infinitepay-e-woocommerce' ) . '</a>' );
	return $links;
} );

/**
 * Compatibilidade com HPOS (High-Performance Order Storage).
 */
add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}
} );

/**
 * Suporte ao checkout em blocos (Cart & Checkout Blocks).
 */
add_action( 'woocommerce_blocks_loaded', function () {
	if ( ! class_exists( \Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType::class ) ) {
		return;
	}

	require_once WC_INFINITEPAY_PATH . 'includes/class-wc-infinitepay-blocks.php';

	add_action(
		'woocommerce_blocks_payment_method_type_registration',
		function ( \Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $registry ) {
			$registry->register( new WC_InfinitePay_Blocks_Support() );
		}
	);
} );

function wc_infinitepay_gateway() {
	static $gateway;
	if ( ! $gateway ) {
		$gateways = WC()->payment_gateways()->payment_gateways();
		$gateway = $gateways['infinitepay'] ?? new WC_InfinitePay_Gateway();
	}
	return $gateway;
}
