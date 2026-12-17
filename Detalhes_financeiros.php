<?php
// Inicia ou retoma a sessão ativa do usuário no servidor
require_once __DIR__ . '/backend/security/sessao.php';
iniciarSessao();

// Bloqueia o acesso se o usuário não estiver autenticado e redireciona para o login
if (!isset($_SESSION['logado']) || $_SESSION['logado'] !== true) {
    header("Location: Index.php");
    exit;
}

// Importa as operações do banco de dados
require_once __DIR__ . '/backend/database/crud.php';
require_once __DIR__ . '/backend/domain/calculos_financeiros.php';

// Captura e forma o ID do usuário conectado com segurança
$usuario_id = intval($_SESSION['usuario_id']);

// Busca os ativos ordenados por ID
$ativos = readAll($pdo, 'ativos', "usuario_id = ? ORDER BY id ASC", [$usuario_id]);

// Inicializa variáveis acumuladoras para o balanço financeiro geral
$totalInvestido = 0;
$totalRendimento = 0;

// Percorre a lista de ativos para calcular o montante investido total e o rendimento bruto do mês
foreach ($ativos as $ativo) {
    $indicadores = calcularIndicadoresAtivo($ativo);
    $totalInvestido += $indicadores['totalInvestido'];
    $totalRendimento += $indicadores['rendimentoTotal'];
}

