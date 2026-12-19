<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Retrato do mês no momento do fechamento. */
class RelatorioMensal extends Model
{
    protected $table = 'relatorios_mensais';

    protected $fillable = [
        'mes_referencia',
        'total_entradas',
        'total_saidas',
        'saldo',
        'resumo_json',
        'sugestoes_texto',
        'gerado_em',
    ];

    protected function casts(): array
    {
        return [
            'total_entradas' => 'decimal:2',
            'total_saidas' => 'decimal:2',
            'saldo' => 'decimal:2',
            'resumo_json' => 'array',
            'gerado_em' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
