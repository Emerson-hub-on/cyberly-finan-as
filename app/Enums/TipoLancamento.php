<?php

namespace App\Enums;

/** Usado tanto em lançamentos quanto em categorias. */
enum TipoLancamento: string
{
    case Entrada = 'entrada';
    case Saida = 'saida';

    public function rotulo(): string
    {
        return match ($this) {
            self::Entrada => 'Entrada',
            self::Saida => 'Saída',
        };
    }
}
