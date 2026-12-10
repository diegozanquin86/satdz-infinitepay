# SATDZ Payment Gateway for WooCommerce

Edição 1.4.0 candidata à revisão do WordPress.org. Integração independente e não oficial, mantida por Diego ZANQUIN, com créditos à base original de Flavio. Atualizações desta edição serão fornecidas exclusivamente pelo WordPress.org após aprovação. Não instale simultaneamente com a edição GitHub (mesmo gateway e classes). Consulte [readme.txt](readme.txt) para instalação, serviços externos, privacidade e histórico; [LICENSE.txt](LICENSE.txt) e [SECURITY.md](SECURITY.md) para licença e segurança.

Testes básicos de integração concluídos em WordPress 7.2 e PHP 8.5. Revisão final e aprovação ainda pendentes.

## Revisão do Plugin Check

Documentação em inglês, nome e slug próprios, comentários para tradutores, sanitização do método HTTP e remoção do carregamento manual de traduções. Exceções pontuais para travas atômicas e callbacks externos autenticados. O campo Tested up to foi preenchido com 7.2 após os testes básicos. O usuário WordPress.org do mantenedor ainda precisa ser confirmado.

## Testes realizados em 09/12/2026

- Pix e cartão aprovados, retorno à loja e status Processando confirmados no ambiente de teste.
- Desconto Pix de 7% exibido corretamente sem frete.
- Validação específica do desconto com frete nesta edição ainda não documentada.
- Último Plugin Check: um erro de cabeçalho Tested up to ausente e nenhum alerta. Cabeçalho corrigido; repetir a verificação no novo ZIP.

