<?php

namespace App\Enums;

enum FormaPagamento: string
{
    case Dinheiro = 'dinheiro';
    case Pix = 'pix';
    case Debito = 'debito';
    case Credito = 'credito';

    public function rotulo(): string
    {
        return match ($this) {
            self::Dinheiro => 'Dinheiro',
            self::Pix => 'Pix',
            self::Debito => 'Débito',
            self::Credito => 'Cartão de crédito',
        };
    }
}
