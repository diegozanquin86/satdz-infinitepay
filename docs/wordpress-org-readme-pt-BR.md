# Payment Gateway for InfinitePay — tradução pt-BR para o diretório

Rascunho para tradução da página pública (Stable Readme) no translate.wordpress.org. Não substitui o readme.txt original em inglês. A publicação da tradução depende do projeto de tradução e da aprovação das sugestões.

## Descrição curta

Receba pagamentos via Pix e cartão de crédito pelo checkout hospedado da InfinitePay, com confirmação de pagamento no servidor.

## Descrição

Uma integração independente e não oficial com a InfinitePay para lojas brasileiras que utilizam WooCommerce. Mantida por Diego ZANQUIN.

* Checkout hospedado para Pix e cartão de crédito.
* Confirmação de pagamento no servidor e processamento de webhooks.
* Desconto opcional no Pix somente sobre as mercadorias, sem incluir frete ou taxas adicionais.
* Configurações opcionais de endereço de entrega e preenchimento prévio do checkout.
* Guias de configuração da InfiniteTag e da chave de API.
* Exibição do valor efetivamente pago e do desconto Pix nos detalhes do pedido. Nos novos pedidos compatíveis, o total do WooCommerce é conciliado com o pagamento confirmado.

É necessário ter uma conta InfinitePay. Aplicam-se as tarifas e os termos do provedor. Os requisitos de endereço de cobrança do cartão são controlados pela InfinitePay. O plugin não coleta dados de cartão.

## Serviços externos

O plugin se conecta a https://api.checkout.infinitepay.io quando o lojista cria ou verifica um pagamento. As solicitações a /links incluem o identificador do lojista, a referência do pedido, os itens, os valores, os endereços de retorno e webhook, o nome, e-mail e telefone disponíveis do cliente e, opcionalmente, o endereço de entrega. As solicitações a /payment_check incluem identificadores do pedido e da transação e o identificador do link. Uma chave de API, quando configurada, autentica as solicitações. O comprador é redirecionado ao checkout hospedado em https://checkout.infinitepay.io. A InfinitePay pode enviar notificações de pagamento de volta à loja.

Documentação do serviço: https://www.infinitepay.io/checkout-documentacao
Provedor: CloudWalk Instituição de Pagamento e Serviços Ltda. (InfinitePay).
Termos de uso: https://www.infinitepay.io/legal/termos-de-uso
Aviso de privacidade: https://www.infinitepay.io/legal/aviso-de-privacidade
Contrato de afiliação do lojista: https://www.infinitepay.io/legal/contrato-de-afiliacao

Os lojistas devem informar esse compartilhamento de dados em sua política de privacidade. As opções avançadas exigem uma chave de API. Nunca publique credenciais.

## Instalação

1. Instale e ative este plugin com o WooCommerce ativo.
2. Acesse WooCommerce > Configurações > Pagamentos > InfinitePay.
3. Informe sua InfiniteTag sem o símbolo de dólar e configure a chave de API opcional.
4. Teste o checkout, a confirmação de pagamento e a conciliação antes de habilitar para clientes.

Não ative esta edição junto com a edição do GitHub. A versão 1.4.1 utiliza um novo identificador de método de pagamento; configure novamente o gateway após substituir a edição antiga. As referências de pagamentos existentes são lidas para fins de compatibilidade. Não troque de edição enquanto houver pagamentos em andamento sem antes testar e conciliá-los.

## Perguntas frequentes

**Posso remover o endereço de cobrança do cartão?**

Não. A opção de endereço de entrega não controla os campos obrigatórios de cobrança do cartão.

**Como o desconto Pix é registrado?**

Nos novos pedidos compatíveis, o desconto Pix confirmado é distribuído entre os valores dos produtos antes de marcar o pedido como pago. A extensão experimental permite conciliar pedidos sem impostos com descontos anteriores, e pedidos com uma única linha tributada por uma alíquota histórica não composta quando o valor final pode ser conciliado exatamente em centavos. O frete e as taxas adicionais são preservados. Casos não suportados, incluindo impostos sobre frete ou taxas adicionais e configurações tributárias complexas, mantêm os totais originais e exibem separadamente o valor confirmado. Pedidos antigos já pagos não são recalculados. Confira a conciliação antes de usar em produção.

