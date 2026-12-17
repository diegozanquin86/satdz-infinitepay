<?php
/**
 * Plugin Name: Payment Gateway for InfinitePay
 * Description: Meio de pagamento InfinitePay (Checkout Integrado) para WooCommerce. Redireciona o cliente para o checkout da InfinitePay e confirma o pagamento de volta na loja.
 * Version:     1.5.1
 * Author:      Diego ZANQUIN
 * Author URI:  https://satdzz.com.br
 * License:     GPLv2 or later
 * Crédito da base original: Flavio.
 * Text Domain: satdz-payment-gateway
 * Requires Plugins: woocommerce
 * WC requires at least: 6.0
 * Requires PHP: 7.4
 * Requires at least: 6.0
 *
 * @package SATDPAGA_InfinitePay
 */

defined( 'ABSPATH' ) || exit;

define( 'SATDPAGA_VERSION', '1.5.1' );
define( 'SATDPAGA_FILE', __FILE__ );
define( 'SATDPAGA_PATH', plugin_dir_path( __FILE__ ) );
define( 'SATDPAGA_URL', plugin_dir_url( __FILE__ ) );


/**
 * Verifica se o WooCommerce está ativo antes de carregar o gateway.
 */
add_action( 'plugins_loaded', 'satdpaga_init', 11 );

function satdpaga_init() {
	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p>';
			esc_html_e( 'O plugin "InfinitePay para WooCommerce" requer o WooCommerce ativo.', 'satdz-payment-gateway' );
			echo '</p></div>';
		} );
		return;
	}

	require_once SATDPAGA_PATH . 'includes/class-wc-infinitepay-api.php';
	require_once SATDPAGA_PATH . 'includes/class-wc-infinitepay-gateway.php';

	// Registra o gateway no WooCommerce.
	add_filter( 'woocommerce_payment_gateways', function ( $gateways ) {
		$gateways[] = 'SATDPAGA_InfinitePay_Gateway';
		return $gateways;
	} );

	// Show verified Pix receipts without altering the native accounting total.
	add_filter( 'woocommerce_get_order_item_totals', function ( $rows, $order ) {
		if ( ! $order instanceof WC_Order || ! in_array( $order->get_payment_method(), array( 'satdpaga_infinitepay', 'infinitepay' ), true ) ) {
			return $rows;
		}
		return satdpaga_gateway()->display_pix_order_totals( $rows, $order );
	}, 20, 2 );
	add_action( 'woocommerce_admin_order_totals_after_total', function ( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( $order instanceof WC_Order && in_array( $order->get_payment_method(), array( 'satdpaga_infinitepay', 'infinitepay' ), true ) ) {
			satdpaga_gateway()->display_admin_pix_totals( $order_id );
			satdpaga_gateway()->display_refund_assistance( $order_id );
		}
	}, 20 );

	// Native order actions use WooCommerce's existing admin nonce and permissions.
	add_filter( 'woocommerce_order_actions', function ( $actions, $order = null ) {
		if ( $order instanceof WC_Order && current_user_can( 'manage_woocommerce' ) && current_user_can( 'edit_shop_orders' ) && in_array( $order->get_payment_method(), array( 'satdpaga_infinitepay', 'infinitepay' ), true ) && $order->get_transaction_id() ) {
			$actions['satdpaga_refund_diagnostic'] = __( 'Consultar InfinitePay (diagnóstico)', 'satdz-payment-gateway' );
			$actions['satdpaga_record_external_refund'] = __( 'Confirmo estorno integral externo — registrar no WooCommerce', 'satdz-payment-gateway' );
		}
		return $actions;
	}, 20, 2 );
	add_action( 'woocommerce_order_action_satdpaga_refund_diagnostic', function ( $order ) {
		satdpaga_gateway()->diagnose_refund_status( $order );
	} );

	add_action( 'woocommerce_order_action_satdpaga_record_external_refund', function ( $order ) {
		satdpaga_gateway()->record_external_refund( $order );
	} );

	// Direct refund verification: logged-in admin AJAX only; no public endpoint.
	add_action( 'admin_enqueue_scripts', 'satdpaga_enqueue_refund_admin' );
	add_action( 'wp_ajax_satdpaga_verify_refund', 'satdpaga_ajax_verify_refund' );
	add_action( 'wp_ajax_satdpaga_confirm_refund', 'satdpaga_ajax_confirm_refund' );

	// Register callbacks independently of checkout gateway instantiation.
	add_action( 'woocommerce_api_satdpaga_callback', function () { satdpaga_gateway()->handle_callback(); } );
	// Compatibility for previously issued payment links. New links use the prefixed endpoint.
	add_action( 'woocommerce_api_wc_infinitepay', function () { satdpaga_gateway()->handle_callback(); } );
	add_action( 'template_redirect', function () {
		if ( is_order_received_page() ) satdpaga_gateway()->maybe_process_return();
	}, 1 );
	add_action( 'wp_enqueue_scripts', function () {
		if ( is_order_received_page() ) wp_enqueue_style( 'satdpaga-return', SATDPAGA_URL . 'assets/return.css', array(), SATDPAGA_VERSION );
	} );
	add_action( 'woocommerce_before_thankyou', function ( $id ) { satdpaga_gateway()->render_confirmation( $id ); }, 5 );
	add_action( 'woocommerce_thankyou_satdpaga_infinitepay', function ( $id ) { satdpaga_gateway()->render_confirmation( $id ); }, 5 );
	add_action( 'satdpaga_retry', function ( $id, $tx, $slug, $attempt ) { satdpaga_gateway()->retry_payment( $id, $tx, $slug, $attempt ); }, 10, 4 );
	// Consume already scheduled retries from the previous edition only.
	add_action( 'wc_infinitepay_retry', function ( $id, $tx, $slug, $attempt ) { satdpaga_gateway()->retry_payment( $id, $tx, $slug, $attempt ); }, 10, 4 );

}

