# InfinitePay para WooCommerce

Integração comunitária, independente e não oficial da InfinitePay com o WooCommerce. Pix e cartão por checkout hospedado, confirmação no servidor e retorno para a loja.

**Versão:** 1.3.7 — candidata a teste. **Manutenção da adaptação:** Diego ZANQUIN — [SATDZ](https://satdzz.com.br). **Base original:** Flavio.

## Novidades da versão 1.3.7

- Botão Atualizar em página dedicada quando uma nova versão estiver disponível, utilizando o instalador nativo do WordPress sem a atualização rápida AJAX.
- Consulta manual informa a versão instalada lida do disco. Verificação SHA-256 e atualizações automáticas mantidas.
- Alternativa para investigar a falha intermitente; a causa do erro AJAX e sua relação com saltos de versão ainda não foram confirmadas.

## Novidades da versão 1.3.6

- Link direto às [configurações do Checkout Integrado](https://app.infinitepay.io/external-checkout#configuracoes).
- Guia visual para localizar API Keys, criar uma chave e preencher o campo com segurança.
- Nenhuma alteração na autenticação ou no processamento de pagamentos.

## Novidades da versão 1.3.5

- Link direto ao painel InfinitePay abaixo do campo InfiniteTag.
- Guia visual para localizar a identificação e preenchê-la sem o símbolo $.

## Novidades da versão 1.3.4

- Nome exibido no WordPress simplificado para **InfinitePay para WooCommerce**.
- Autor Diego ZANQUIN, créditos originais, configurações, pagamentos e atualizador preservados. O repositório e os nomes dos arquivos de distribuição permanecem iguais para manter a compatibilidade.

## Novidades da versão 1.3.3

- Versão de teste para verificar a conclusão da atualização a partir da 1.3.2, sem alterações no processamento de pagamentos ou no atualizador. Teste manual na loja SATDZ concluído com mensagem de sucesso em 08/12/2026.

## Novidades da versão 1.3.2

- Comparação da versão publicada com o cabeçalho instalado no disco, inclusive após substituição do plugin.
- Evita invalidar o cache de releases durante a instalação. Correção candidata a teste para mensagens indevidas de falha; não oculta erros reais.
- Verificação SHA-256, desconto Pix somente nas mercadorias e demais funcionalidades preservados.

## Novidades da versão 1.3.1

- Desconto Pix somente sobre mercadorias após cupons, incluindo tributos dos itens, sem frete ou taxas adicionais.
- Percentual efetivo calculado para o link da InfinitePay; arredondamento conservador pode reduzir o desconto em alguns centavos.
- Validação do valor autorizado preservada. Aplica-se a novos links; desative descontos globais na InfinitePay para evitar descontos fora do plugin. Teste real necessário.

## Novidades da versão 1.3.0

- Desconto percentual exclusivo para Pix, configurável no WooCommerce (0% desativa).
- Autorização do desconto registrada por pedido, sem depender de alterações posteriores na configuração.
- Conferência do valor original e do valor efetivamente pago pela API da InfinitePay.
- Registro do desconto aplicado para conciliação financeira. O total original do pedido permanece inalterado.
- Pagamentos divergentes permanecem sujeitos a revisão manual.

**Atenção:** recurso desativado por padrão. Requer API Key e Pix disponível. A conciliação com desconto ainda precisa de teste real antes do uso em produção.

## Histórico das melhorias SATDZ

| Versão | Melhorias |
| --- | --- |
| 1.3.7 | Alternativa de atualização em página dedicada e leitura da versão no disco. |
| 1.3.6 | Link e guia visual para configurar a API Key. |
| 1.3.5 | Link e guia visual para configurar a InfiniteTag. |
| 1.3.4 | Simplificação do nome exibido no WordPress. |
| 1.3.3 | Teste de atualização a partir da 1.3.2. |
| 1.3.2 | Revisão da sincronização de versões e cache do atualizador. |
| 1.3.1 | Desconto Pix sem desconto no frete ou taxas adicionais. |
| 1.3.0 | Desconto Pix opcional e validação do desconto autorizado. |
| 1.2.9 | Configuração de taxas de parcelamento, Pix, validade do link e limpeza de cache após atualização. |
| 1.2.8 | Preenchimento de endereço de cobrança em pedidos virtuais e diagnóstico de endereço. |
| 1.2.7 | Preenchimento opcional do endereço de entrega e logs sem valores de endereço ou chave API. |
| 1.2.6 | Botão de verificação imediata de atualizações e cache reduzido para 15 minutos. |
| 1.2.5 | Controle da etapa de endereço de entrega por link. |
| 1.2.4 | Versão de teste da atualização pelo GitHub. |
| 1.2.3 | Atualizações nativas do WordPress pelo GitHub com verificação SHA-256. |
| 1.2.2 | Token de webhook, referência única, proteção contra reutilização de transações e alertas de segurança. |
| 1.2.1 | Identificação de Diego ZANQUIN como mantenedor da adaptação. |
| 1.2.0 | Tela de confirmação, retorno à loja e reforço da validação de pagamento. |

Histórico detalhado: [readme.txt](readme.txt). Downloads: [Releases](https://github.com/diegozanquin86/satdz-infinitepay/releases).

## Instalação

Instale o ZIP do plugin em Plugins > Adicionar plugin > Enviar plugin. Em WooCommerce > Configurações > Pagamentos > InfinitePay, informe sua InfiniteTag e, opcionalmente, a chave API. Não publique credenciais, wp-config.php, banco de dados ou logs.

Requisitos declarados: WordPress 6.0+, WooCommerce 6.0+, PHP 7.4+, HTTPS e MySQL/MariaDB com GET_LOCK. Teste a compatibilidade com sua instalação antes de uso real. Exclua checkout, retorno e webhook do cache. Mantenha Action Scheduler/WP-Cron ativos.

Em WooCommerce > Configurações > Pagamentos > InfinitePay, escolha se a InfinitePay deve solicitar o endereço de entrega. Para dispensá-lo explicitamente em novas cobranças, selecione Não solicitar novamente e configure uma API Key válida. Sem chave, vale o painel da InfinitePay. Campos de segurança do cartão podem continuar sendo exigidos.

A opção Preencher endereço automaticamente envia os campos disponíveis do endereço de entrega em novos pedidos brasileiros, usando o endereço de cobrança quando não houver entrega física. Não exige API Key. Número e bairro dependem dos campos gravados pelo checkout. Informe esse compartilhamento na política de privacidade. O checkout hospedado pode continuar exigindo confirmação dos dados.

As configurações avançadas permitem escolher taxas de parcelamento assumidas pela loja, disponibilidade de Pix e validade do link, com API Key. Por padrão não sobrescrevem a conta. Links existentes não são alterados. Desconto Pix opcional (0 desativa), exige API Key e Pix disponível. O desconto autorizado fica registrado por pedido. O total original permanece no WooCommerce e a diferença é registrada nas notas e metadados para conciliação. Se a API retornar valores diferentes dos esperados, o pedido requer revisão manual. Teste o pagamento e a conciliação antes de ativar em produção.

## Segurança

A aprovação depende de consulta à API e verificação de valores, nunca apenas do retorno do navegador. Novos links usam referência única e token de webhook; a reserva de transação é persistente por instalação. A chave opcional pode ser definida no wp-config.php pela constante `WC_INFINITEPAY_API_KEY`, que prevalece sobre a configuração do painel. Nunca compartilhe esse arquivo. Links antigos mantêm sua autenticação original. Não há estorno automático. Consulte [SECURITY.md](SECURITY.md).

## Antes de usar em produção

Teste Pix e cartão, retorno aprovado, webhook sem retorno, pagamentos divergentes, notificações repetidas, transações reutilizadas, links anteriores à atualização e funcionamento com HPOS e checkout clássico/em blocos. Não houve teste real de pagamento nesta revisão.

Documentação da API: https://www.infinitepay.io/checkout-documentacao

Mais informações e histórico: [readme.txt](readme.txt).

## Licença

GPL-2.0-or-later. Consulte [LICENSE.txt](LICENSE.txt). Créditos da base original preservados. InfinitePay e WooCommerce são marcas de seus respectivos titulares; este projeto não é afiliado a eles.

## Atualizações pelo GitHub

Na lista de plugins, use **Verificar atualização agora** para limpar os caches de atualização e consultar o GitHub imediatamente. A mensagem informa a versão instalada, disponível e horário da consulta, ou avisa se não houver uma release válida. O cache interno dura 15 minutos em caso de sucesso e 5 minutos em caso de falha; o agendamento automático continua sendo controlado pelo WordPress.

Repositório esperado: https://github.com/diegozanquin86/satdz-infinitepay (público). Ative as atualizações automáticas na lista de plugins do WordPress, se desejar. O WordPress verifica periodicamente novas versões; depende de WP-Cron e acesso HTTPS ao GitHub.

Para publicar, incremente o cabeçalho Version, a constante WC_INFINITEPAY_VERSION e Stable tag; teste; crie uma release estável com tag `vX.Y.Z` e anexe o ZIP `SATDZ-InfinitePay-X.Y.Z.zip`, contendo a pasta `wc-infinitepay/` na raiz. O asset deve ter digest SHA-256 disponibilizado pela API do GitHub. Não use o ZIP automático do código-fonte. Rascunhos e pré-releases são ignorados. Recomenda-se exigir 2FA, proteger a conta e usar releases imutáveis. Não publique versões sem testes.
