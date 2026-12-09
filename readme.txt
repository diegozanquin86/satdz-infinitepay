=== Gateway de Pagamentos para InfinitePay e WooCommerce ===
Contributors: flavio
Tags: woocommerce, infinitepay, pix, pagamento, checkout
Requires at least: 6.0
Requires PHP: 7.4
Stable tag: 1.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Meio de pagamento InfinitePay (Checkout Integrado) para WooCommerce, com Pix e cartão em até 12x.

== Créditos ==

Base original: Flavio. Adaptação e manutenção da versão SATDZ: Diego ZANQUIN (https://satdzz.com.br).

== Descrição ==

Este plugin adiciona a InfinitePay como forma de pagamento no WooCommerce usando o
Checkout Integrado (redirecionamento). O fluxo é:

1. O cliente escolhe "InfinitePay" no checkout e finaliza o pedido.
2. O plugin cria um link de pagamento na InfinitePay (POST /links) e redireciona
   o cliente para a tela de pagamento (Pix ou cartão em até 12x).
3. Após pagar, o cliente toca em Continuar na InfinitePay para voltar à loja (redirect_url).
4. O pagamento é confirmado de forma segura no servidor via POST /payment_check e,
   opcionalmente, via webhook. Só então o pedido é marcado como "Processando/Concluído".

== Serviços externos ==

Este plugin independente utiliza o serviço de pagamentos InfinitePay quando o lojista ativa e configura o meio de pagamento. É necessária uma conta InfinitePay. A criação e confirmação de cobranças usam https://api.checkout.infinitepay.io (POST /links e POST /payment_check). São enviados identificador da loja, referência do pedido, itens, valores, URLs de retorno e webhook, nome, e-mail e telefone disponíveis do comprador; endereço é enviado se o lojista habilitar o preenchimento opcional. A chave API, se configurada, autentica as chamadas. O comprador é redirecionado ao checkout hospedado, onde informa os dados de pagamento. O plugin não coleta dados do cartão. A InfinitePay processa os dados e pode enviar notificações de pagamento ao site. O serviço está sujeito aos termos e tarifas da InfinitePay. Consulte https://www.infinitepay.io/checkout-documentacao e https://www.infinitepay.io/ para documentação e acesso às políticas e termos do serviço. Informe o compartilhamento na política de privacidade da loja.

== Instalação ==

1. Copie a pasta `gateway-de-pagamentos-para-infinitepay-e-woocommerce` para `wp-content/plugins/`.
2. Ative o plugin em "Plugins".
3. Vá em WooCommerce > Configurações > Pagamentos > InfinitePay.
4. Ative, informe sua InfiniteTag (handle, sem o "$") e salve.

== Configuração da InfiniteTag ==

A InfiniteTag aparece no canto superior esquerdo do app InfinitePay (ex.: $sua_loja).
Informe apenas `sua_loja`, sem o "$".

== URLs de retorno / webhook ==

O plugin usa o endpoint interno da WooCommerce API:

  https://SEU-SITE/?wc-api=wc_infinitepay

O `redirect_url` aponta para a página de pedido recebido do WooCommerce. O `webhook_url` usa o endpoint acima. Ambos são gerados automaticamente por pedido. O retorno usa a chave do pedido; novos webhooks usam token exclusivo. Links antigos mantêm a validação anterior. Não é necessário configurar nada manualmente,
desde que sua loja esteja acessível publicamente (para webhooks funcionarem, a URL precisa
ser acessível pela internet — em localhost o webhook não chega, mas o retorno do cliente
e o payment_check no retorno continuam funcionando).

== Observações ==

* Compatível com HPOS (armazenamento de pedidos em tabelas próprias) e com o checkout em blocos.
* Os itens são reconciliados em centavos para corresponder ao total do pedido.
* Ative "Logs de depuração" e veja em WooCommerce > Status > Logs (fonte: infinitepay).

== Changelog ==

= 1.4.0 =
* Edição candidata ao WordPress.org: nome e domínio de tradução próprios, remoção do atualizador externo e documentação do serviço de pagamento. Não instalar simultaneamente com a edição GitHub. Testes de compatibilidade e revisão pendentes.

= 1.3.7 =
* Alternativa de atualização em página dedicada do WordPress, sem depender da resposta AJAX da lista de plugins. Exibe versão lida do disco na consulta manual. Mantém validação SHA-256 e atualização automática nativa. Causa da falha intermitente no AJAX ainda não confirmada; testar versões consecutivas e saltos.

= 1.3.6 =
* Link direto às configurações do Checkout Integrado e guia visual para criar uma API Key. Orientações de segurança sempre visíveis. Nenhuma alteração na autenticação ou no processamento de pagamentos.

= 1.3.5 =
* Link direto ao painel InfinitePay e exemplo visual da InfiniteTag abaixo do campo de configuração, sem dados de contas reais. Nenhuma alteração no processamento de pagamentos.

= 1.3.4 =
* Nome exibido na lista de plugins alterado para InfinitePay para WooCommerce. Autor, créditos originais, pasta, repositório, configurações e funcionamento preservados.

= 1.3.3 =
* Versão de teste da atualização nativa a partir da 1.3.2, sem alterações na lógica de pagamento ou no atualizador. Teste manual na loja SATDZ concluído com mensagem de sucesso em 08/12/2026.

= 1.3.2 =
* Atualizador compara a versão publicada com o cabeçalho efetivamente instalado no disco e não limpa o cache de releases durante a instalação. Tentativa de corrigir mensagens indevidas de atualização; requer teste na loja, inclusive com Rollback. Verificação SHA-256 e fluxo de pagamento preservados.

= 1.3.1 =
* Desconto Pix calculado apenas sobre mercadorias após cupons, incluindo tributos dos itens; exclui frete e taxas adicionais. Converte para percentual efetivo do link, com arredondamento conservador; pode resultar em desconto alguns centavos menor. Mantém validação por pedido e links anteriores. Desative descontos globais na InfinitePay para evitar aplicação fora do plugin. Teste real necessário.

= 1.3.0 =
* Desconto Pix opcional por link com API Key, desativado por padrão. Guarda o desconto autorizado por pedido e valida o valor original e o valor pago na consulta autenticada. Divergências exigem revisão manual. Total original do WooCommerce preservado; desconto e valor pago registrados para conciliação. Testar em ambiente de homologação antes de ativar.

= 1.2.9 =
* Opções por link para taxas de parcelamento, Pix e validade, com API Key. Configurações anteriores preservadas por padrão.
* Limpeza do cache próprio após atualização; compatibilidade com Rollback ainda requer teste.
* Descontos não habilitados até validar a conciliação de valores com a API.

= 1.2.8 =
* Preenchimento opcional com endereço de cobrança para pedidos virtuais e diagnóstico de país ou CEP ausente, sem registrar dados pessoais.

= 1.2.7 =
* Preenchimento opcional de endereço de entrega de pedidos físicos brasileiros e diagnóstico sem dados pessoais ou chave API.

= 1.2.6 =
* Botão Verificar atualização agora na lista de plugins, protegido por permissão e nonce; limpa o cache e consulta o GitHub imediatamente.
* Cache de releases válidas de 15 minutos (5 minutos em caso de falha); exibe versão instalada, disponível e horário da consulta manual. A instalação automática segue o agendamento do WordPress.

= 1.2.5 =
* Opção de endereço de entrega por cobrança no WooCommerce. Requer API Key; por padrão respeita a conta InfinitePay. Não altera links existentes nem campos obrigatórios de segurança.

= 1.2.4 =
* Versão de validação da atualização pelo GitHub, sem alterações no fluxo de pagamento.

= 1.2.3 =
* Edição GitHub anterior: atualizações a partir de releases estáveis do GitHub, com verificação SHA-256.
* Atualização automática opcional pelo painel Plugins; requer repositório público e ZIP instalável publicado.

= 1.2.2 =
* Referências únicas por cobrança, token exclusivo para novos webhooks e validação do slug quando informado na criação do link.
* Limite por pedido para consultas à API e agendamento de novas tentativas; reserva persistente de transações para impedir reutilização em outros pedidos.
* Alertas de segurança nas notas do pedido e logs opcionais sem credenciais.
* Chave de API opcional via constante WC_INFINITEPAY_API_KEY no wp-config.php (não publicar esse arquivo).
* Licença GPLv2 ou posterior e instruções de publicação. Plugin independente, não oficial.
* Validação em loja de testes necessária antes de produção; cobranças anteriores mantêm identificadores e URLs originais.


= 1.2.1 =
* Atualização da identificação do autor e do site, preservando os créditos originais e a licença. Nenhuma alteração no fluxo de pagamento.

= 1.1.0 =
* Itens do pedido enviados individualizados (produtos + frete + taxas), com total reconciliado ao centavo.
* Campo opcional de Chave de API (enviada como Authorization: Bearer).
* Reaproveitamento do link de pagamento enquanto o pedido estiver pendente e o total não mudar (evita links duplicados).

= 1.0.0 =
* Versão inicial: Checkout Integrado com criação de link, retorno e confirmação via payment_check + webhook.

= 1.2.0 (adaptação SATDZ) =
* Novos links retornam diretamente à página de pedido recebido do WooCommerce; links antigos mantêm o callback original.
* Tela de confirmação com status real, consulta periódica e novas tentativas de confirmação pelo Action Scheduler/WP-Cron.
* Webhook usa invoice_slug, valida pedido/chave/NSU e responde erro quando não confirmado.
* Confirmação via API com amount igual ao total original, paid_amount suficiente e controle de concorrência via MySQL/MariaDB GET_LOCK.
* Correção de X-Api-Key e phone_number. Com API Key válida, novos links usam single_payment. Sem chave, a API pode permitir pagamento adicional: encaminhar divergências para revisão manual.
* Mantém a pasta e o identificador do gateway para preservar configurações. Logs sem payloads; não apaga logs antigos.
* Não automatiza estornos nem altera juros/descontos da conta. Pedidos cancelados ou valores divergentes requerem revisão manual.
* A InfinitePay controla o botão Continuar após pagamento. O webhook confirma mesmo sem retorno do navegador. Excluir checkout, pedido recebido e WC API do cache/CDN; garantir WP-Cron/Action Scheduler ativos.
* Testar em ambiente de homologação antes de uso real: pagamento Pix, cartão, retorno, webhook sem retorno, valores divergentes e notificações repetidas.
