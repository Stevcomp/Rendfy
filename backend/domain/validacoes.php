<?php

function comprimentoTexto(string $texto): int
{
    return function_exists('mb_strlen') ? mb_strlen($texto, 'UTF-8') : strlen($texto);
}

function cpfValido(string $cpf): bool
{
    $cpf = preg_replace('/\D/', '', $cpf);
    if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;
    }

    for ($digito = 9; $digito <= 10; $digito++) {
        $soma = 0;
        for ($indice = 0; $indice < $digito; $indice++) {
            $soma += (int) $cpf[$indice] * (($digito + 1) - $indice);
        }
        $resultado = ($soma * 10) % 11;
        $resultado = $resultado === 10 ? 0 : $resultado;
        if ($resultado !== (int) $cpf[$digito]) {
            return false;
        }
    }

    return true;
}

function decimalFinanceiroValido($valor, bool $aceitarNegativo = false): bool
{
    if (!is_string($valor) && !is_numeric($valor)) {
        return false;
    }

    $valor = (string) $valor;
    $padrao = $aceitarNegativo
        ? '/^-?\d+(?:\.\d{1,4})?$/D'
        : '/^\d+(?:\.\d{1,4})?$/D';

    return preg_match($padrao, $valor) === 1
        && is_finite((float) $valor)
        && abs((float) $valor) <= 999999.9999;
}

function validarDadosAtivo(array $entrada): ?array
{
    foreach (['nome', 'categoria', 'tipo_fundo'] as $campo) {
        if (!isset($entrada[$campo]) || !is_string($entrada[$campo])) {
            return null;
        }
    }

    $nome = trim($entrada['nome']);
    $categoria = $entrada['categoria'];
    $tipoFundo = trim($entrada['tipo_fundo']);
    $quantidade = filter_var($entrada['quantidade'] ?? null, FILTER_VALIDATE_INT);
    $valorInvestido = $entrada['vPago'] ?? null;
    $dividendoPorUnidade = $entrada['vRecebido'] ?? null;

    $tiposFundo = ['Papel', 'Tijolo', 'FOF', 'Agro', 'Híbrido', 'Desenvolvimento', 'Ação', 'BDR', 'ETF', 'Outro'];

    if (
        $nome === '' || comprimentoTexto($nome) > 50
        || !in_array($categoria, ['fiis', 'acao'], true)
        || !in_array($tipoFundo, $tiposFundo, true)
        || $quantidade === false || $quantidade < 1
        || !decimalFinanceiroValido($valorInvestido) || (float) $valorInvestido <= 0
        || !decimalFinanceiroValido($dividendoPorUnidade, true)
    ) {
        return null;
    }

    return [
        'nome' => $nome,
        'categoria' => $categoria,
        'tipo_fundo' => $tipoFundo,
        'quantidade' => $quantidade,
        'vPago' => (float) $valorInvestido,
        'vRecebido' => (float) $dividendoPorUnidade,
    ];
}