**Posso reembolsar pagamentos diretamente pelo WooCommerce?**

O plugin não oferece reembolso automático pela InfinitePay. A tela do pedido apresenta um link para o provedor e informações para conciliação. Avisos de estorno, quando recebidos, exigem conferência manual. Devolva os valores pela InfinitePay e registre o reembolso correspondente no WooCommerce apenas uma vez. O registro manual no WooCommerce não devolve o dinheiro ao cliente. Confira a transação no provedor antes de registrar ou repetir um reembolso.

**Como são distribuídas as atualizações?**

Pelo WordPress.org. Esta edição não possui atualizador externo.

## Capturas de tela

1. Ative a InfinitePay e configure a InfiniteTag do lojista.
2. Crie uma chave de API na conta InfinitePay.
3. Informe a chave de API opcional e configure as preferências de endereço de entrega.
4. Configure descontos no Pix, validade do link de pagamento e registros de depuração.
5. Checkout hospedado com opções de pagamento via Pix e cartão de crédito.
6. Confirmação do pagamento e retorno à loja.

## Histórico de alterações

### 1.4.7

* Conciliação experimental do desconto Pix confirmado em novos pedidos com cupons comuns e impostos simples. Os registros de cupons existentes e os valores de frete são preservados. Suporte a uma única linha de produto tributada por uma alíquota histórica não composta, sem impostos no frete ou taxas adicionais, quando a conciliação exata em centavos é possível. Outras configurações tributárias continuam exibindo o pagamento confirmado separadamente. Pedidos antigos pagos não são recalculados.

### 1.4.6

* Aceita o desconto Pix autorizado arredondado ou truncado em centavos, preservando a validação de valores e transações.
* Agenda novas verificações de pagamento após webhook autenticado, quando necessário.
* Inclui assistência ao estorno na administração do pedido e solicita notificações de estorno para novos links. As notificações são informativas; o lojista deve conferir e realizar o estorno na InfinitePay. Não há reembolso automático nem alteração contábil disparada pelo aviso de estorno.

### 1.4.5

* Concilia o desconto Pix confirmado nos valores dos produtos antes da confirmação do pagamento, para novos pedidos sem impostos ou descontos anteriores. Frete e taxas adicionais não recebem desconto. Pedidos antigos e casos não suportados mantêm os totais contábeis originais e exibem o valor confirmado separadamente.

### 1.4.4

* Exibe o desconto Pix confirmado e o valor efetivamente pago no resumo do pedido e no painel administrativo do WooCommerce. Os totais contábeis e saldos de reembolso não são recalculados.
* Inclui as alterações da versão de teste 1.4.3, não publicada.

### 1.4.3

* Plugin renomeado para Payment Gateway for InfinitePay. O comportamento dos pagamentos, as configurações, os identificadores e a compatibilidade permanecem inalterados.
* Exibe o valor confirmado e o desconto Pix autorizado na página de confirmação do pedido, sem alterar o total original.

### 1.4.2

* Corrigido o caminho de inclusão do WooCommerce Blocks após as alterações de prefixo. A lógica de pagamento permanece inalterada em relação à versão 1.4.1. Exige testes de ativação e integração antes do reenvio.

### 1.4.1

* Revisão do WordPress.org: inclusão do mantenedor como colaborador, links diretos para termos e privacidade do serviço externo, e prefixos exclusivos para declarações, identificador do gateway, novos metadados, identificadores de scripts, transients e reservas de transações. Mantida a leitura de referências de pagamento e callbacks antigos para pedidos existentes. Exige novos testes de integração e Plugin Check antes do reenvio.

### 1.4.0

* Versão candidata à revisão do WordPress.org. Removido o atualizador externo, adaptados o nome e o domínio de tradução do plugin, documentado o serviço externo e corrigidos problemas de tradução e tratamento de dados de entrada. Mantidas as travas de pagamento e a autenticação de callbacks por token. Testados pagamentos básicos via Pix e cartão, retorno à loja e confirmação do pedido no WordPress 7.2 com PHP 8.5. O desconto Pix foi exibido corretamente sem frete; o teste separado de conciliação com frete e a verificação final pelo Plugin Check permaneciam pendentes.
