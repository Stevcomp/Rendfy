<?php
require_once __DIR__ . '/security/sessao.php';
iniciarSessao();

if (!isset($_SESSION['logado']) || $_SESSION['logado'] !== true) {
    header('Location: ../Index.php');
    exit;
}

require_once __DIR__ . '/database/crud.php';
require_once __DIR__ . '/domain/calculos_financeiros.php';

$usuarioId = (int) $_SESSION['usuario_id'];
$ativos = readAll($pdo, 'ativos', 'usuario_id = ? ORDER BY id ASC', [$usuarioId]);
$nomeArquivo = 'Rendfy_Carteira_' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $nomeArquivo . '"');
header('X-Content-Type-Options: nosniff');

$saida = fopen('php://output', 'w');
fwrite($saida, "\xEF\xBB\xBF");
fputcsv($saida, ['Ativo', 'Categoria', 'Tipo', 'Quantidade', 'Total investido', 'Dividendo por unidade', 'Rendimento mensal', 'Dividend Yield mensal'], ';', '"', '');

foreach ($ativos as $ativo) {
    $nome = (string) $ativo['nome'];
    // Protege o Excel contra texto interpretado como fórmula.
    if (preg_match('/^[\s]*[=+\-@\t\r]/u', $nome)) {
        $nome = "'" . $nome;
    }
    $indicadores = calcularIndicadoresAtivo($ativo);
    fputcsv($saida, [
        $nome,
        $ativo['categoria'] === 'fiis' ? 'FII' : 'Ação',
        (string) ($ativo['tipo_fundo'] ?? 'Outro'),
        (int) $ativo['quantidade'],
        number_format($indicadores['totalInvestido'], 4, ',', ''),
        number_format($indicadores['rendimentoPorCota'], 4, ',', ''),
        number_format($indicadores['rendimentoTotal'], 4, ',', ''),
        number_format($indicadores['rendimentoPercentual'], 4, ',', ''),
    ], ';', '"', '');
}

fclose($saida);
