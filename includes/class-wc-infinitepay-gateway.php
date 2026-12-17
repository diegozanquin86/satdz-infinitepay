<?php
/**
 * Gateway de pagamento InfinitePay (Checkout Integrado / redirecionamento).
 *
 * @package SATDPAGA_InfinitePay
 */

defined( 'ABSPATH' ) || exit;

class SATDPAGA_InfinitePay_Gateway extends WC_Payment_Gateway {

	/** @var string Endpoint interno da WC API usado para retorno e webhook. */
	const CALLBACK = 'satdpaga_callback';
	protected $handle = '';
	protected $api_key = '';
	protected $debug = false;
	protected $logger;
	private $rendered = false;

	public function __construct() {
		$this->id                 = 'satdpaga_infinitepay';
		$this->method_title       = __( 'InfinitePay', 'satdz-payment-gateway' );
		$this->method_description = __( 'Receba pagamentos via Pix e cartão (até 12x) usando o Checkout Integrado da InfinitePay. O cliente é redirecionado para a InfinitePay e retorna à loja após pagar.', 'satdz-payment-gateway' );
		$this->has_fields         = false;
		$this->supports           = array( 'products' );

		$this->init_form_fields();
		$this->init_settings();

		$this->title       = $this->get_option( 'title' );
		$this->description = $this->get_option( 'description' );
		$this->enabled     = $this->get_option( 'enabled' );
		$this->handle      = ltrim( trim( (string) $this->get_option( 'handle' ) ), '$' );
		$this->api_key     = defined( 'SATDPAGA_API_KEY' ) ? (string) SATDPAGA_API_KEY : $this->get_option( 'api_key' );
		$this->debug       = 'yes' === $this->get_option( 'debug' );

		if ( $this->debug ) {
			$this->logger = wc_get_logger();
		}

		// Salvar configurações.
		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );

