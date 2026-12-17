<?php

require_once __DIR__ . '/../backend/domain/calculos_financeiros.php';
require_once __DIR__ . '/../backend/domain/validacoes.php';

function verificar(bool $condicao, string $descricao): void
{
    if (!$condicao) {
        throw new RuntimeException('Falhou: ' . $descricao);
    }
}

$indicadores = calcularIndicadoresAtivo([
    'quantidade' => 5,
    'vPago' => 1000,
    'vRecebido' => 10,
]);
verificar($indicadores['rendimentoTotal'] === 50.0, 'rendimento total multiplica quantidade por dividendo unitário');
verificar($indicadores['rendimentoPercentual'] === 5.0, 'DY mensal usa o total investido como base');

$semRendimento = calcularIndicadoresAtivo([
    'quantidade' => 5,
    'vPago' => 1000,
    'vRecebido' => 0,
]);
verificar(retornoInadequado($semRendimento['rendimentoPercentual']), 'DY igual a zero recebe status inadequado');
verificar(!retornoInadequado(1.0), 'DY igual a 1% recebe status adequado');
verificar(retornoInadequado(0.99), 'DY abaixo de 1% recebe status inadequado');
verificar(!retornoInadequado(1.01), 'DY acima de 1% recebe status adequado');
verificar(retornoInadequado(-0.01), 'DY negativo recebe status inadequado');

$ativosExemplo = [
    ['quantidade' => 100, 'vPago' => 1000, 'vRecebido' => 0.08],
    ['quantidade' => 100, 'vPago' => 1000, 'vRecebido' => 0.10],
    ['quantidade' => 100, 'vPago' => 1000, 'vRecebido' => 0.15],
];
$investidoExemplo = 0.0;
$rendimentoExemplo = 0.0;
$inadequadosExemplo = 0;
foreach ($ativosExemplo as $ativoExemplo) {
    $resultadoExemplo = calcularIndicadoresAtivo($ativoExemplo);
    $investidoExemplo += $resultadoExemplo['totalInvestido'];
    $rendimentoExemplo += $resultadoExemplo['rendimentoTotal'];
    $inadequadosExemplo += retornoInadequado($resultadoExemplo['rendimentoPercentual']) ? 1 : 0;
}
$dyExemplo = ($rendimentoExemplo / $investidoExemplo) * 100;
$participacoesExemplo = array_map(
    static fn(array $ativo) => ((float) $ativo['vPago'] / $investidoExemplo) * 100,
    $ativosExemplo
);
verificar($investidoExemplo === 3000.0, 'três ativos somam R$ 3.000 investidos');
verificar($rendimentoExemplo === 33.0, 'três ativos somam R$ 33 de rendimento mensal');
verificar(abs($dyExemplo - 1.1) < 0.00001, 'DY da carteira de exemplo é 1,10%');
verificar($inadequadosExemplo === 1, 'somente o ativo com DY abaixo de 1% é inadequado');
verificar(count(array_filter($participacoesExemplo, static fn(float $parte) => abs($parte - 33.3333333333) < 0.00001)) === 3, 'cada ativo representa um terço da carteira');

$semBase = calcularIndicadoresAtivo([
    'quantidade' => 1,
    'vPago' => 0,
    'vRecebido' => 1,
]);
verificar($semBase['rendimentoPercentual'] === 0.0, 'investimento zero não divide por zero');

verificar(cpfValido('529.982.247-25'), 'CPF válido passa na validação dos dígitos');
verificar(!cpfValido('111.111.111-11'), 'CPF com todos os dígitos iguais é rejeitado');

$ativoValido = validarDadosAtivo([
    'nome' => 'Fundo de exemplo',
    'categoria' => 'fiis',
    'tipo_fundo' => 'Outro',
    'quantidade' => '2',
    'vPago' => '250.00',
    'vRecebido' => '1.25',
]);
verificar($ativoValido !== null && $ativoValido['quantidade'] === 2, 'dados válidos de ativo são normalizados');

$ativoInvalido = validarDadosAtivo([
    'nome' => 'Fundo de exemplo',
    'categoria' => 'outra',
    'tipo_fundo' => 'Outro',
    'quantidade' => '0',
    'vPago' => '0',
    'vRecebido' => '1.23456',
]);
verificar($ativoInvalido === null, 'categoria, quantidade e casas decimais inválidas são rejeitadas');

fwrite(STDOUT, "Todos os testes passaram.\n");
