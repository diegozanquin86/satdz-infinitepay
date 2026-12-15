<?php
/**
 * Cliente HTTP para a API do Checkout Integrado da InfinitePay.
 *
 * @package SATDPAGA_InfinitePay
 */

defined( 'ABSPATH' ) || exit;

class SATDPAGA_InfinitePay_API {

	const BASE_URL = 'https://api.checkout.infinitepay.io';

	/** @var string InfiniteTag (handle) sem o "$". */
	protected $handle;

	/** @var string Chave de API (opcional), enviada como X-Api-Key. */
	protected $api_key;

	/** @var callable|null Função de log opcional. */
	protected $logger;

	public function __construct( $handle, $api_key = '', $logger = null ) {
		$this->handle  = ltrim( (string) $handle, '$' );
		$this->api_key = trim( (string) $api_key );
		$this->logger  = $logger;
	}

	/**
	 * Cria um link de pagamento.
	 *
	 * @param array $args order_nsu, redirect_url, webhook_url, items, customer, address.
	 * @return array|WP_Error Resposta decodificada ou WP_Error.
	 */
	public function create_link( array $args ) {
		$body = array(
			'handle'       => $this->handle,
			'order_nsu'    => (string) $args['order_nsu'],
			'redirect_url' => $args['redirect_url'],
			'items'        => $args['items'],
		);

		if ( ! empty( $args['webhook_url'] ) ) {
			$body['webhook'] = array( 'url' => $args['webhook_url'], 'events' => array( 'paid', 'refunded' ) );
		}
		if ( ! empty( $args['customer'] ) ) {
			$body['customer'] = $args['customer'];
		}
		if ( ! empty( $args['address'] ) ) {
			$body['address'] = $args['address'];
		}

		if ( '' !== $this->api_key ) {
			$body['options'] = array( 'single_payment' => true );
			if ( isset( $args['pix_discount_bps'] ) && is_int( $args['pix_discount_bps'] ) && $args['pix_discount_bps'] > 0 && $args['pix_discount_bps'] < 10000 ) {
				$body['options']['discounts'] = array( 'pix' => $args['pix_discount_bps'] / 100 );
			}
			if ( isset( $args['assured_installments'] ) && is_int( $args['assured_installments'] ) && $args['assured_installments'] >= 0 && $args['assured_installments'] <= 12 ) {
				$body['options']['assured_installments'] = $args['assured_installments'];
			}
			if ( isset( $args['pix_enabled'] ) && is_bool( $args['pix_enabled'] ) ) {
				$body['options']['payment_methods_enabled'] = $args['pix_enabled'] ? array( 'credit_card', 'pix' ) : array( 'credit_card' );
			}
			if ( isset( $args['validity_hours'] ) && in_array( $args['validity_hours'], array( 1, 24, 72, 168 ), true ) ) {
				$body['options']['valid_until'] = gmdate( 'c', time() + $args['validity_hours'] * 3600 );
			}
			if ( isset( $args['require_delivery_address'] ) && is_bool( $args['require_delivery_address'] ) ) {
				$body['options']['require_delivery_address'] = $args['require_delivery_address'];
			}
		}
		$delivery = $body['options']['require_delivery_address'] ?? null;
		$this->log( sprintf( 'Checkout: API Key enviada=%s; endereço de entrega=%s; campos de endereço enviados=%s.',
			'' !== $this->api_key ? 'sim' : 'não',
			null === $delivery ? 'configuração da conta' : ( $delivery ? 'solicitar' : 'dispensar' ),
			empty( $body['address'] ) ? 'nenhum' : implode( ', ', array_keys( $body['address'] ) )
		) );
		return $this->request( 'POST', '/links', $body );
	}

	/**
	 * Verifica o status de um pagamento.
	 *
	 * @param string $order_nsu       Número do pedido enviado na criação do link.
	 * @param string $transaction_nsu Identificador da transação retornado no callback.
	 * @param string $slug            Slug do link retornado no callback.
	 * @return array|WP_Error
	 */
	public function payment_check( $order_nsu, $transaction_nsu, $slug = '' ) {
		$body = array(
			'handle'          => $this->handle,
			'order_nsu'       => (string) $order_nsu,
			'transaction_nsu' => (string) $transaction_nsu,
		);

		if ( $slug ) {
			$body['slug'] = (string) $slug;
		}

		return $this->request( 'POST', '/payment_check', $body );
	}

	/**
	 * Executa a requisição HTTP e decodifica o JSON.
	 *
	 * @return array|WP_Error
	 */
	protected function request( $method, $endpoint, array $body ) {
		$url = self::BASE_URL . $endpoint;

		$this->log( sprintf( 'Requisição %s %s', $method, $endpoint ) );

		$headers = array(
			'Content-Type' => 'application/json',
			'Accept'       => 'application/json',
		);
		if ( '' !== $this->api_key ) {
			$headers['X-Api-Key'] = $this->api_key;
		}

		$response = wp_remote_request( $url, array(
			'method'  => $method,
			'timeout' => 12,
			'redirection' => 0,
			'headers' => $headers,
			'body'    => wp_json_encode( $body ),
		) );

		if ( is_wp_error( $response ) ) {
			$this->log( 'Erro de conexão com a InfinitePay.' );
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$raw  = wp_remote_retrieve_body( $response );
		$data = json_decode( $raw, true );

		$this->log( sprintf( 'Resposta HTTP %d para %s', $code, $endpoint ) );

		if ( $code < 200 || $code >= 300 ) {
			/* translators: %d: HTTP response status code. */
			return new WP_Error( 'satdpaga_http_error', sprintf( __( 'A InfinitePay retornou o status HTTP %d.', 'satdz-payment-gateway' ), $code ) );
		}

		if ( ! is_array( $data ) ) {
			return new WP_Error( 'satdpaga_invalid_json', __( 'Resposta inválida da InfinitePay.', 'satdz-payment-gateway' ) );
		}

		return $data;
	}

	protected function log( $message ) {
		if ( is_callable( $this->logger ) ) {
			call_user_func( $this->logger, $message );
		}
	}
}