// Calcula a porcentagem geral de rentabilidade da carteira inteira
$rentabilidadeMensal = ($totalInvestido > 0)
    ? ($totalRendimento / $totalInvestido) * 100
    : 0;
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rendfy | Detalhes financeiros</title>
    <link rel="stylesheet" href="frontend/css/app.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body class="page-style7">

    <header class="main-header">
        <div class="header-container">
            <div class="logo-area">
                <h1><span class="logo-mark" aria-hidden="true">R</span><span class="logo-name">Rendfy</span></h1>
                <h2>Detalhes Financeiros</h2>
            </div>
            <a href="Dashboard.php" class="btn-voltar">
                <i class="fas fa-arrow-left"></i> Voltar ao Painel
            </a>
        </div>
    </header>

    <main class="content-wrapper">

        <div class="card-rentabilidade">
            <p class="rentabilidade-label">Dividend Yield mensal</p>
            <p class="rentabilidade-valor <?php echo retornoInadequado($rentabilidadeMensal) ? 'negativo' : 'positivo'; ?>">
                <?php echo number_format($rentabilidadeMensal, 2, ',', '.'); ?>%
            </p>
            <p class="rentabilidade-frase">
                <?php if (empty($ativos)): ?>
                    Nenhum ativo cadastrado ainda.
                <?php elseif (!retornoInadequado($rentabilidadeMensal)): ?>
                    <i class="fas fa-check-circle" aria-hidden="true"></i> Neste mês, seus ativos renderam
                    <strong><?php echo number_format($rentabilidadeMensal, 2, ',', '.'); ?>%.</strong>
                <?php else: ?>
                    <i class="fas fa-exclamation-triangle" aria-hidden="true"></i> Rendimento da carteira: <?php echo number_format($rentabilidadeMensal, 2, ',', '.'); ?>% neste mês.
                <?php endif; ?>
            </p>
        </div>

        <div class="blocos-resumo">

            <div class="bloco-card">
                <div class="bloco-icone icone-azul">
                    <i class="fas fa-wallet"></i>
                </div>
                <div class="bloco-info">
                    <span class="bloco-label">Total Investido Acumulado</span>
                    <span class="bloco-valor">R$ <?php echo number_format($totalInvestido, 2, ',', '.'); ?></span>
                    <span class="bloco-sub">Soma de todos os valores pagos</span>
                </div>
            </div>

            <div class="bloco-card">
                <div class="bloco-icone icone-verde">
                    <i class="fas fa-coins"></i>
                </div>
                <div class="bloco-info">
                    <span class="bloco-label">Rendimento Total do Mês</span>
                    <span class="bloco-valor valor-verde">R$
                        <?php echo number_format($totalRendimento, 2, ',', '.'); ?></span>
                    <span class="bloco-sub">Soma de (Qtd × R/C) de todos os ativos</span>
                </div>
            </div>

            <div class="bloco-card">
                <div class="bloco-icone icone-roxo">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div class="bloco-info">
                    <span class="bloco-label">Total de Ativos</span>
                    <span class="bloco-valor"><?php echo count($ativos); ?></span>
                    <span class="bloco-sub">Ativos cadastrados na carteira</span>
                </div>
            </div>

        </div>

        <?php if (!empty($ativos)): ?>
            <section class="tabela-container">
                <div class="tabela-cabecalho">
                    <h3 class="tabela-titulo"><i class="fas fa-table"></i> Composição da carteira</h3>
                    <a class="btn-exportar" href="backend/Exportar_csv.php"><i class="fas fa-file-csv" aria-hidden="true"></i> Exportar CSV</a>
                </div>
                <div class="tabela-wrapper">
                    <table class="tabela-ativos">
                        <thead>
                            <tr>
                                <th>Ativo</th>
                                <th>Categoria</th>
                                <th>Tipo</th>
                                <th>Cotas</th>
                                <th>Total Investido</th>
                                <th>Participação</th>
                                <th>Rendimento do mês</th>
                                <th>DY</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ativos as $ativo):
                                // USA O MESMO ARQUIVO DE CÁLCULO DO DASHBOARD
                                $indicadores = calcularIndicadoresAtivo($ativo);
                                ?>
                                <tr>
                                    <td class="td-nome"><?php echo htmlspecialchars(strtoupper($ativo['nome'])); ?></td>
                                    <td><span
                                            class="badge-categoria"><?php echo strtoupper(htmlspecialchars($ativo['categoria'])); ?></span>
                                    </td>
                                    <td><span
                                            class="badge-tipo"><?php echo htmlspecialchars($ativo['tipo_fundo'] ?? '—'); ?></span>
                                    </td>
                                    <td><?php echo $ativo['quantidade']; ?></td>
                                    <td>R$ <?php echo number_format($indicadores['totalInvestido'], 2, ',', '.'); ?></td>
                                    <?php $participacao = $totalInvestido > 0 ? ($indicadores['totalInvestido'] / $totalInvestido) * 100 : 0; ?>
                                    <td>
                                        <div class="participacao-ativo" aria-label="<?php echo number_format($participacao, 2, ',', '.'); ?> por cento da carteira">
                                            <span><?php echo number_format($participacao, 2, ',', '.'); ?>%</span>
                                            <span class="participacao-barra" aria-hidden="true"><span style="width: <?php echo min(100, max(0, $participacao)); ?>%"></span></span>
                                        </div>
                                    </td>
                                    <td class="<?php echo retornoInadequado($indicadores['rendimentoTotal']) ? 'valor-vermelho' : 'valor-verde'; ?>">R$ <?php echo number_format($indicadores['rendimentoTotal'], 2, ',', '.'); ?></td>
                                    <td class="<?php echo retornoInadequado($indicadores['rendimentoPercentual']) ? 'valor-vermelho' : 'valor-verde'; ?>">
                                        <?php echo number_format($indicadores['rendimentoPercentual'], 2, ',', '.'); ?>%
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="tr-total">
                                <td colspan="4">TOTAL</td>
                                <td>R$ <?php echo number_format($totalInvestido, 2, ',', '.'); ?></td>
                                <td>100,00%</td>
                                <td class="<?php echo retornoInadequado($totalRendimento) ? 'valor-vermelho' : 'valor-verde'; ?>">R$ <?php echo number_format($totalRendimento, 2, ',', '.'); ?></td>
                                <td class="<?php echo retornoInadequado($rentabilidadeMensal) ? 'valor-vermelho' : 'valor-verde'; ?>">
                                    <?php echo number_format($rentabilidadeMensal, 2, ',', '.'); ?>%
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        <?php endif; ?>

    </main>

</body>

</html>
