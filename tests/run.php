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
verificar(retornoInadequado(1.0), 'DY igual a 1% recebe status inadequado');
verificar(!retornoInadequado(1.01), 'DY acima de 1% recebe status adequado');
verificar(retornoInadequado(-0.01), 'DY negativo recebe status inadequado');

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
