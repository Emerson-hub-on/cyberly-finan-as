<?php

namespace App\Enums;

enum TipoConta: string
{
    case Carteira = 'carteira';
    case Corrente = 'corrente';
    case Cartao = 'cartao';

    public function rotulo(): string
    {
        return match ($this) {
            self::Carteira => 'Carteira',
            self::Corrente => 'Conta corrente',
            self::Cartao => 'Cartão de crédito',
        };
    }
}
