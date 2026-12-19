<?php

namespace App\Support;

class Dinheiro
{
    /** 1234.5 → "R$ 1.234,50" */
    public static function formatar(string|int|float|null $valor): string
    {
        $valor = (float) $valor;

        return ($valor < 0 ? '-' : '').'R$ '.number_format(abs($valor), 2, ',', '.');
    }

    /** 123456 → "1234.56" */
    public static function deCentavos(int $centavos): string
    {
        return sprintf('%s%d.%02d', $centavos < 0 ? '-' : '', intdiv(abs($centavos), 100), abs($centavos) % 100);
    }

    /** "1234.56" → 123456. Espera sempre duas casas decimais. */
    public static function paraCentavos(string $valor): int
    {
        return (int) str_replace('.', '', $valor);
    }

    /** Valor inicial de um campo com máscara; texto inválido volta como foi digitado. */
    public static function paraCampo(mixed $valor): mixed
    {
        return is_numeric($valor) ? number_format((float) $valor, 2, ',', '.') : $valor;
    }

    /** "R$ 1.234,56" → "1234.56". Sem vírgula, devolve como veio para a validação decidir. */
    public static function normalizar(mixed $valor): mixed
    {
        if (! is_string($valor)) {
            return $valor;
        }

        $valor = preg_replace('/[R$\s\x{00A0}]/u', '', $valor);

        return str_contains($valor, ',') ? str_replace(['.', ','], ['', '.'], $valor) : $valor;
    }
}
