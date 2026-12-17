# Rendfy

Aplicação web em PHP e MySQL para organizar uma carteira de investimentos e acompanhar o Dividend Yield mensal informado pelo usuário. O projeto foi estruturado para execução local com Apache e MySQL, incluindo XAMPP.

## Funcionalidades atuais

- Cadastro e autenticação de contas com senha armazenada por hash.
- Cadastro, edição, exclusão e filtro de ativos por categoria.
- Busca de ativos por nome no Dashboard.
- Modo de privacidade no Dashboard, com preferência salva por conta neste navegador.
- Meta mensal de renda passiva salva localmente por ID interno da conta.
- Ordenação da lista de ativos por nome, investimento, rendimento ou Dividend Yield, sem recarregar.
- Participação percentual de cada ativo no total da carteira, com indicador visual na tela de detalhes.
- Dashboard com indicadores da carteira e gráfico de distribuição entre FIIs e ações.
- Exportação da carteira do usuário autenticado em CSV compatível com Excel.
- Resumo de valor investido, proventos mensais informados e DY da carteira.
- Perfil com edição de dados e envio de foto.
- Proteção CSRF nos formulários e ações que alteram dados.

## Regra de cálculo

O DY mensal de cada ativo é calculado pela fórmula:

```text
DY mensal (%) = (quantidade × dividendo por unidade no mês ÷ total investido) × 100
```

O status visual considera negativo somente um DY menor ou igual a zero. Um valor positivo abaixo de 1% continua sendo positivo.

`vPago` representa o total investido no ativo. `vRecebido` representa o dividendo por cota ou ação no mês informado. O sistema ainda mantém apenas o valor do mês atual; não há histórico de movimentações nem série histórica de proventos.

## Tecnologias

- PHP e PDO
- MySQL ou MariaDB
- HTML, CSS e JavaScript
- Font Awesome via CDN
- Chart.js via CDN para o gráfico de distribuição

Não há dependências PHP externas nem etapa de build de frontend.

## Executar localmente

1. Coloque o projeto em uma pasta servida pelo Apache, por exemplo `C:\xampp\htdocs\Rendfy`.
2. Inicie Apache e MySQL pelo painel do XAMPP.
3. No phpMyAdmin, crie ou selecione o banco `Rendify_Calc_Invest` e importe [`backend/database/Rendfy.sql`](backend/database/Rendfy.sql). O nome do banco preserva a compatibilidade com instalações anteriores.
4. Copie `.env.example` para `.env` na raiz do projeto e ajuste host, porta, banco, usuário e senha para o seu MySQL. O `.env` local é ignorado pelo Git.
5. Abra `http://localhost/Rendfy/`.

O usuário padrão do MySQL no XAMPP costuma ser `root` sem senha, mas configure os valores conforme o seu ambiente. Não use credenciais locais em ambientes públicos.

## Estrutura

```text
Rendfy/
├── backend/
│   ├── database/       # conexão PDO, CRUD e esquema SQL
│   ├── domain/         # cálculo financeiro e validações
│   ├── security/       # proteção CSRF
│   └── Recebe*.php     # processadores dos formulários
├── frontend/css/       # estilos da aplicação
├── uploads/            # fotos de perfil
├── .env.example        # modelo de configuração local
└── *.php               # páginas da aplicação
```

## Segurança e configuração

- Configure as credenciais somente no `.env` local; não publique esse arquivo.
- O diretório `uploads/` precisa permitir gravação pelo Apache para envio de fotos.
- As ações de criação, edição e exclusão validam os dados no servidor e usam tokens CSRF.
- A conexão PDO usa prepared statements nativos e mensagens genéricas para falhas de conexão.

## Testes

Execute os testes das regras financeiras e validações com o PHP CLI:

```bash
php tests/run.php
```

Na tela de detalhes financeiros, use **Exportar CSV** para baixar os ativos da conta autenticada. O arquivo usa UTF-8 com BOM, separador por ponto e vírgula e valores decimais com vírgula, adequado ao Excel em português brasileiro.

## Limitações conhecidas

- O histórico mensal de proventos ainda não é armazenado; projeções e gráficos históricos dependem dessa evolução do banco.
- O cadastro pede o total investido e o dividendo por unidade do mês; mantenha esses significados consistentes ao inserir dados.
- O projeto não fornece recomendação de compra ou venda de ativos.
