# Payment Gateway for InfinitePay

Edição experimental 1.4.7, preparada para publicação no WordPress.org após testes. Integração independente e não oficial, mantida por Diego ZANQUIN, com créditos à base original de Flavio. Atualizações desta edição são distribuídas exclusivamente pelo WordPress.org. Não instale simultaneamente com a edição GitHub. Consulte [readme.txt](readme.txt) para instalação, serviços externos, privacidade e histórico; [LICENSE.txt](LICENSE.txt) e [SECURITY.md](SECURITY.md) para licença e segurança.

Testes básicos de integração concluídos em WordPress 7.2 e PHP 8.5. A edição 1.4.2 foi publicada. A edição 1.4.5 está em preparação para publicação.

## Revisão do Plugin Check

Documentação em inglês, nome e slug próprios, comentários para tradutores, sanitização do método HTTP e remoção do carregamento manual de traduções. Exceções pontuais para travas atômicas e callbacks externos autenticados. O campo Tested up to foi preenchido com 7.2 após os testes básicos. O usuário WordPress.org do mantenedor é diegozanquin.

## Testes realizados em 09/12/2026

- Pix e cartão aprovados, retorno à loja e status Processando confirmados no ambiente de teste.
- Desconto Pix de 7% exibido corretamente sem frete.
- Validação específica do desconto com frete nesta edição ainda não documentada.
- Último Plugin Check: um erro de cabeçalho Tested up to ausente e nenhum alerta. Cabeçalho corrigido; repetir a verificação no novo ZIP.


## Revisão WordPress.org — 1.4.1

- Prefixo exclusivo `satdpaga` em declarações e novos registros, incluindo transients, identificador do gateway, handles e reservas de transações.
- Leitura de metadados antigos, verificação de reservas anteriores e callbacks/retries legados mantidos para compatibilidade; novas cobranças usam os nomes novos.
- A configuração do novo gateway precisa ser refeita; a constante opcional passa a ser `SATDPAGA_API_KEY`.
- Créditos: diegozanquin e flavio. Links diretos dos termos, privacidade e contrato InfinitePay no readme.txt.
- A edição 1.4.1 ainda precisa de testes e novo Plugin Check. Não substituir o plugin da loja original.

## 1.4.2

Corrigido o caminho de carregamento da integração com WooCommerce Blocks que apontava para um arquivo inexistente na 1.4.1. A lógica de pagamento permanece inalterada. Adicionada validação de arquivos referenciados no workflow. Testes de ativação e pagamento ainda pendentes.

## 1.4.3

Novo nome de exibição: Payment Gateway for InfinitePay. A lista pública de colaboradores, as seis capturas e seus créditos originais foram preservados conforme a documentação atual. Sem alterações na lógica de pagamentos. Validar antes de publicar.

## 1.4.4

Versão de teste para distinguir a nova atualização da 1.4.3 (não publicada). Exibe desconto Pix e valor confirmado no resumo do cliente e no painel administrativo. Não recalcula os totais contábeis nem os saldos de reembolso. Revalidar a apresentação antes de publicar.

## 1.4.5 — laboratório

Piloto restrito a novas cobranças Pix, sem impostos ou descontos anteriores, com validação do desconto confirmado e plano persistido para evitar duplicação. Não altera pedidos antigos. Não publicar sem testes em WooCommerce real, incluindo frete, cartão, repetição de webhook, HPOS, relatórios e reembolso. Casos não suportados mantêm a apresentação da 1.4.4.

## Validação da 1.4.5 em 14/12/2026

- Workflow de laboratório 49419646858: validação PHP e simulações aprovadas.
- Pedido 12503: Pix de R$ 5,00 com desconto de R$ 0,35; total e campo Pago de R$ 4,65.
- Pedido 12505: mercadoria de R$ 5,00, frete de R$ 29,49, desconto de R$ 0,35, total de R$ 34,14 confirmado no extrato.
- Reembolso manual de R$ 34,14 registrado no WooCommerce; devolução pelo provedor não confirmada. Não há suporte a estorno automático.
- Pendências: cartão na 1.4.5, Plugin Check, testes dos cenários com impostos/cupons, HPOS e relatórios. Não publicar antes de validar o candidato final.

## 1.4.6 — laboratório

Corrige arredondamento do Pix confirmado e agenda novas consultas após webhook autenticado. Solicita eventos paid/refunded nas novas cobranças. Painel de assistência ao estorno e aviso experimental do webhook, sem devolver dinheiro, alterar status ou criar reembolso. O formato do payload de estorno ainda precisa ser validado com evento real. Não publicar antes dos testes de regressão e da conferência no WooCommerce.

## 1.4.7 — laboratório

A 1.4.6 confirmou o pedido 12484 via Pix de R$ 3,07 antes do retorno do cliente em 15/12/2026. A nova edição preserva a lógica de confirmação e assistência de estorno. Estende experimentalmente a conciliação de novos pedidos com cupons e imposto simples: uma linha tributada, uma alíquota histórica não composta, sem imposto no frete/taxas adicionais, com valores representáveis ao centavo. Cupons anteriores permanecem registrados. Casos complexos continuam com a conciliação visual. Não recalcula pedidos antigos já pagos. Testes unitários simulados e validação real do WooCommerce ainda necessários; não publicar automaticamente.
