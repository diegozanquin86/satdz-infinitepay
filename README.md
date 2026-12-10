# SATDZ Payment Gateway for WooCommerce

Edição 1.4.2 candidata à revisão do WordPress.org. Integração independente e não oficial, mantida por Diego ZANQUIN, com créditos à base original de Flavio. Atualizações desta edição serão fornecidas exclusivamente pelo WordPress.org após aprovação. Não instale simultaneamente com a edição GitHub. Consulte [readme.txt](readme.txt) para instalação, serviços externos, privacidade e histórico; [LICENSE.txt](LICENSE.txt) e [SECURITY.md](SECURITY.md) para licença e segurança.

Testes básicos de integração concluídos em WordPress 7.2 e PHP 8.5. Revisão final e aprovação ainda pendentes.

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
