Rendfy
Gestão de carteira e acompanhamento de proventos mensais

O Rendfy é uma aplicação web para organizar ações e fundos imobiliários, comparar os rendimentos de cada ativo e acompanhar uma meta mensal de renda.

Ao cadastrar uma posição, o usuário informa a quantidade de ações ou cotas, o total pago e o provento por unidade. O painel reúne esses dados para mostrar quanto cada ativo representa na carteira e quanto falta para atingir a meta do mês.
<img width="1353" height="768" alt="image" src="https://github.com/user-attachments/assets/ddaa701d-17ec-49c2-8995-902d6517229c" />
— Visão geral do dashboard

Funcionalidades
- Cadastro de usuários, autenticação e edição de perfil.
- Cadastro, edição e exclusão de ativos por usuário.
- Busca por nome, filtro por categoria e ordenação por valor investido, proventos ou rendimento percentual.
- Visualização da participação de cada ativo e da distribuição do capital por categoria.
- Acompanhamento da meta mensal em reais e opção de ocultar valores na tela.
- Exportação dos detalhes da carteira em CSV.
Gestão de ativos
A lista permite comparar posições e identificar os ativos que ficaram abaixo da referência mensal de 1% definida no projeto.
<img width="1353" height="766" alt="image" src="https://github.com/user-attachments/assets/b74b7ae1-6051-41ef-86b2-022ca0bb7838" />
— Lista de ativos

Detalhes financeiros
O Dividend Yield (DY) mensal sobre o custo mostra a relação entre os proventos do mês e o total pago. Para calcular o percentual da carteira, o Rendfy divide a soma dos proventos pelo total investido. Assim, cada posição tem um peso proporcional ao seu custo.
<img width="1364" height="768" alt="image" src="https://github.com/user-attachments/assets/b58bc6ee-481a-4c8d-bb2c-9d0093489e19" />
 — Resumo financeiro


Visualização no celular
O usuário pode consultar os indicadores e acompanhar a meta mensal em uma tela menor. O modo de privacidade permite ocultar os valores ao compartilhar a tela.
<img width="1366" height="768" alt="image" src="https://github.com/user-attachments/assets/9e0e8b1d-078b-433e-b329-5ef18c38b323" />
— Versão mobile

Tecnologias
- Front-end — HTML, CSS e JavaScript para a interface responsiva, os filtros e a ordenação.
- Visualização de dados — Chart.js para o gráfico de distribuição da carteira.
- Back-end — PHP para autenticação, validação, cálculos e geração do CSV.
- Banco de dados — MySQL com acesso via PDO e consultas parametrizadas.
Requisitos
Para executar o projeto localmente, utilize Apache, PHP com suporte a PDO para MySQL e um banco MySQL ou MariaDB. O XAMPP reúne esses componentes e inclui o phpMyAdmin.
Configuração e execução local
1. Ambiente
Baixe o repositório e extraia a pasta com o nome Rendfy dentro de htdocs do XAMPP. Inicie o Apache e o MySQL pelo painel de controle.
2. Banco de dados
Abra o phpMyAdmin e importe o [script de criação do banco](backend/database/Rendfy.sql). Se o script exigir um banco já existente, crie e selecione um banco vazio antes da importação. Confira os dados de conexão na [pasta de banco de dados](backend/database/).
3. Aplicação
Abra o Rendfy no navegador, crie uma conta de teste e cadastre ativos fictícios. Para visualizar a distribuição por categoria, inclua pelo menos uma ação e um fundo imobiliário.
Estrutura
- [Dashboard](Dashboard.php) — visão geral, gestão de ativos e acompanhamento da meta.
- [Detalhes financeiros](Detalhes_financeiros.php) — indicadores por ativo e resumo da carteira.
- [Regras financeiras](backend/domain/calculos_financeiros.php) — cálculos compartilhados pelas páginas.
- [Testes](tests/run.php) — verificações das regras financeiras e validações.
Observações
Os dados são informados manualmente. O rendimento exibido considera os proventos do mês e o custo de aquisição, sem incluir oscilações de preço. A referência de 1% serve para classificar os ativos dentro do projeto e é independente da meta em reais, que fica salva no navegador.
Autor
Felipe Stevanato Ribeiro

GitHub · LinkedIn
