<?php

namespace App\Enums;

/** Papel da categoria nas sugestões do relatório mensal. */
enum RegraSugestao: string
{
    case Lazer = 'lazer';
    case Assinaturas = 'assinaturas';
    case Dividas = 'dividas';

    public function rotulo(): string
    {
        return match ($this) {
            self::Lazer => 'Lazer',
            self::Assinaturas => 'Assinaturas',
            self::Dividas => 'Empréstimos e dívidas',
        };
    }
}