		// Retorno do cliente (redirect_url) e webhook chegam no mesmo endpoint da WC API.

	}

	/**
	 * Campos de configuração no admin.
	 */
	public function init_form_fields() {
		$this->form_fields = array(
			'enabled'     => array(
				'title'   => __( 'Ativar/Desativar', 'satdz-payment-gateway' ),
				'type'    => 'checkbox',
				'label'   => __( 'Ativar InfinitePay', 'satdz-payment-gateway' ),
				'default' => 'no',
			),
			'title'       => array(
				'title'       => __( 'Título', 'satdz-payment-gateway' ),
				'type'        => 'text',
				'description' => __( 'Nome exibido ao cliente no checkout.', 'satdz-payment-gateway' ),
				'default'     => __( 'InfinitePay (Pix e Cartão)', 'satdz-payment-gateway' ),
				'desc_tip'    => true,
			),
			'description' => array(
				'title'       => __( 'Descrição', 'satdz-payment-gateway' ),
				'type'        => 'textarea',
				'description' => __( 'Descrição exibida ao cliente no checkout.', 'satdz-payment-gateway' ),
				'default'     => __( 'Pague com Pix ou cartão de crédito em até 12x pela InfinitePay. Você será redirecionado para concluir o pagamento com segurança.', 'satdz-payment-gateway' ),
			),
			'handle'      => array(
				'title'       => __( 'InfiniteTag (handle)', 'satdz-payment-gateway' ),
				'type'        => 'text',
				'description' => esc_html__( 'Acesse sua conta InfinitePay e localize a InfiniteTag no canto superior esquerdo. Informe apenas o texto após o símbolo $.', 'satdz-payment-gateway' )
					. '<br><a href="' . esc_url( 'https://app.infinitepay.io/home' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Abrir painel da InfinitePay', 'satdz-payment-gateway' ) . '</a>'
					. '<br><span style="display:inline-block;max-width:100%;margin:12px 0 4px;padding:14px 18px;border:1px solid #c3c4c7;border-radius:8px;background:#fff;color:#1d2327;">'
					. '<span style="display:inline-block;vertical-align:middle;width:34px;height:34px;border:3px solid #a6d824;border-radius:50%;background:#242424;margin-right:10px;"></span>'
					. '<span style="display:inline-block;vertical-align:middle;"><strong style="font-size:16px;background:#e9f6bb;padding:3px 6px;border-radius:4px;">$sua_loja</strong><br><span style="font-size:12px;">Nome da sua empresa</span></span>'
					. '<br><span style="display:block;margin-top:10px;color:#3858a0;font-weight:600;">&#8593; ' . esc_html__( 'Copie somente sua_loja (sem $)', 'satdz-payment-gateway' ) . '</span>'
					. '<span style="display:block;font-size:11px;color:#50575e;">' . esc_html__( 'Exemplo ilustrativo — use a sua própria InfiniteTag.', 'satdz-payment-gateway' ) . '</span></span>',
				'default'     => '',
				'placeholder' => 'sua_loja',
				'desc_tip'    => false,
			),
			'api_key'     => array(
				'title'       => __( 'Chave de API (opcional)', 'satdz-payment-gateway' ),
				'type'        => 'password',
				'description' => esc_html__( 'Acesse o Checkout Integrado, abra Configurações > API Keys > Nova API Key. Copie a chave completa e cole neste campo.', 'satdz-payment-gateway' )
					. '<br><a href="' . esc_url( 'https://app.infinitepay.io/external-checkout#configuracoes' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Abrir configurações do Checkout Integrado', 'satdz-payment-gateway' ) . '</a>'
					. '<br><span style="display:inline-block;box-sizing:border-box;width:460px;max-width:100%;margin:12px 0 4px;padding:14px;border:1px solid #c3c4c7;border-radius:8px;background:#f6f7f7;color:#1d2327;">'
					. '<strong style="font-size:16px;">Checkout Integrado</strong><br><span style="display:block;margin:12px 0;border-bottom:1px solid #dcdcde;padding-bottom:8px;"><span style="color:#646970;">Seus Checkouts &nbsp; Documentação &nbsp; </span><strong>Configurações</strong></span>'
					. '<span style="display:block;background:#fff;padding:10px;margin:5px 0;border:1px solid #dcdcde;border-radius:6px;">Habilitar Checkout Integrado</span>'
					. '<span style="display:block;background:#fff;padding:10px;margin:5px 0;border:1px solid #dcdcde;border-radius:6px;">Etapa de endereço</span>'
					. '<span style="display:block;background:#fff;padding:10px;margin:5px 0;border:1px solid #dcdcde;border-radius:6px;">Meios de pagamento</span>'
					. '<span style="display:block;background:#fff;padding:12px;margin:5px 0;border:2px solid #72a900;border-radius:6px;"><strong>API Keys &#8592;</strong><br>Gerencie as chaves do Checkout Integrado</span>'
					. '<span style="display:block;margin-top:8px;font-weight:600;color:#3858a0;">' . esc_html__( 'Abra API Keys e selecione Nova API Key.', 'satdz-payment-gateway' ) . '</span>'
					. '<span style="display:block;font-size:11px;">' . esc_html__( 'Exemplo ilustrativo.', 'satdz-payment-gateway' ) . '</span></span>'
					. '<br>' . esc_html__( 'Guarde a chave com segurança. Não compartilhe nem publique a chave. Ela é necessária para as configurações avançadas por link. A constante SATDPAGA_API_KEY no wp-config.php tem prioridade. Enviada no cabeçalho X-Api-Key.', 'satdz-payment-gateway' ),
				'default'     => '',
				'desc_tip'    => false,
			),
			'delivery_address' => array(
				'title'       => __( 'Endereço de entrega na InfinitePay', 'satdz-payment-gateway' ),
				'type'        => 'select',
				'default'     => 'inherit',
				'options'     => array(
					'inherit' => __( 'Usar configuração da InfinitePay', 'satdz-payment-gateway' ),
					'no'      => __( 'Não solicitar novamente', 'satdz-payment-gateway' ),
					'yes'     => __( 'Solicitar endereço de entrega', 'satdz-payment-gateway' ),
				),
				'description' => __( 'Para alterar por link, é necessária uma API Key válida. Sem chave, vale a configuração da conta InfinitePay. Aplica-se a novas cobranças. Dados obrigatórios de segurança do cartão podem continuar sendo solicitados.', 'satdz-payment-gateway' ),
			),
			'prefill_address' => array(
				'title' => __( 'Preencher endereço automaticamente', 'satdz-payment-gateway' ),
				'type' => 'checkbox',
				'label' => __( 'Enviar endereço de entrega do pedido à InfinitePay', 'satdz-payment-gateway' ),
				'default' => 'no',
				'description' => __( 'Envia os campos disponíveis de pedidos brasileiros, usando cobrança quando não houver entrega física. Não exige API Key. Informe esse compartilhamento na política de privacidade da loja.', 'satdz-payment-gateway' ),
			),
			'assured_installments' => array(
				'title' => 'Parcelas com taxas assumidas pela loja',
				'type' => 'select',
				'default' => 'inherit',
				'options' => array( 'inherit' => 'Usar configuração da InfinitePay', '0' => 'Repassar todas as taxas' ) + array_combine( range( 1, 12 ), array_map( static function( $n ) { return 'Até ' . $n . 'x'; }, range( 1, 12 ) ) ),
				'description' => 'Exige API Key. Não limita o número de parcelas oferecidas.',
			),
			'pix_enabled' => array(
				'title' => 'Pix na InfinitePay',
				'type' => 'select',
				'default' => 'inherit',
				'options' => array( 'inherit' => 'Usar configuração da InfinitePay', 'yes' => 'Cartão e Pix', 'no' => 'Somente cartão' ),
				'description' => 'Exige API Key. O cartão permanece disponível.',
			),
			'link_validity' => array(
				'title' => 'Validade do link de pagamento',
				'type' => 'select',
				'default' => 'inherit',
				'options' => array( 'inherit' => 'Não definir validade', '1' => '1 hora', '24' => '24 horas', '72' => '3 dias', '168' => '7 dias' ),
				'description' => 'Exige API Key. Aplica-se a novas cobranças. Links vencidos não são recriados automaticamente; solicite um novo pedido.',
			),
			'pix_discount' => array(
				'title' => 'Desconto no Pix (%)',
				'type' => 'number',
				'default' => '0',
				'custom_attributes' => array( 'min' => '0', 'max' => '99.99', 'step' => '0.01' ),
				'description' => 'Desconto somente sobre mercadorias após cupons, sem frete ou taxas adicionais. 0 desativa o desconto por link. Exige API Key e Pix disponível. Aplica-se apenas a novas cobranças. Teste a conciliação antes de usar em produção.',
			),
			'debug'       => array(
				'title'       => __( 'Logs de depuração', 'satdz-payment-gateway' ),
				'type'        => 'checkbox',
				'label'       => __( 'Registrar eventos da InfinitePay', 'satdz-payment-gateway' ),
				'default'     => 'no',
				'description' => sprintf(
					/* translators: %s: caminho dos logs */
					__( 'Grava logs em %s (WooCommerce › Status › Logs).', 'satdz-payment-gateway' ),
					'<code>WooCommerce &gt; Status &gt; Logs</code>'
				),
			),
		);
	}

	/**
	 * Só disponibiliza o gateway se a handle estiver configurada.
	 */
	public function is_available() {
		if ( 'yes' !== $this->enabled ) {
			return false;
		}
		if ( empty( $this->handle ) ) {
			return false;
		}
		return 'BRL' === get_woocommerce_currency() && parent::is_available();
	}

	/**
	 * Processa o pagamento: cria o link na InfinitePay e redireciona o cliente.
	 *
	 * @param int $order_id
	 * @return array
	 */
	public function process_payment( $order_id ) {
		if ( ! $this->lock( $order_id ) ) {
			wc_add_notice( 'Já estamos processando este pedido. Aguarde e tente novamente.', 'error' );
			return array( 'result' => 'failure' );
		}
		try {
			return $this->create_payment( $order_id );
		} finally {
			$this->unlock( $order_id );
		}
	}

	private function create_payment( $order_id ) {
		$order = wc_get_order( $order_id );

		if ( ! $order || ! in_array( $order->get_payment_method(), array( $this->id, 'infinitepay' ), true ) ) {
			return array( 'result' => 'failure' );
		}

		$total_cents = (int) round( (float) $order->get_total() * 100 );

		if ( $order->is_paid() ) {
			return array( 'result' => 'success', 'redirect' => $this->get_return_url( $order ) );
		}
		if ( 'BRL' !== $order->get_currency() || $total_cents <= 0 || ! $order->needs_payment() ) {
			wc_add_notice( 'Pedido indisponível para pagamento pela InfinitePay.', 'error' );
			return array( 'result' => 'failure' );
		}

		// Reaproveita um link já gerado se o total não mudou e o pedido ainda não foi pago.
		$existing_url   = (string) $this->order_meta( $order, '_satdpaga_checkout_url' );
		$existing_total = (int) $this->order_meta( $order, '_satdpaga_link_total' );
		if ( $this->is_checkout_url( $existing_url ) && $existing_total === $total_cents && ! $order->is_paid() ) {
			$this->log( 'Reaproveitando link existente do pedido ' . $order->get_id() );
			if ( function_exists( 'WC' ) && WC()->cart ) {
				WC()->cart->empty_cart();
			}
			return array(
				'result'   => 'success',
				'redirect' => $existing_url,
			);
		}

		if ( $existing_url ) {
			wc_add_notice( 'Este pedido já possui uma cobrança anterior. Entre em contato com a loja antes de pagar novamente.', 'error' );
			return array( 'result' => 'failure' );
		}
		$api = new SATDPAGA_InfinitePay_API( $this->handle, $this->api_key, array( $this, 'log' ) );

		// Itens reais do pedido (produtos + frete + taxas), com o total reconciliado ao centavo.
		$items = $this->build_items( $order );

        // Referência única por cobrança e segredo independente da chave do comprador.
        $nsu = (string) $this->order_meta( $order, '_satdpaga_order_nsu' );
        $token = (string) $this->order_meta( $order, '_satdpaga_webhook_token' );
        if ( ! $nsu ) $nsu = $order->get_id() . '-' . wp_generate_uuid4();
        if ( ! $token ) $token = wp_generate_password( 48, false, false );
        $order->update_meta_data( '_satdpaga_order_nsu', $nsu );
        $order->update_meta_data( '_satdpaga_webhook_token', $token );
        $order->save();

		$delivery = $this->get_option( 'delivery_address', 'inherit' );
		$installments_option = (string) $this->get_option( 'assured_installments', 'inherit' );
		$pix_option = $this->get_option( 'pix_enabled', 'inherit' );
		$validity_option = (string) $this->get_option( 'link_validity', 'inherit' );
		$discount_text = trim( (string) $this->get_option( 'pix_discount', '0' ) );
		$discount_bps = 0;
		if ( preg_match( '/^\d{1,2}(?:\.\d{1,2})?$/D', $discount_text ) ) {
			$discount_bps = (int) round( (float) $discount_text * 100 );
		}
		if ( '' === trim( (string) $this->api_key ) || 'no' === $pix_option ) $discount_bps = 0;
		// The hosted checkout discounts the entire link. Convert the merchandise-only
		// discount to a conservative effective percentage of the full order.
		$merchandise = 0.0;
		foreach ( $order->get_items( 'line_item' ) as $item ) {
			$merchandise += (float) $item->get_total() + (float) $item->get_total_tax();
		}
		$merchandise_cents = min( $total_cents, max( 0, (int) round( $merchandise * 100 ) ) );
		$configured_bps = $discount_bps;
		$target = (int) round( $merchandise_cents * $configured_bps / 10000 );
		$target = min( $target, max( 0, $total_cents - 100 ) );
		$discount_bps = $target > 0 ? min( $configured_bps, (int) floor( $target * 10000 / $total_cents ) ) : 0;
		// Recover an exact cent when rounding permits, without exceeding the target.
		if ( $discount_bps < $configured_bps && (int) round( $total_cents * ( $discount_bps + 1 ) / 10000 ) <= $target ) $discount_bps++;
		while ( $discount_bps > 0 && (int) round( $total_cents * $discount_bps / 10000 ) > $target ) $discount_bps--;
		if ( (int) round( $total_cents * $discount_bps / 10000 ) <= 0 ) $discount_bps = 0;
		$order->update_meta_data( '_satdpaga_pix_merchandise_cents', $merchandise_cents );
		$order->update_meta_data( '_satdpaga_pix_configured_bps', $configured_bps );
		// Save the exact authorization before the request, not the current setting at confirmation.
		$order->update_meta_data( '_satdpaga_pix_discount_bps', $discount_bps );
		$order->update_meta_data( '_satdpaga_pix_discount_base', $total_cents );
		$order->update_meta_data( '_satdpaga_accounting_v145', 'yes' );
		$order->update_meta_data( '_satdpaga_accounting_v147', 'yes' );
		$order->save();
		$response = $api->create_link( array(
			'order_nsu'    => $nsu,
			'redirect_url' => $this->get_return_url( $order ),
			'webhook_url'  => $this->get_callback_url( $order, true ),
			'items'        => $items,
			'customer'     => $this->customer( $order ),
			'pix_discount_bps' => $discount_bps,
			'assured_installments' => preg_match( '/^(?:[0-9]|1[0-2])$/D', $installments_option ) ? (int) $installments_option : null,
			'pix_enabled' => in_array( $pix_option, array( 'yes', 'no' ), true ) ? 'yes' === $pix_option : null,
			'validity_hours' => in_array( $validity_option, array( '1', '24', '72', '168' ), true ) ? (int) $validity_option : null,
			'address'      => 'yes' === $this->get_option( 'prefill_address', 'no' ) ? $this->delivery_address( $order ) : array(),
			'require_delivery_address' => in_array( $delivery, array( 'yes', 'no' ), true ) ? 'yes' === $delivery : null,
		) );

		if ( is_wp_error( $response ) ) {
			$msg = $response->get_error_code();
			$this->log( 'Falha ao criar link: ' . $msg );
			wc_add_notice( __( 'Não foi possível iniciar o pagamento na InfinitePay. Tente novamente.', 'satdz-payment-gateway' ), 'error' );
			/* translators: %s: payment API error code. */
			$order->add_order_note( sprintf( __( 'Erro InfinitePay ao criar link: %s', 'satdz-payment-gateway' ), $msg ) );
			return array( 'result' => 'failure' );
		}

		$checkout_url = $this->extract_url( $response );

		if ( ! $checkout_url ) {
			$this->log( 'Resposta sem URL de checkout válida.' );
			wc_add_notice( __( 'A InfinitePay não retornou o link de pagamento. Tente novamente.', 'satdz-payment-gateway' ), 'error' );
			return array( 'result' => 'failure' );
		}

		$order->update_status( 'pending', __( 'Aguardando pagamento na InfinitePay.', 'satdz-payment-gateway' ) );
		$order->update_meta_data( '_satdpaga_order_nsu', $nsu );
		$order->update_meta_data( '_satdpaga_checkout_url', $checkout_url );
		$order->update_meta_data( '_satdpaga_link_total', $total_cents );
		$order->update_meta_data( '_satdpaga_handle', ltrim( trim( $this->handle ), '$' ) );
		$slug = $this->extract_slug( $response );
		if ( $slug ) {
			$order->update_meta_data( '_satdpaga_slug', $slug );
			$order->update_meta_data( '_satdpaga_expected_slug', $slug );
		}
		$order->save();

		// Esvazia o carrinho e redireciona para a InfinitePay.
		if ( function_exists( 'WC' ) && WC()->cart ) {
			WC()->cart->empty_cart();
		}

		return array(
			'result'   => 'success',
			'redirect' => $checkout_url,
		);
	}

	private function delivery_address( $order ) {
		// Use billing for virtual orders and shipping only when available.
		$type = $order->needs_shipping_address() && $order->get_shipping_address_1() ? 'shipping' : 'billing';
		$address = $order->get_address( $type );
		if ( 'BR' !== ( $address['country'] ?? '' ) ) { $this->log( 'Preenchimento: país do endereço ausente ou não brasileiro.' ); return array(); }
		$cep = preg_replace( '/\D/', '', (string) ( $address['postcode'] ?? '' ) );
		if ( ! preg_match( '/^\d{8}$/D', $cep ) ) { $this->log( 'Preenchimento: CEP ausente ou inválido no endereço de ' . $type . '.' ); return array(); }
		$this->log( 'Preenchimento: origem do endereço=' . $type . '.' );
		$extra = function( $field ) use ( $order, $type, $address ) {
			$value = $address[$field] ?? '';
			if ( '' === trim( (string) $value ) ) $value = $order->get_meta( '_' . $type . '_' . $field );
			return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
		};
		$data = array(
			'cep' => $cep,
			'street' => sanitize_text_field( $address['address_1'] ?? '' ),
			'number' => $extra( 'number' ),
			'neighborhood' => $extra( 'neighborhood' ),
			'city' => sanitize_text_field( $address['city'] ?? '' ),
			'state' => sanitize_text_field( $address['state'] ?? '' ),
			'complement' => sanitize_text_field( $address['address_2'] ?? '' ),
		);
		return array_filter( $data, static function( $value ) { return '' !== $value; } );
	}

	public function admin_options() {
		if ( '' === trim( (string) $this->api_key ) && ( in_array( $this->get_option( 'delivery_address', 'inherit' ), array( 'yes', 'no' ), true ) || 'inherit' !== $this->get_option( 'assured_installments', 'inherit' ) || 'inherit' !== $this->get_option( 'pix_enabled', 'inherit' ) || 'inherit' !== $this->get_option( 'link_validity', 'inherit' ) ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'InfinitePay: as configurações avançadas por link exigem uma API Key. Sem ela, vale a configuração da conta.', 'satdz-payment-gateway' ) . '</p></div>';
		}
		parent::admin_options();
	}

	private function customer( $order ) {
		$data = array_filter( array( 'name' => trim( $order->get_formatted_billing_full_name() ), 'email' => $order->get_billing_email() ) );
		$phone = preg_replace( '/\D/', '', (string) $order->get_billing_phone() );
		if ( in_array( strlen( $phone ), array( 10, 11 ), true ) ) {
			$phone = '55' . $phone;
		}
		if ( preg_match( '/^55\d{10,11}$/D', $phone ) ) {
			$data['phone_number'] = '+' . $phone;
		}
		return $data;
	}

	private function is_checkout_url( $url ) {
		if ( ! is_string( $url ) || ! filter_var( $url, FILTER_VALIDATE_URL ) ) return false;
		$parts = wp_parse_url( $url );
		$host = strtolower( $parts['host'] ?? '' );
		return 'https' === ( $parts['scheme'] ?? '' ) && ! isset( $parts['user'] ) && ! isset( $parts['pass'] ) && ( 'infinitepay.io' === $host || substr( $host, -15 ) === '.infinitepay.io' );
	}

	private function lock_name( $id ) {
		global $wpdb;
		return 'satdpaga_' . md5( $wpdb->prefix . ':' . absint( $id ) );
	}

	private function lock( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic payment lock or transaction reservation requires an uncached database operation.
		return '1' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $this->lock_name( $id ) ) );
	}

	private function unlock( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic payment lock or transaction reservation requires an uncached database operation.
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $this->lock_name( $id ) ) );
	}

	private function field( $data, $name ) {
		if ( ! isset( $data[ $name ] ) || ! is_scalar( $data[ $name ] ) ) return '';
		return substr( sanitize_text_field( (string) $data[ $name ] ), 0, 200 );
	}

	/** Read prefixed metadata first, preserving payment references from earlier editions. */
	private function order_meta( $order, $key ) {
		if ( $order->meta_exists( $key ) ) {
			return $order->get_meta( $key );
		}
		return $order->get_meta( '_infinitepay_' . substr( $key, strlen( '_satdpaga_' ) ) );
	}

	private function valid_order( $order ) {
		return $order && in_array( $order->get_payment_method(), array( $this->id, 'infinitepay' ), true ) && 'BRL' === $order->get_currency() && (string) $this->order_meta( $order, '_satdpaga_order_nsu' ) !== '';
	}

	private function authorized_order( $id, $key ) {
		$order = $id ? wc_get_order( $id ) : false;
		return $this->valid_order( $order ) && $key && hash_equals( $order->get_order_key(), $key ) ? $order : false;
	}

	public function handle_callback() {
		nocache_headers();
		$method = strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) );
		if ( 'POST' === $method ) {
			$this->process_webhook();
		} elseif ( 'GET' === $method ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- External payment return/webhook uses order key or unique token and server-side payment verification, not a WordPress session nonce.
			$query = wp_unslash( $_GET );
			$order = $this->authorized_order( absint( $this->field( $query, 'order_id' ) ), $this->field( $query, 'key' ) );
			if ( '1' === $this->field( $query, 'status' ) ) {
				if ( ! $order ) wp_send_json( array( 'error' => true ), 403 );
				wp_send_json( array( 'paid' => $order->is_paid(), 'closed' => $order->has_status( array( 'cancelled', 'refunded' ) ) ) );
			}
			if ( ! $order ) { wp_safe_redirect( wc_get_page_permalink( 'shop' ) ); exit; }
			$this->process_return( $order, $query );
		}
		wp_send_json( array( 'error' => true ), 405 );
	}

	// New links return directly to WooCommerce's own order-received page.
	public function maybe_process_return() {
		if ( ! is_order_received_page() ) return;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- External payment return/webhook uses order key or unique token and server-side payment verification, not a WordPress session nonce.
		$query = wp_unslash( $_GET );
		$order = $this->authorized_order( absint( get_query_var( 'order-received' ) ), $this->field( $query, 'key' ) );
		// WooCommerce may use a customized endpoint name.
		if ( ! $order && WC()->query ) {
			$vars = WC()->query->get_query_vars();
			if ( isset( $vars['order-received'] ) ) $order = $this->authorized_order( absint( get_query_var( $vars['order-received'] ) ), $this->field( $query, 'key' ) );
		}
		if ( ! $order ) return;
		nocache_headers();
        if ( ! headers_sent() ) header( 'Referrer-Policy: no-referrer' );
		if ( isset( $query['transaction_nsu'] ) || isset( $query['order_nsu'] ) || isset( $query['slug'] ) ) $this->process_return( $order, $query );
	}

	private function process_return( $order, $query ) {
		$nsu = $this->field( $query, 'order_nsu' );
		$tx = $this->field( $query, 'transaction_nsu' );
		$slug = $this->field( $query, 'slug' );
		if ( ( '' === $nsu || hash_equals( (string) $this->order_meta( $order, '_satdpaga_order_nsu' ), $nsu ) ) && $tx && $slug ) {
			if ( ! $this->confirm_payment( $order, $tx, $slug ) && ! $order->is_paid() ) $this->schedule_retry( $order->get_id(), $tx, $slug, 0 );
		}
		wp_safe_redirect( $this->get_return_url( $order ), 303 );
		exit;
	}

	private function process_webhook() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- External payment return/webhook uses order key or unique token and server-side payment verification, not a WordPress session nonce.
		$query = wp_unslash( $_GET );
        $raw = file_get_contents( 'php://input', false, null, 0, 65537 );
        if ( false === $raw || strlen( $raw ) > 65536 ) wp_send_json( array( 'success' => false ), 413 );
        $payload = json_decode( $raw, true );
        $order = wc_get_order( absint( $this->field( $query, 'order_id' ) ) );
        if ( ! $this->valid_order( $order ) ) wp_send_json( array( 'success' => false ), 403 );
        $token = (string) $this->order_meta( $order, '_satdpaga_webhook_token' );
        // Links anteriores à atualização continuam válidos sem regenerar a cobrança.
        $provided = $this->field( $query, $token ? 'token' : 'key' );
        if ( ! $provided || ! hash_equals( $token ?: $order->get_order_key(), $provided ) ) wp_send_json( array( 'success' => false ), 403 );
		$this->log( sprintf( 'Webhook autenticado: pedido %d; %s', $order->get_id(), $this->refund_diagnostic_fields( $payload ) ) );
		if ( ! $order || ! is_array( $payload ) || ! hash_equals( (string) $this->order_meta( $order, '_satdpaga_order_nsu' ), $this->field( $payload, 'order_nsu' ) ) ) {
			wp_send_json( array( 'success' => false ), 400 );
		}
		$tx = $this->field( $payload, 'transaction_nsu' );
		$slug = $this->field( $payload, 'invoice_slug' ) ?: $this->field( $payload, 'slug' );
		$event = $this->field( $payload, 'event' );
		if ( 'refunded' === $event ) {
			$this->log( sprintf( 'Aviso refunded: pedido %d; transacao confere=%s; slug confere=%s.', $order->get_id(), $tx && hash_equals( (string) $order->get_transaction_id(), $tx ) ? 'sim' : 'nao', $slug && hash_equals( (string) $this->order_meta( $order, '_satdpaga_slug' ), $slug ) ? 'sim' : 'nao' ) );
			// The provider does not document a signed refund payload or a refund verification endpoint.
			// Never change accounting or issue a refund based on this notification.
			if ( ! $tx || ! $slug || ! hash_equals( (string) $order->get_transaction_id(), $tx ) || ! hash_equals( (string) $this->order_meta( $order, '_satdpaga_slug' ), $slug ) ) {
				wp_send_json( array( 'success' => false ), 400 );
			}
			if ( ! $this->lock( $order->get_id() ) ) wp_send_json( array( 'success' => false ), 503 );
			try {
				$order = wc_get_order( $order->get_id() );
				if ( ! $order->get_meta( '_satdpaga_refund_notice' ) ) {
					$order->update_meta_data( '_satdpaga_refund_notice', time() );
					$order->save_meta_data();
					$order->add_order_note( __( 'InfinitePay: aviso de estorno recebido. Confira a devolução na Conta Web antes de registrar um reembolso. Nenhum valor ou status foi alterado automaticamente.', 'satdz-payment-gateway' ) );
				}
			} finally {
				$this->unlock( $order->get_id() );
			}
			wp_send_json( array( 'success' => true ), 200 );
		}
		if ( '' !== $event && 'paid' !== $event ) wp_send_json( array( 'success' => true ), 200 );
		if ( $order->is_paid() ) $this->log( sprintf( 'Webhook de pedido ja pago: pedido %d; evento sem estorno explicito; nenhuma baixa adicional.', $order->get_id() ) );
		if ( ! $tx || ! $slug ) wp_send_json( array( 'success' => false ), 400 );
		$ok = $this->confirm_payment( $order, $tx, $slug );
		if ( ! $ok && ! $order->is_paid() && ! $order->has_status( array( 'cancelled', 'refunded' ) ) ) {
			$expected_slug = (string) $this->order_meta( $order, '_satdpaga_expected_slug' );
			if ( ! $expected_slug || hash_equals( $expected_slug, $slug ) ) $this->schedule_retry( $order->get_id(), $tx, $slug, 0 );
		}
		wp_send_json( array( 'success' => $ok ), $ok ? 200 : 503 );
	}

	private function schedule_retry( $id, $tx, $slug, $attempt ) {
		$delays = array( 15, 45, 120, 300, 900 );
		if ( ! isset( $delays[ $attempt ] ) ) return;
        // Uma cadeia de tentativas por pedido, sem fila ilimitada de identificadores enviados.
        if ( 0 === $attempt ) {
            $key = 'satdpaga_retry_' . absint( $id );
            if ( get_transient( $key ) ) return;
            set_transient( $key, 1, 1800 );
        }
		$args = array( (int) $id, $tx, $slug, $attempt + 1 );
		if ( function_exists( 'as_schedule_single_action' ) ) {
			as_schedule_single_action( time() + $delays[ $attempt ], 'satdpaga_retry', $args, 'satdpaga_infinitepay', true );
		} elseif ( ! wp_next_scheduled( 'satdpaga_retry', $args ) ) {
			wp_schedule_single_event( time() + $delays[ $attempt ], 'satdpaga_retry', $args );
		}
	}

	public function retry_payment( $id, $tx, $slug, $attempt ) {
		$order = wc_get_order( $id );
		if ( ! $this->valid_order( $order ) || $order->is_paid() || $order->has_status( array( 'cancelled', 'refunded' ) ) ) return;
		if ( ! $this->confirm_payment( $order, $tx, $slug ) ) $this->schedule_retry( $id, $tx, $slug, (int) $attempt );
	}

	private function cents( $value ) {
		return ( is_int( $value ) || ( is_string( $value ) && ctype_digit( $value ) && strlen( $value ) < 15 ) ) && $value >= 0 ? (int) $value : -1;
	}

	/**
	 * Accept the exact configured discount rounded half up or truncated to cents.
	 * Truncation only reduces the discount; never permit an extra cent of underpayment.
	 * The caller separately checks the authenticated API response and original link amount.
	 */
	private function verified_pix_discount( $expected, $paid, $bps ) {
		if ( $expected <= 0 || $paid < 100 || $paid >= $expected || $bps <= 0 || $bps >= 10000 ) return 0;
		$actual = $expected - $paid;
		$raw = $expected * ( $bps / 10000 );
		$rounded = (int) round( $raw, 0, PHP_ROUND_HALF_UP );
		$truncated = (int) floor( $raw + 0.000000001 );
		return in_array( $actual, array( $rounded, $truncated ), true ) ? $actual : 0;
	}

	protected function confirm_payment( $order, $tx, $slug ) {
		if ( ! $this->valid_order( $order ) || ! $tx || ! $slug || ! $this->lock( $order->get_id() ) ) return false;
		$id = $order->get_id();
		try {
			$order = wc_get_order( $id );
			if ( ! $this->valid_order( $order ) ) return false;
			if ( $order->is_paid() && hash_equals( (string) $order->get_transaction_id(), $tx ) ) return true;
            $expected_slug = (string) $this->order_meta( $order, '_satdpaga_expected_slug' );
            if ( $expected_slug && ! hash_equals( $expected_slug, $slug ) ) {
                $this->security_alert( $order, 'slug divergente' );
                return false;
            }
            // Limita consultas por pedido, inclusive entre retorno, webhook e retries.
            $rate_key = 'satdpaga_check_' . $id;
            if ( get_transient( $rate_key ) ) return false;
            set_transient( $rate_key, 1, 10 );
			$handle = (string) $this->order_meta( $order, '_satdpaga_handle' ) ?: $this->handle;
			$api = new SATDPAGA_InfinitePay_API( $handle, $this->api_key, array( $this, 'log' ) );
			$result = $api->payment_check( (string) $this->order_meta( $order, '_satdpaga_order_nsu' ), $tx, $slug );
			if ( is_wp_error( $result ) || true !== ( $result['success'] ?? false ) || true !== ( $result['paid'] ?? false ) ) {
				$this->log( 'Pagamento ainda não confirmado; pedido ' . $id );
				return false;
			}
			$expected = (int) round( (float) $order->get_total() * 100 );
			$journal = $order->get_meta( '_satdpaga_pix_accounting_plan' );
			if ( $journal ) {
				if ( ! is_array( $journal ) || ( $journal['tx'] ?? '' ) !== $tx || ! isset( $journal['original'], $journal['paid'] ) || ! in_array( $expected, array( $journal['original'], $journal['paid'] ), true ) ) {
					$this->security_alert( $order, 'ajuste Pix pendente divergente' );
					return false;
				}
				$expected = $journal['original'];
			}
			$amount = $this->cents( $result['amount'] ?? null );
			$paid = $this->cents( $result['paid_amount'] ?? null );
			$method = $this->field( $result, 'capture_method' );
			$discount_bps = (int) $this->order_meta( $order, '_satdpaga_pix_discount_bps' );
			$discount_base = (int) $this->order_meta( $order, '_satdpaga_pix_discount_base' );
			$authorized_discount = 0;
			if ( 'pix' === $method && $discount_base === $expected && $discount_bps > 0 && $discount_bps < 10000 ) {
				$authorized_discount = $this->verified_pix_discount( $expected, $paid, $discount_bps );
			}
			// Only the authorized Pix discount, rounded or truncated to cents, can reduce the required amount.
			// Keep the original order total and amount binding; unexpected API semantics require manual review.
			if ( $expected <= 0 || $amount !== $expected || $amount !== (int) $this->order_meta( $order, '_satdpaga_link_total' ) || $paid < $amount - $authorized_discount || $order->is_paid() || $order->has_status( array( 'cancelled', 'refunded' ) ) ) {
				$this->log( sprintf( 'Conferencia de pagamento: pedido %d; total esperado=%d; amount=%d; paid_amount=%d; Pix autorizado=%d bps; base=%d; desconto reconhecido=%d; meio=%s.', $id, $expected, $amount, $paid, $discount_bps, $discount_base, $authorized_discount, 'pix' === $method ? 'pix' : 'outro' ) );
				$alert = hash( 'sha256', $expected . ':' . $amount . ':' . $paid );
				if ( $alert !== $this->order_meta( $order, '_satdpaga_review' ) ) {
					$order->add_order_note( 'InfinitePay: pagamento localizado, mas o pedido requer conferência manual (valor divergente, pedido encerrado ou pagamento adicional). Não houve baixa automática.' );
					$order->update_meta_data( '_satdpaga_review', $alert );
					$order->save();
				}
				return false;
			}
            // Reserva persistente e atômica: uma transação não pode quitar dois pedidos.
            // Verifica também pedidos anteriores à versão 1.2.2 pelo CRUD do WooCommerce.
            $matches = wc_get_orders( array( 'transaction_id' => $tx, 'limit' => 2, 'return' => 'objects' ) );
            foreach ( $matches as $match ) {
                if ( (int) $match->get_id() !== (int) $id && hash_equals( (string) $match->get_transaction_id(), $tx ) ) {
                    $this->security_alert( $order, 'transação vinculada a outro pedido' );
                    return false;
                }
            }
            $claim = 'satdpaga_tx_' . hash( 'sha256', $tx );
            if ( ! $this->reserve_transaction( $claim, $id, $tx ) ) {
                $this->security_alert( $order, 'transação já reservada' );
                return false;
            }
			$method = $this->field( $result, 'capture_method' );
			$installments = absint( $result['installments'] ?? 0 );
			$accounted = false;
			if ( $journal || ( $authorized_discount > 0 && 'yes' === $order->get_meta( '_satdpaga_accounting_v145' ) ) ) {
				if ( $authorized_discount <= 0 ) {
					$this->security_alert( $order, 'ajuste Pix sem desconto confirmado' );
					return false;
				}
				$use_extended = is_array( $journal ) && 'v147' === ( $journal['format'] ?? '' );
				if ( ! $journal && 'yes' === $order->get_meta( '_satdpaga_accounting_v147' ) && ( $order->get_items( 'tax' ) || $order->get_items( 'coupon' ) || (float) $order->get_discount_total() > 0 ) ) $use_extended = true;
				$accounting = $use_extended ? $this->apply_pix_accounting_extended( $order, $tx, $expected, $paid, $authorized_discount ) : $this->apply_pix_accounting( $order, $tx, $expected, $paid, $authorized_discount );
				if ( 'review' === $accounting ) {
					$this->security_alert( $order, 'ajuste contabil Pix requer conferencia' );
					return false;
				}
				$accounted = 'applied' === $accounting;
			}
			$order->update_meta_data( '_satdpaga_transaction_nsu', $tx );
			$order->update_meta_data( '_satdpaga_slug', $slug );
			$order->update_meta_data( '_satdpaga_capture_method', $method );
			$order->update_meta_data( '_satdpaga_paid_amount', $paid );
			$order->update_meta_data( '_satdpaga_applied_discount_cents', $authorized_discount );
			$order->update_meta_data( '_satdpaga_installments', $installments );
			$order->save();
			if ( $authorized_discount > 0 ) {
				/* translators: %s: Pix discount in BRL. */
				$note = $accounted ? __( 'InfinitePay: desconto Pix de R$ %s registrado nas mercadorias antes da baixa.', 'satdz-payment-gateway' ) : __( 'InfinitePay: desconto Pix autorizado de R$ %s. Total original preservado; conciliar com o valor efetivamente pago.', 'satdz-payment-gateway' );
				$order->add_order_note( sprintf( $note, number_format( $authorized_discount / 100, 2, ',', '.' ) ) );
			}
			$order->payment_complete( $tx );
			if ( ! $order->is_paid() ) return false;
			$order->add_order_note( sprintf( 'InfinitePay: pagamento confirmado. Meio: %s. Valor da cobrança: R$ %s. Valor pago: R$ %s. Parcelas: %d.', 'pix' === $method ? 'Pix' : ( 'credit_card' === $method ? 'Cartão' : 'Não informado' ), number_format( $amount / 100, 2, ',', '.' ), number_format( $paid / 100, 2, ',', '.' ), $installments ) );
			return true;
		} finally {
			$this->unlock( $id );
		}
	}

    private function reserve_transaction( $claim, $id, $tx ) {
        global $wpdb;
        // Respect transaction reservations written by older editions, including incomplete payments.
        $legacy_claim = 'wc_ip_tx_' . hash( 'sha256', $tx );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read existing security reservation without cache.
        $legacy_owner = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $legacy_claim ) );
        if ( $wpdb->last_error || ( null !== $legacy_owner && (string) $legacy_owner !== (string) $id ) ) return false;
        // INSERT IGNORE não sobrescreve o proprietário em caso de concorrência.
        // Não usar cache de opções para esta reserva de segurança.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic payment lock or transaction reservation requires an uncached database operation.
        $insert = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", $claim, (string) $id ) );
        if ( false === $insert ) return false;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic payment lock or transaction reservation requires an uncached database operation.
        $owner = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $claim ) );
        return (string) $owner === (string) $id;
    }

    private function security_alert( $order, $reason ) {
        // Um aviso por motivo para evitar inundar notas do pedido.
        $key = '_satdpaga_alert_' . md5( $reason );
        if ( ! $this->order_meta( $order, $key ) ) {
            $order->add_order_note( 'InfinitePay: alerta de segurança (' . $reason . '). Nenhuma baixa automática.' );
            $order->update_meta_data( $key, 1 );
            $order->save();
        }
        $this->log( 'Evento de segurança: ' . $reason . '; pedido ' . $order->get_id() );
    }

	/**
	 * Conservative accounting pilot: new tax-free orders without prior discounts.
	 * Do not modify historical orders, taxes, coupons, shipping or fee items.
	 * Persist the exact line plan before writes so an interrupted callback can
	 * resume without applying the same discount twice.
	 */
	private function apply_pix_accounting( $order, $tx, $original, $paid, $discount ) {
		$plan = $order->get_meta( '_satdpaga_pix_accounting_plan' );
		$failure = $plan ? 'review' : 'unsupported';
		if ( $discount <= 0 || $paid <= 0 || $original !== $paid + $discount || $original > 100000000 || PHP_INT_SIZE < 8 || 2 !== wc_get_price_decimals() || (float) $order->get_total_tax() !== 0.0 || (float) $order->get_discount_tax() !== 0.0 || (float) $order->get_total_refunded() !== 0.0 || $order->get_items( 'coupon' ) || $order->get_items( 'tax' ) ) {
			return $failure;
		}
		$lines = $order->get_items( 'line_item' );
		$extras = 0;
		foreach ( $order->get_items( array( 'shipping', 'fee' ) ) as $item ) {
			$value = $this->accounting_cents( $item->get_total( 'edit' ) );
			if ( $value < 0 || (float) $item->get_total_tax( 'edit' ) !== 0.0 ) return $failure;
			$extras += $value;
		}
		if ( ! $lines ) return $failure;
		if ( ! $plan ) {
			$subtotal = 0;
			$items = array();
			foreach ( $lines as $id => $item ) {
				$before = $this->accounting_cents( $item->get_total( 'edit' ) );
				if ( $before < 0 || $before !== $this->accounting_cents( $item->get_subtotal( 'edit' ) ) || (float) $item->get_subtotal_tax( 'edit' ) !== 0.0 || (float) $item->get_total_tax( 'edit' ) !== 0.0 ) return 'unsupported';
				$items[ $id ] = array( 'before' => $before, 'after' => $before );
				$subtotal += $before;
			}
			if ( $subtotal < $discount || $subtotal + $extras !== $original || $this->accounting_cents( $order->get_total( 'edit' ) ) !== $original || 0 !== $this->accounting_cents( $order->get_discount_total( 'edit' ) ) ) return 'unsupported';
			// Allocate in integer cents; cumulative rounding keeps the exact total.
			$cumulative = 0;
			$allocated = 0;
			foreach ( $items as $id => $item ) {
				$cumulative += $item['before'];
				$next = intdiv( $cumulative * $discount + intdiv( $subtotal, 2 ), $subtotal );
				$items[ $id ]['after'] = $item['before'] - ( $next - $allocated );
				$allocated = $next;
			}
			$plan = array( 'tx' => $tx, 'original' => $original, 'paid' => $paid, 'discount' => $discount, 'extras' => $extras, 'items' => $items );
			$order->update_meta_data( '_satdpaga_pix_accounting_plan', $plan );
			$order->save_meta_data();
		}
		if ( ! is_array( $plan ) || ( $plan['tx'] ?? null ) !== $tx || ( $plan['original'] ?? null ) !== $original || ( $plan['paid'] ?? null ) !== $paid || ( $plan['discount'] ?? null ) !== $discount || ( $plan['extras'] ?? null ) !== $extras || ! is_array( $plan['items'] ?? null ) || count( $plan['items'] ) !== count( $lines ) || ! in_array( $this->accounting_cents( $order->get_total( 'edit' ) ), array( $original, $paid ), true ) || ! in_array( $this->accounting_cents( $order->get_discount_total( 'edit' ) ), array( 0, $discount ), true ) ) return 'review';
		$sum_before = $sum_after = 0;
		foreach ( $lines as $id => $item ) {
			$entry = $plan['items'][ $id ] ?? null;
			if ( ! is_array( $entry ) || ! is_int( $entry['before'] ?? null ) || ! is_int( $entry['after'] ?? null ) || $entry['after'] < 0 || $entry['before'] < $entry['after'] || $this->accounting_cents( $item->get_subtotal( 'edit' ) ) !== $entry['before'] || ! in_array( $this->accounting_cents( $item->get_total( 'edit' ) ), array( $entry['before'], $entry['after'] ), true ) || (float) $item->get_total_tax( 'edit' ) !== 0.0 || (float) $item->get_subtotal_tax( 'edit' ) !== 0.0 ) return 'review';
			$sum_before += $entry['before'];
			$sum_after += $entry['after'];
		}
		if ( $sum_before + $extras !== $original || $sum_after + $extras !== $paid ) return 'review';
		// CRUD works for both legacy order storage and HPOS. Keep subtotals,
		// item quantities, shipping and existing tax records unchanged.
		foreach ( $lines as $id => $item ) {
			$item->set_total( $plan['items'][ $id ]['after'] / 100 );
			$item->save();
		}
		$order->set_discount_total( $discount / 100 );
		$order->set_total( $paid / 100 );
		$order->save();
		$check = wc_get_order( $order->get_id() );
		if ( ! $check || $this->accounting_cents( $check->get_total( 'edit' ) ) !== $paid || $this->accounting_cents( $check->get_discount_total( 'edit' ) ) !== $discount ) return 'review';
		foreach ( $check->get_items( 'line_item' ) as $id => $item ) {
			if ( ! isset( $plan['items'][ $id ] ) || $this->accounting_cents( $item->get_total( 'edit' ) ) !== $plan['items'][ $id ]['after'] ) return 'review';
		}
		return 'applied';
	}

	/**
	 * Experimental extension for existing coupons and a single simple tax rate.
	 * Preserve the original coupon records, shipping and fees. Do not look up
	 * today's tax rates: use the historical order tax row and require exact
	 * cent arithmetic. Complex or non-representable cases use visual fallback.
	 */
	private function apply_pix_accounting_extended( $order, $tx, $original, $paid, $discount ) {
		$plan = $order->get_meta( '_satdpaga_pix_accounting_plan' );
		$failure = $plan ? 'review' : 'unsupported';
		if ( PHP_INT_SIZE < 8 || 2 !== wc_get_price_decimals() || $original > 100000000 || $paid < 100 || $discount <= 0 || $original !== $paid + $discount || (float) $order->get_total_refunded() !== 0.0 ) return $failure;
		$lines = $order->get_items( 'line_item' );
		$tax_rows = $order->get_items( 'tax' );
		// First pilot: one taxed product line and one non-compound historical rate.
		// No shipping/fee taxes or negative fees. Tax-free coupon orders may have multiple lines.
		if ( ! $lines || count( $tax_rows ) > 1 || ( $tax_rows && count( $lines ) !== 1 ) ) return $failure;
		$rate_id = 0;
		$rate = 0;
		$tax_id = 0;
		$tax_row = null;
		foreach ( $tax_rows as $tax_id => $tax_row ) {
			if ( $tax_row->get_compound() || ! is_callable( array( $tax_row, 'get_rate_percent' ) ) || (float) $tax_row->get_shipping_tax_total() !== 0.0 ) return $failure;
			$rate_id = (int) $tax_row->get_rate_id();
			$rate = (int) round( (float) $tax_row->get_rate_percent() * 10000 );
			if ( $rate_id <= 0 || $rate <= 0 || $rate > 1000000 ) return $failure;
		}
		$extras = 0;
		foreach ( $order->get_items( array( 'shipping', 'fee' ) ) as $item ) {
			$value = $this->accounting_cents( $item->get_total( 'edit' ) );
			if ( $value < 0 || (float) $item->get_total_tax( 'edit' ) !== 0.0 ) return $failure;
			$extras += $value;
		}
		if ( (float) $order->get_shipping_tax() !== 0.0 ) return $failure;
		$items = array();
		foreach ( $lines as $id => $item ) {
			$net = $this->accounting_cents( $item->get_total( 'edit' ) );
			$tax = $this->accounting_cents( $item->get_total_tax( 'edit' ) );
			$sub = $this->accounting_cents( $item->get_subtotal( 'edit' ) );
			$subtax = $this->accounting_cents( $item->get_subtotal_tax( 'edit' ) );
			if ( min( $net, $tax, $sub, $subtax ) < 0 || $net > $sub || $tax > $subtax ) return $failure;
			if ( $rate_id ) {
				$taxes = $item->get_taxes( 'edit' );
				foreach ( array( 'total' => $tax, 'subtotal' => $subtax ) as $key => $value ) {
					if ( ! isset( $taxes[ $key ][ $rate_id ] ) || count( $taxes[ $key ] ) !== 1 || $this->accounting_cents( $taxes[ $key ][ $rate_id ] ) !== $value ) return $failure;
				}
				if ( $tax !== $this->pix_tax_cents( $net, $rate ) || $subtax !== $this->pix_tax_cents( $sub, $rate ) ) return $failure;
			} elseif ( $tax || $subtax ) return $failure;
			$items[ $id ] = array( 'net' => $net, 'tax' => $tax, 'sub' => $sub, 'subtax' => $subtax );
		}
		if ( ! $plan ) {
			$gross = $net_sum = $tax_sum = $sub_sum = $subtax_sum = 0;
			foreach ( $items as $entry ) {
				$net_sum += $entry['net']; $tax_sum += $entry['tax'];
				$sub_sum += $entry['sub']; $subtax_sum += $entry['subtax'];
			}
			$gross = $net_sum + $tax_sum;
			if ( $gross < $discount || $gross + $extras !== $original || $this->accounting_cents( $order->get_total( 'edit' ) ) !== $original || $this->accounting_cents( $order->get_discount_total( 'edit' ) ) !== $sub_sum - $net_sum || $this->accounting_cents( $order->get_discount_tax( 'edit' ) ) !== $subtax_sum - $tax_sum || $this->accounting_cents( $order->get_total_tax( 'edit' ) ) !== $tax_sum || $this->accounting_cents( $order->get_cart_tax( 'edit' ) ) !== $tax_sum || ( $tax_row && $this->accounting_cents( $tax_row->get_tax_total( 'edit' ) ) !== $tax_sum ) ) return 'unsupported';
			$cumulative = $allocated = $new_net = $new_tax = 0;
			foreach ( $items as $id => $entry ) {
				$cumulative += $entry['net'] + $entry['tax'];
				$next = intdiv( $cumulative * $discount + intdiv( $gross, 2 ), $gross );
				$target = $entry['net'] + $entry['tax'] - ( $next - $allocated );
				$allocated = $next;
				// Find a net cent value whose tax-inclusive amount equals the captured total.
				$guess = intdiv( $target * 1000000, 1000000 + $rate );
				$found = false;
				for ( $n = max( 0, $guess - 1 ); $n <= min( $entry['net'], $guess + 2 ); $n++ ) {
					$t = $this->pix_tax_cents( $n, $rate );
					if ( $n + $t === $target && $t <= $entry['tax'] ) { $found = true; break; }
				}
				if ( ! $found ) return 'unsupported';
				$items[ $id ]['after_net'] = $n;
				$items[ $id ]['after_tax'] = $t;
				$new_net += $n; $new_tax += $t;
			}
			$plan = array(
				'format' => 'v147', 'tx' => $tx, 'original' => $original, 'paid' => $paid, 'discount' => $discount,
				'extras' => $extras, 'rate_id' => $rate_id, 'rate' => $rate, 'tax_id' => $tax_id, 'items' => $items,
				'before_net_discount' => $sub_sum - $net_sum, 'before_tax_discount' => $subtax_sum - $tax_sum,
				'after_net_discount' => $sub_sum - $new_net, 'after_tax_discount' => $subtax_sum - $new_tax,
				'before_tax' => $tax_sum, 'after_tax' => $new_tax,
			);
			$order->update_meta_data( '_satdpaga_pix_accounting_plan', $plan );
			$order->save_meta_data();
		}
		if ( ! is_array( $plan ) || 'v147' !== ( $plan['format'] ?? '' ) || ( $plan['tx'] ?? '' ) !== $tx || ( $plan['original'] ?? null ) !== $original || ( $plan['paid'] ?? null ) !== $paid || ( $plan['discount'] ?? null ) !== $discount || ( $plan['extras'] ?? null ) !== $extras || ( $plan['rate'] ?? null ) !== $rate || ( $plan['rate_id'] ?? null ) !== $rate_id || ( $plan['tax_id'] ?? null ) !== $tax_id || ! is_array( $plan['items'] ?? null ) || count( $plan['items'] ) !== count( $items ) ) return 'review';
		$before = $after = $sub_sum = $subtax_sum = $bn = $bt = $an = $at = 0;
		foreach ( $items as $id => $now ) {
			$entry = $plan['items'][ $id ] ?? null;
			if ( ! is_array( $entry ) ) return 'review';
			foreach ( array( 'net', 'tax', 'sub', 'subtax', 'after_net', 'after_tax' ) as $key ) if ( ! is_int( $entry[ $key ] ?? null ) || $entry[ $key ] < 0 ) return 'review';
			if ( $entry['sub'] !== $now['sub'] || $entry['subtax'] !== $now['subtax'] || $entry['after_net'] > $entry['net'] || $entry['after_tax'] > $entry['tax'] || $entry['net'] > $entry['sub'] || $entry['tax'] > $entry['subtax'] || ! in_array( $now['net'], array( $entry['net'], $entry['after_net'] ), true ) || ! in_array( $now['tax'], array( $entry['tax'], $entry['after_tax'] ), true ) || $entry['tax'] !== $this->pix_tax_cents( $entry['net'], $rate ) || $entry['after_tax'] !== $this->pix_tax_cents( $entry['after_net'], $rate ) ) return 'review';
			$bn += $entry['net']; $bt += $entry['tax']; $an += $entry['after_net']; $at += $entry['after_tax'];
			$sub_sum += $entry['sub']; $subtax_sum += $entry['subtax'];
		}
		if ( $bn + $bt + $extras !== $original || $an + $at + $extras !== $paid || $plan['before_tax'] !== $bt || $plan['after_tax'] !== $at || $plan['before_net_discount'] !== $sub_sum - $bn || $plan['after_net_discount'] !== $sub_sum - $an || $plan['before_tax_discount'] !== $subtax_sum - $bt || $plan['after_tax_discount'] !== $subtax_sum - $at ) return 'review';
		foreach ( array( 'total' => array( $original, $paid ), 'discount_total' => array( $plan['before_net_discount'], $plan['after_net_discount'] ), 'discount_tax' => array( $plan['before_tax_discount'], $plan['after_tax_discount'] ), 'cart_tax' => array( $bt, $at ), 'total_tax' => array( $bt, $at ) ) as $key => $allowed ) {
			$getter = 'get_' . $key;
			if ( ! in_array( $this->accounting_cents( $order->$getter( 'edit' ) ), $allowed, true ) ) return 'review';
		}
		if ( $tax_row && ! in_array( $this->accounting_cents( $tax_row->get_tax_total( 'edit' ) ), array( $bt, $at ), true ) ) return 'review';
		// Resume from a persisted plan, never derive a second discount from reduced totals.
		foreach ( $lines as $id => $item ) {
			$entry = $plan['items'][ $id ];
			$item->set_total( $entry['after_net'] / 100 );
			if ( $rate_id ) {
				$taxes = $item->get_taxes( 'edit' );
				$taxes['total'][ $rate_id ] = $entry['after_tax'] / 100;
				$item->set_taxes( $taxes );
			}
			$item->save();
		}
		if ( $tax_row ) { $tax_row->set_tax_total( $at / 100 ); $tax_row->save(); }
		$order->set_cart_tax( $at / 100 );
		$order->set_discount_total( $plan['after_net_discount'] / 100 );
		$order->set_discount_tax( $plan['after_tax_discount'] / 100 );
		$order->set_total( $paid / 100 );
		$order->save();
		$check = wc_get_order( $order->get_id() );
		if ( ! $check || $this->accounting_cents( $check->get_total( 'edit' ) ) !== $paid || $this->accounting_cents( $check->get_total_tax( 'edit' ) ) !== $at || $this->accounting_cents( $check->get_discount_total( 'edit' ) ) !== $plan['after_net_discount'] || $this->accounting_cents( $check->get_discount_tax( 'edit' ) ) !== $plan['after_tax_discount'] ) return 'review';
		foreach ( $check->get_items( 'line_item' ) as $id => $item ) if ( ! isset( $plan['items'][ $id ] ) || $this->accounting_cents( $item->get_total( 'edit' ) ) !== $plan['items'][ $id ]['after_net'] || $this->accounting_cents( $item->get_total_tax( 'edit' ) ) !== $plan['items'][ $id ]['after_tax'] ) return 'review';
		foreach ( $check->get_items( 'tax' ) as $row ) if ( $this->accounting_cents( $row->get_tax_total( 'edit' ) ) !== $at ) return 'review';
		return 'applied';
	}

	private function pix_tax_cents( $net, $rate ) {
		return intdiv( $net * $rate + 500000, 1000000 );
	}

	private function accounting_cents( $value ) {
		if ( ! is_numeric( $value ) || (float) $value < 0 || (float) $value > 1000000 ) return -1;
		$cents = (float) $value * 100;
		return abs( $cents - round( $cents ) ) < 0.00001 ? (int) round( $cents ) : -1;
	}

	/**
	 * Read the verified Pix discount for display only. Do not recalculate the
	 * order or change its accounting, taxes or refundable balance.
	 */
	private function confirmed_pix_summary( $order ) {
		if ( ! $this->valid_order( $order ) || ! $order->is_paid() || $order->has_status( array( 'cancelled', 'refunded' ) ) || (float) $order->get_total_refunded() > 0 ) {
			return null;
		}
		if ( 'pix' !== $this->order_meta( $order, '_satdpaga_capture_method' ) ) {
			return null;
		}
		$paid = $this->cents( $this->order_meta( $order, '_satdpaga_paid_amount' ) );
		$discount = $this->cents( $this->order_meta( $order, '_satdpaga_applied_discount_cents' ) );
		$original = (int) round( (float) $order->get_total() * 100 );
		if ( $paid <= 0 || $discount <= 0 || $paid + $discount !== $original ) {
			return null;
		}
		return array( 'paid' => $paid, 'discount' => $discount );
	}

	/**
	 * Add the confirmed discount and actual amount paid to WooCommerce order
	 * details and emails. Keep the stored original order total explicit.
	 */
	public function display_pix_order_totals( $rows, $order ) {
		$plan = $order->get_meta( '_satdpaga_pix_accounting_plan' );
		if ( $order->is_paid() && is_array( $plan ) && ( $plan['paid'] ?? null ) === $this->accounting_cents( $order->get_total( 'edit' ) ) && isset( $rows['discount'] ) && $this->accounting_cents( $order->get_discount_total( 'edit' ) ) === ( $plan['discount'] ?? null ) ) {
			$rows['discount']['label'] = __( 'Desconto Pix:', 'satdz-payment-gateway' );
			return $rows;
		}
		if ( $order->is_paid() && is_array( $plan ) && 'v147' === ( $plan['format'] ?? '' ) && ( $plan['paid'] ?? null ) === $this->accounting_cents( $order->get_total( 'edit' ) ) && isset( $rows['discount'] ) && $this->accounting_cents( $order->get_discount_total( 'edit' ) ) === ( $plan['after_net_discount'] ?? null ) ) {
			$rows['discount']['label'] = ( $plan['before_net_discount'] + $plan['before_tax_discount'] > 0 ) ? __( 'Descontos (cupom e Pix):', 'satdz-payment-gateway' ) : __( 'Desconto Pix:', 'satdz-payment-gateway' );
			return $rows;
		}
		$summary = $this->confirmed_pix_summary( $order );
		if ( ! $summary || ! isset( $rows['order_total'] ) ) {
			return $rows;
		}
		$currency = array( 'currency' => $order->get_currency() );
		$result = array();
		foreach ( $rows as $key => $row ) {
			if ( 'order_total' === $key ) {
				$row['label'] = __( 'Total original do pedido:', 'satdz-payment-gateway' );
				$result[ $key ] = $row;
				$result['satdpaga_pix_discount'] = array(
					'label' => __( 'Desconto Pix:', 'satdz-payment-gateway' ),
					'value' => wc_price( -$summary['discount'] / 100, $currency ),
				);
				$result['satdpaga_actual_paid'] = array(
					'label' => __( 'Valor pago via Pix:', 'satdz-payment-gateway' ),
					'value' => wc_price( $summary['paid'] / 100, $currency ),
				);
			} else {
				$result[ $key ] = $row;
			}
		}
		return $result;
	}

	/**
	 * Show the captured amount in the native admin totals area. The core Paid
	 * row uses the stored order total and is not a gateway receipt.
	 */
	/**
	 * Refund assistance only: external link and read-only reconciliation information.
	 * WooCommerce remains responsible for recording manual refunds.
	 */
	/**
	 * Diagnostic only: never store raw bodies, credentials or customer data.
	 * Unknown fields and values are not copied to logs or order notes.
	 */
	private function refund_diagnostic_fields( $data ) {
		if ( ! is_array( $data ) ) return 'json=invalid';
		$parts = array();
		$allowed = array( 'created', 'paid', 'settled', 'canceled', 'cancelled', 'refunded', 'payment_failed', 'pending', 'approved' );
		foreach ( array( 'event', 'type', 'status' ) as $key ) {
			$value = $data[ $key ] ?? null;
			$parts[] = $key . '=' . ( null === $value ? 'absent' : ( in_array( $value, $allowed, true ) ? $value : 'unknown' ) );
		}
		foreach ( array( 'success', 'paid', 'refunded', 'canceled' ) as $key ) {
			$value = $data[ $key ] ?? null;
			$parts[] = $key . '=' . ( is_bool( $value ) ? ( $value ? 'true' : 'false' ) : ( null === $value ? 'absent' : 'unknown' ) );
		}
		foreach ( array( 'order_nsu', 'transaction_nsu', 'invoice_slug', 'slug', 'data' ) as $key ) {
			$parts[] = $key . '=' . ( isset( $data[ $key ] ) ? 'present' : 'absent' );
		}
		return implode( '; ', $parts );
	}

	/**
	 * Called by the native WooCommerce order action (nonce-protected by core).
	 * A payment_check response is not proof of a refund. Never mutate totals,
	 * payment state or refund records in this action.
	 */
	public function diagnose_refund_status( $order ) {
		if ( ! $this->valid_order( $order ) || ! current_user_can( 'manage_woocommerce' ) || ! current_user_can( 'edit_shop_orders' ) ) return new WP_Error( 'satdpaga_refund_permission', __( 'Sem permissão para consultar este pedido.', 'satdz-payment-gateway' ) );
		$id = $order->get_id();
		$tx = (string) $order->get_transaction_id();
		$slug = (string) $this->order_meta( $order, '_satdpaga_slug' );
		if ( ! $tx || ! $slug ) {
			$order->add_order_note( __( 'InfinitePay: diagnóstico indisponível. Referência original da transação ou do link ausente.', 'satdz-payment-gateway' ) );
			return new WP_Error( 'satdpaga_refund_reference', __( 'Referências da transação ausentes.', 'satdz-payment-gateway' ) );
		}
		$key = 'satdpaga_refdiag_' . absint( $id );
		if ( get_transient( $key ) ) return new WP_Error( 'satdpaga_refund_rate', __( 'Aguarde 30 segundos entre consultas.', 'satdz-payment-gateway' ) );
		set_transient( $key, 1, 30 );
		$handle = (string) $this->order_meta( $order, '_satdpaga_handle' ) ?: $this->handle;
		$api = new SATDPAGA_InfinitePay_API( $handle, $this->api_key, array( $this, 'log' ) );
		$result = $api->payment_check( (string) $this->order_meta( $order, '_satdpaga_order_nsu' ), $tx, $slug );
		$summary = is_wp_error( $result ) ? 'api_error' : $this->refund_diagnostic_fields( $result );
		// A negative payment check is only a prerequisite for manual reconciliation.
		// Store eligibility independently of WooCommerce's admin order save lifecycle.
		$confirmation_key = $this->refund_confirmation_key( $order );
		delete_transient( $confirmation_key );
		if ( $this->refund_candidate_amount( $order ) > 0 && $this->negative_payment_check( $result ) ) {
			set_transient( $confirmation_key, time(), 900 );
		}
		$this->log( sprintf( 'Diagnostico de estorno: pedido %d; %s', $id, $summary ) );
		/* translators: %s: restricted technical diagnostic fields from payment_check. */
		$order->add_order_note( sprintf( __( 'InfinitePay: diagnóstico da consulta de pagamento: %s. Esta resposta não comprova estorno. Confira na Conta Web; nenhum valor ou status foi alterado.', 'satdz-payment-gateway' ), $summary ) );
		/* translators: %s: reason for refund availability or blocking. */
		$order->add_order_note( sprintf( __( 'InfinitePay: registro de estorno externo — %s', 'satdz-payment-gateway' ), $this->refund_readiness_message( $order ) ) );
		if ( is_wp_error( $result ) ) return new WP_Error( 'satdpaga_refund_api', __( 'Não foi possível consultar a InfinitePay. Nenhum reembolso foi registrado.', 'satdz-payment-gateway' ) );
		if ( is_array( $result ) && true === ( $result['success'] ?? null ) && true === ( $result['paid'] ?? null ) ) return new WP_Error( 'satdpaga_refund_still_paid', __( 'A InfinitePay ainda informa pagamento confirmado. Nenhum reembolso foi registrado.', 'satdz-payment-gateway' ) );
		if ( ! $this->negative_payment_check( $result ) || ! $this->can_record_external_refund( $order ) ) return new WP_Error( 'satdpaga_refund_not_ready', $this->refund_readiness_message( $order ) );
		return true;
	}

	/** Strictly require an explicit negative check, not an error or a missing field. */
	private function negative_payment_check( $result ) {
		return is_array( $result ) && true === ( $result['success'] ?? null ) && false === ( $result['paid'] ?? null );
	}

	/** Return a fixed, translated reason rather than silently hiding the action. */
	private function refund_block_reason( $order ) {
		if ( ! $this->valid_order( $order ) ) return __( 'Pedido incompatível com InfinitePay.', 'satdz-payment-gateway' );
		if ( ! $order->is_paid() ) return __( 'O status atual do pedido não é considerado pago pelo WooCommerce.', 'satdz-payment-gateway' );
		if ( ! $order->get_date_paid() ) return __( 'Data de pagamento original ausente.', 'satdz-payment-gateway' );
		if ( ! $order->get_transaction_id() || ! $this->order_meta( $order, '_satdpaga_slug' ) ) return __( 'Referências da transação original ausentes.', 'satdz-payment-gateway' );
		if ( $order->get_refunds() || (float) $order->get_total_refunded() !== 0.0 ) return __( 'Já existe reembolso registrado; confira os valores antes de qualquer nova ação.', 'satdz-payment-gateway' );
		$paid = $this->cents( $this->order_meta( $order, '_satdpaga_paid_amount' ) );
		$total = (int) round( (float) $order->get_total() * 100 );
		if ( $paid <= 0 || $paid !== $total ) return __( 'Valor confirmado não corresponde ao total contábil do pedido.', 'satdz-payment-gateway' );
		return '';
	}

	private function refund_candidate_amount( $order ) {
		return '' === $this->refund_block_reason( $order ) ? $this->cents( $this->order_meta( $order, '_satdpaga_paid_amount' ) ) : 0;
	}

	private function refund_confirmation_key( $order ) {
		return 'satdpaga_refok_' . hash( 'sha256', $order->get_id() . ':' . $order->get_transaction_id() . ':' . $this->order_meta( $order, '_satdpaga_slug' ) . ':' . $order->get_total() );
	}

	public function can_record_external_refund( $order ) {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! current_user_can( 'edit_shop_orders' ) || ! $this->refund_candidate_amount( $order ) ) return false;
		$checked = (int) get_transient( $this->refund_confirmation_key( $order ) );
		return $checked > 0 && $checked <= time() && time() - $checked <= 900;
	}

	private function refund_readiness_message( $order ) {
		$reason = $this->refund_block_reason( $order );
		if ( '' !== $reason ) return $reason;
		if ( ! $this->can_record_external_refund( $order ) ) return __( 'É necessária uma consulta compatível nos últimos 15 minutos. Clique em Verificar estorno.', 'satdz-payment-gateway' );
		return __( 'Registro disponível após sua confirmação de devolução integral na InfinitePay. A consulta não comprova estorno.', 'satdz-payment-gateway' );
	}

	/** Explicit merchant confirmation via WooCommerce's native nonce-protected order action. */
	public function record_external_refund( $order ) {
		if ( ! $this->valid_order( $order ) || ! current_user_can( 'manage_woocommerce' ) || ! current_user_can( 'edit_shop_orders' ) ) return false;
		if ( ! $this->can_record_external_refund( $order ) ) {
			/* translators: %s: reason for refund blocking. */
			$order->add_order_note( sprintf( __( 'InfinitePay: registro bloqueado — %s', 'satdz-payment-gateway' ), $this->refund_readiness_message( $order ) ) );
			return false;
		}
		$id = $order->get_id();
		if ( ! $this->lock( $id ) ) return false;
		try {
			$order = wc_get_order( $id );
			if ( ! $this->can_record_external_refund( $order ) ) return false;
			$tx = (string) $order->get_transaction_id();
			$slug = (string) $this->order_meta( $order, '_satdpaga_slug' );
			$handle = (string) $this->order_meta( $order, '_satdpaga_handle' ) ?: $this->handle;
			$api = new SATDPAGA_InfinitePay_API( $handle, $this->api_key, array( $this, 'log' ) );
			$result = $api->payment_check( (string) $this->order_meta( $order, '_satdpaga_order_nsu' ), $tx, $slug );
			$order = wc_get_order( $id );
			if ( ! $this->can_record_external_refund( $order ) || ! hash_equals( $tx, (string) $order->get_transaction_id() ) || ! hash_equals( $slug, (string) $this->order_meta( $order, '_satdpaga_slug' ) ) || ! $this->negative_payment_check( $result ) ) {
				$order->add_order_note( __( 'InfinitePay: registro de estorno externo bloqueado. Consulta ou dados do pedido não permitem conciliação segura.', 'satdz-payment-gateway' ) );
				return false;
			}
			$amount = $this->refund_candidate_amount( $order );
			// Consume confirmation before creating the record. A failure requires a fresh check.
			delete_transient( $this->refund_confirmation_key( $order ) );
			$refund = wc_create_refund( array(
				'order_id'       => $id,
				'amount'         => wc_format_decimal( $amount / 100, 2 ),
				'reason'         => __( 'Estorno integral externo InfinitePay confirmado manualmente pelo lojista.', 'satdz-payment-gateway' ),
				'refund_payment' => false,
				'restock_items'  => false,
			) );
			if ( is_wp_error( $refund ) ) {
				$order->add_order_note( __( 'InfinitePay: não foi possível concluir o registro local. Confira os reembolsos existentes antes de tentar novamente.', 'satdz-payment-gateway' ) );
				return false;
			}
			$order->add_order_note( __( 'InfinitePay: estorno integral externo registrado por confirmação do lojista. Nenhuma devolução foi solicitada à InfinitePay por esta ação; estoque não reposto.', 'satdz-payment-gateway' ) );
			return true;
		} finally {
			$this->unlock( $id );
		}
	}

	public function display_refund_assistance( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $this->valid_order( $order ) || ! $order->get_transaction_id() || ! current_user_can( 'edit_shop_orders' ) ) return;
		$paid = $this->cents( $this->order_meta( $order, '_satdpaga_paid_amount' ) );
		if ( $paid <= 0 ) return;
		$currency = array( 'currency' => $order->get_currency() );
		?>
		<tr><td colspan="3">
			<p><strong><?php esc_html_e( 'Reembolso InfinitePay', 'satdz-payment-gateway' ); ?></strong></p>
			<p><?php esc_html_e( 'Valor pago na InfinitePay:', 'satdz-payment-gateway' ); ?> <?php echo wp_kses_post( wc_price( $paid / 100, $currency ) ); ?></p>
			<p><?php esc_html_e( 'Reembolso registrado no WooCommerce:', 'satdz-payment-gateway' ); ?> <?php echo wp_kses_post( wc_price( $order->get_total_refunded(), $currency ) ); ?></p>
			<p><?php esc_html_e( 'Transação:', 'satdz-payment-gateway' ); ?> <code><?php echo esc_html( $order->get_transaction_id() ); ?></code></p>
			<?php if ( $order->get_meta( '_satdpaga_refund_notice' ) ) : ?>
				<p><strong><?php esc_html_e( 'Aviso de estorno recebido — confira na InfinitePay.', 'satdz-payment-gateway' ); ?></strong></p>
			<?php endif; ?>
			<p><a class="button" href="<?php echo esc_url( 'https://app.infinitepay.io/' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Abrir InfinitePay para estornar', 'satdz-payment-gateway' ); ?></a></p>
			<?php if ( current_user_can( 'manage_woocommerce' ) ) : ?>
				<?php $block = $this->refund_block_reason( $order ); ?>
				<?php if ( '' === $block ) : ?>
					<p><button type="button" class="button button-primary satdpaga-verify-refund" data-order-id="<?php echo esc_attr( $order->get_id() ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'satdpaga_refund_' . $order->get_id() ) ); ?>"><?php esc_html_e( 'Verificar estorno', 'satdz-payment-gateway' ); ?></button></p>
					<p class="satdpaga-refund-feedback" role="status" aria-live="polite"></p>
					<p><small><?php esc_html_e( 'Consulte a transação e confirme somente se a devolução integral já foi realizada na InfinitePay. Nenhuma nova devolução será solicitada.', 'satdz-payment-gateway' ); ?></small></p>
				<?php else : ?>
					<p><?php echo esc_html( $block ); ?></p>
				<?php endif; ?>
			<?php endif; ?>
			<p><small><?php esc_html_e( 'A devolução deve ser feita na InfinitePay. O reembolso manual do WooCommerce não devolve dinheiro. Confira o extrato e registre apenas uma vez, sem repetir um estorno já realizado.', 'satdz-payment-gateway' ); ?></small></p>
		</td></tr>
		<?php
	}

	public function display_admin_pix_totals( $order_id ) {
		$order = wc_get_order( $order_id );
		$summary = $this->confirmed_pix_summary( $order );
		if ( ! $summary ) {
			return;
		}
		$currency = array( 'currency' => $order->get_currency() );
		?>
		<tr>
			<td class="label"><?php esc_html_e( 'Desconto Pix confirmado:', 'satdz-payment-gateway' ); ?></td>
			<td width="1%"></td>
			<td class="total"><?php echo wp_kses_post( wc_price( -$summary['discount'] / 100, $currency ) ); ?></td>
		</tr>
		<tr>
			<td class="label label-highlight"><?php esc_html_e( 'Valor efetivamente pago via Pix:', 'satdz-payment-gateway' ); ?></td>
			<td width="1%"></td>
			<td class="total"><strong><?php echo wp_kses_post( wc_price( $summary['paid'] / 100, $currency ) ); ?></strong></td>
		</tr>
		<tr>
			<td colspan="3"><small><?php esc_html_e( 'O campo Pago nativo do WooCommerce representa o total original do pedido. Para conciliação, utilize o valor confirmado acima. O saldo contábil e os reembolsos não foram recalculados.', 'satdz-payment-gateway' ); ?></small></td>
		</tr>
		<?php
	}

	public function render_confirmation( $id ) {
		if ( $this->rendered ) return;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- External payment return/webhook uses order key or unique token and server-side payment verification, not a WordPress session nonce.
		$order = $this->authorized_order( absint( $id ), $this->field( wp_unslash( $_GET ), 'key' ) );
		if ( ! $order ) return;
		$this->rendered = true;
		$paid = $order->is_paid();
		$closed = $order->has_status( array( 'cancelled', 'refunded' ) );
		$state = $paid ? 'paid' : ( $closed ? 'closed' : 'pending' );
		$endpoint = add_query_arg( 'status', '1', $this->get_callback_url( $order ) );
		wp_enqueue_style( 'satdpaga-return', SATDPAGA_URL . 'assets/return.css', array(), SATDPAGA_VERSION );
		wp_enqueue_script( 'satdpaga-return', SATDPAGA_URL . 'assets/js/return.js', array(), SATDPAGA_VERSION, true );
		?>
		<section class="satdz-ip satdz-ip--<?php echo esc_attr( $state ); ?>" data-ip-status="<?php echo esc_url( $endpoint ); ?>" data-ip-state="<?php echo esc_attr( $state ); ?>" aria-live="polite">
			<span class="satdz-ip__icon" aria-hidden="true"><?php echo $paid ? '✓' : ( $closed ? '!' : '…' ); ?></span>
			<p class="satdz-ip__brand">INFINITEPAY &middot; PAGAMENTO</p>
			<h2><?php echo esc_html( $paid ? 'Pagamento aprovado!' : ( $closed ? 'Pagamento não confirmado' : 'Aguardando confirmação do pagamento' ) ); ?></h2>
			<p><?php echo esc_html( $paid ? 'Obrigado pela sua compra! Seu pagamento foi confirmado e o pedido está registrado em nossa loja.' : ( $closed ? 'Confira a situação do pedido com nossa equipe.' : 'Estamos verificando o pagamento. Se você já pagou, não faça outro pagamento. Esta página verifica automaticamente a confirmação.' ) ); ?></p>
			<?php
			$confirmed_amount = $paid ? $this->cents( $this->order_meta( $order, '_satdpaga_paid_amount' ) ) : -1;
			$confirmed_discount = $paid ? $this->cents( $this->order_meta( $order, '_satdpaga_applied_discount_cents' ) ) : -1;
			$accounting_plan = $order->get_meta( '_satdpaga_pix_accounting_plan' );
			$original_amount = $paid && is_array( $accounting_plan ) && ( $accounting_plan['paid'] ?? null ) === $confirmed_amount ? $this->cents( $accounting_plan['original'] ?? null ) : -1;
			$is_pix = $paid && 'pix' === $this->order_meta( $order, '_satdpaga_capture_method' );
			?>
			<p class="satdz-ip__order">Pedido #<?php echo esc_html( $order->get_order_number() ); ?> &middot; <?php esc_html_e( 'Total original do pedido:', 'satdz-payment-gateway' ); ?> <?php echo wp_kses_post( $original_amount > 0 ? wc_price( $original_amount / 100, array( 'currency' => $order->get_currency() ) ) : $order->get_formatted_order_total() ); ?></p>
			<?php if ( $confirmed_amount > 0 ) : ?>
				<?php if ( $is_pix && $confirmed_discount > 0 ) : ?>
					<p><?php esc_html_e( 'Desconto Pix:', 'satdz-payment-gateway' ); ?> <?php echo wp_kses_post( wc_price( $confirmed_discount / 100, array( 'currency' => $order->get_currency() ) ) ); ?></p>
				<?php endif; ?>
				<p class="satdz-ip__order"><?php esc_html_e( 'Valor pago:', 'satdz-payment-gateway' ); ?> <?php echo wp_kses_post( wc_price( $confirmed_amount / 100, array( 'currency' => $order->get_currency() ) ) ); ?></p>
			<?php endif; ?>
			<?php if ( $paid ) : ?>
			<a class="satdz-ip__button" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Continuar comprando</a>
			<?php elseif ( ! $closed ) : ?>
			<button class="satdz-ip__button" type="button" data-ip-refresh>Verificar novamente</button>
			<p class="satdz-ip__feedback" data-ip-feedback></p>
			<?php endif; ?>
		</section>
		<?php
	}

	/**
	 * Monta a lista de itens para a InfinitePay a partir do pedido.
	 *
	 * Envia produtos (nome, quantidade, preço unitário), frete e taxas. Como a
	 * InfinitePay cobra a SOMA dos itens, o resultado é reconciliado ao centavo
	 * para bater exatamente com o total do pedido (impostos/descontos/arredondamento).
	 *
	 * @param WC_Order $order
	 * @return array
	 */
	protected function build_items( $order ) {
		$items = array();
		$sum   = 0;

		// Produtos.
		foreach ( $order->get_items() as $item ) {
			$qty        = max( 1, (int) $item->get_quantity() );
			$line_total = (float) $order->get_line_total( $item, true, false ); // com imposto, após desconto, sem arredondar.
			$unit_cents = max( 0, (int) round( $line_total / $qty * 100 ) );

			if ( $unit_cents === 0 ) {
				continue;
			}
			$items[] = array(
				'description' => $this->item_desc( $item->get_name() ),
				'quantity'    => $qty,
				'price'       => $unit_cents,
			);
			$sum += $unit_cents * $qty;
		}

		// Frete.
		$shipping = (float) $order->get_shipping_total() + (float) $order->get_shipping_tax();
		if ( $shipping > 0 ) {
			$c       = (int) round( $shipping * 100 );
			$items[] = array(
				'description' => __( 'Frete', 'satdz-payment-gateway' ),
				'quantity'    => 1,
				'price'       => $c,
			);
			$sum += $c;
		}

		// Taxas adicionais (fees).
		foreach ( $order->get_fees() as $fee ) {
			$c = (int) round( ( (float) $fee->get_total() + (float) $fee->get_total_tax() ) * 100 );
			if ( $c > 0 ) {
				$items[] = array(
					'description' => $this->item_desc( $fee->get_name() ),
					'quantity'    => 1,
					'price'       => $c,
				);
				$sum += $c;
			}
		}

		$total_cents = max( 0, (int) round( (float) $order->get_total() * 100 ) );

		// Sem itens itemizáveis (ex.: só desconto) — cai para linha única com o total.
		if ( empty( $items ) ) {
			return array(
				array(
					/* translators: %s: WooCommerce order number. */
					'description' => sprintf( __( 'Pedido #%s', 'satdz-payment-gateway' ), $order->get_order_number() ),
					'quantity'    => 1,
					'price'       => $total_cents,
				),
			);
		}

		// Reconcilia a diferença de centavos na última linha para o total bater exatamente.
		$diff = $total_cents - $sum;
		if ( 0 !== $diff ) {
			$last       = count( $items ) - 1;
			$line_total = $items[ $last ]['price'] * $items[ $last ]['quantity'] + $diff;

			if ( $line_total <= 0 ) {
				// Defensivo: se algo saiu muito fora, envia linha única com o total.
				return array(
					array(
						/* translators: %s: WooCommerce order number. */
						'description' => sprintf( __( 'Pedido #%s', 'satdz-payment-gateway' ), $order->get_order_number() ),
						'quantity'    => 1,
						'price'       => $total_cents,
					),
				);
			}

			if ( 1 === $items[ $last ]['quantity'] ) {
				$items[ $last ]['price'] = $line_total;
			} else {
				// Colapsa a última linha para quantidade 1 absorvendo a diferença.
				$items[ $last ]['description'] .= ' (x' . $items[ $last ]['quantity'] . ')';
				$items[ $last ]['quantity']     = 1;
				$items[ $last ]['price']        = $line_total;
			}
		}

		return $items;
	}

	/**
	 * Normaliza a descrição de um item (sem HTML, limitada em tamanho).
	 */
	protected function item_desc( $name ) {
		$name = trim( wp_strip_all_tags( (string) $name ) );
		if ( '' === $name ) {
			$name = __( 'Item', 'satdz-payment-gateway' );
		}
		return function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 120 ) : substr( $name, 0, 120 );
	}

	/**
	 * Monta a URL de callback (retorno ou webhook) para um pedido.
	 */
	protected function get_callback_url( $order, $webhook = false ) {
		$args = array(
			'order_id' => $order->get_id(),
			'key'      => $order->get_order_key(),
		);
		if ( $webhook ) {
			$args['webhook'] = 1;
            $token = (string) $this->order_meta( $order, '_satdpaga_webhook_token' );
            if ( $token ) {
                unset( $args['key'] );
                $args['token'] = $token;
            }
		}
		return add_query_arg( $args, WC()->api_request_url( self::CALLBACK ) );
	}

	/**
	 * Extrai a URL de checkout da resposta da InfinitePay (tolerante a variações de campo).
	 */
	protected function extract_url( $response ) {
		if ( ! is_array( $response ) ) {
			return '';
		}
		foreach ( array( 'url', 'checkout_url', 'link', 'payment_url' ) as $key ) {
			if ( ! empty( $response[ $key ] ) && $this->is_checkout_url( $response[ $key ] ) ) {
				return $response[ $key ];
			}
		}
		// Alguns retornos aninham em "data".
		if ( ! empty( $response['data'] ) && is_array( $response['data'] ) ) {
			return $this->extract_url( $response['data'] );
		}
		return '';
	}

	/**
	 * Extrai o slug do link da resposta ou, em último caso, do último segmento da URL.
	 */
	protected function extract_slug( $response, $url = '' ) {
		if ( is_array( $response ) ) {
			if ( ! empty( $response['invoice_slug'] ) && is_string( $response['invoice_slug'] ) ) {
				return sanitize_text_field( $response['invoice_slug'] );
			}
			if ( ! empty( $response['slug'] ) && is_string( $response['slug'] ) ) {
				return sanitize_text_field( $response['slug'] );
			}
			if ( ! empty( $response['data']['slug'] ) && is_string( $response['data']['slug'] ) ) {
				return sanitize_text_field( $response['data']['slug'] );
			}
		}
		if ( $url ) {
			$path = wp_parse_url( $url, PHP_URL_PATH );
			if ( $path ) {
				$segment = basename( untrailingslashit( $path ) );
				if ( $segment ) {
					return sanitize_text_field( $segment );
				}
			}
		}
		return '';
	}

	/**
	 * Log padronizado.
	 */
	public function log( $message ) {
		if ( $this->debug && isset( $this->logger ) ) {
			$this->logger->info( $message, array( 'source' => 'satdpaga_infinitepay' ) );
		}
	}
}
