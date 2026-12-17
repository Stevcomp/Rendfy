<?php

/**
 * Calcula os indicadores financeiros de um ativo cadastrado.
 *
 * vPago representa o total investido no ativo e vRecebido o rendimento por cota
 * no período informado.
 */
function calcularIndicadoresAtivo(array $ativo): array
{
    $totalInvestido = (float) ($ativo['vPago'] ?? 0);
    $quantidade = (float) ($ativo['quantidade'] ?? 0);
    $rendimentoPorCota = (float) ($ativo['vRecebido'] ?? 0);
    $rendimentoTotal = $quantidade * $rendimentoPorCota;

    return [
        'totalInvestido' => $totalInvestido,
        'rendimentoPorCota' => $rendimentoPorCota,
        'rendimentoTotal' => $rendimentoTotal,
        'rendimentoPercentual' => $totalInvestido > 0
            ? ($rendimentoTotal / $totalInvestido) * 100
            : 0.0,
    ];
}

function retornoEhNegativo(float $rendimentoPercentual): bool
{
    return $rendimentoPercentual <= 0;
}