/**
 * Link "Configurações" na lista de plugins.
 */
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	$url = admin_url( 'admin.php?page=wc-settings&tab=checkout&section=satdpaga_infinitepay' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Configurações', 'satdz-payment-gateway' ) . '</a>' );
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

	require_once SATDPAGA_PATH . 'includes/class-wc-infinitepay-blocks.php';

	add_action(
		'woocommerce_blocks_payment_method_type_registration',
		function ( \Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $registry ) {
			$registry->register( new SATDPAGA_InfinitePay_Blocks_Support() );
		}
	);
} );

function satdpaga_gateway() {
	static $gateway;
	if ( ! $gateway ) {
		$gateways = WC()->payment_gateways()->payment_gateways();
		$gateway = $gateways['satdpaga_infinitepay'] ?? new SATDPAGA_InfinitePay_Gateway();
	}
	return $gateway;
}

/** Load the small admin-only control on classic and HPOS order edit screens. */
function satdpaga_enqueue_refund_admin() {
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->id, array( 'shop_order', 'woocommerce_page_wc-orders' ), true ) || ! current_user_can( 'manage_woocommerce' ) ) return;
	wp_enqueue_script( 'satdpaga-refund-admin', SATDPAGA_URL . 'assets/refund-admin.js', array( 'jquery' ), SATDPAGA_VERSION, true );
	wp_localize_script( 'satdpaga-refund-admin', 'satdpagaRefundAdmin', array(
		'checking'    => __( 'Consultando InfinitePay…', 'satdz-payment-gateway' ),
		'recording'   => __( 'Registrando reembolso no WooCommerce…', 'satdz-payment-gateway' ),
		'cancelled'   => __( 'Confirmação cancelada. Nenhum reembolso registrado.', 'satdz-payment-gateway' ),
		'networkError'=> __( 'Não foi possível concluir a solicitação. Confira o pedido antes de tentar novamente.', 'satdz-payment-gateway' ),
	) );
}

/** Shared order-specific nonce and capability gate for both requests. */
function satdpaga_refund_ajax_order() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The order ID is needed to verify its specific nonce immediately below.
	$id = isset( $_POST['order_id'] ) && is_scalar( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;
	if ( ! $id || ! check_ajax_referer( 'satdpaga_refund_' . $id, 'nonce', false ) || ! current_user_can( 'manage_woocommerce' ) || ! current_user_can( 'edit_shop_orders' ) || ! current_user_can( 'edit_shop_order', $id ) ) {
		wp_send_json_error( array( 'message' => __( 'Permissão ou sessão inválida. Atualize o pedido.', 'satdz-payment-gateway' ) ), 403 );
	}
	$order = wc_get_order( $id );
	if ( ! $order instanceof WC_Order || ! in_array( $order->get_payment_method(), array( 'satdpaga_infinitepay', 'infinitepay' ), true ) ) {
		wp_send_json_error( array( 'message' => __( 'Pedido incompatível com InfinitePay.', 'satdz-payment-gateway' ) ), 400 );
	}
	return $order;
}

function satdpaga_ajax_verify_refund() {
	$order = satdpaga_refund_ajax_order();
	$result = satdpaga_gateway()->diagnose_refund_status( $order );
	if ( is_wp_error( $result ) ) wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
	if ( true !== $result ) wp_send_json_error( array( 'message' => __( 'Consulta indisponível. Nenhum reembolso registrado.', 'satdz-payment-gateway' ) ), 400 );
	$amount = 'R$ ' . number_format_i18n( (float) $order->get_total(), 2 );
	/* translators: %s: full amount paid in BRL. */
	$message = sprintf( __( 'A InfinitePay não informa mais o pagamento como confirmado. Isso não comprova estorno. Confirma que já devolveu integralmente %s na InfinitePay? Ao confirmar, o reembolso será registrado somente no WooCommerce. Nenhum dinheiro será devolvido novamente e o estoque não será reposto.', 'satdz-payment-gateway' ), $amount );
	wp_send_json_success( array( 'confirmation' => $message ) );
}

function satdpaga_ajax_confirm_refund() {
	$order = satdpaga_refund_ajax_order();
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce and permissions are verified by satdpaga_refund_ajax_order above.
	$confirmed = isset( $_POST['confirmed'] ) && is_string( $_POST['confirmed'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['confirmed'] ) );
	if ( ! $confirmed ) wp_send_json_error( array( 'message' => __( 'Confirmação explícita necessária.', 'satdz-payment-gateway' ) ), 400 );
	if ( true !== satdpaga_gateway()->record_external_refund( $order ) ) {
		wp_send_json_error( array( 'message' => __( 'Registro não concluído. Confira as observações e os reembolsos do pedido antes de tentar novamente.', 'satdz-payment-gateway' ) ), 400 );
	}
	wp_send_json_success( array( 'message' => __( 'Reembolso registrado no WooCommerce. Nenhuma nova devolução foi solicitada.', 'satdz-payment-gateway' ) ) );
}
