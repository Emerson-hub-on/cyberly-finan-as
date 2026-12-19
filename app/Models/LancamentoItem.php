<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LancamentoItem extends Model
{
    protected $table = 'lancamento_itens';

    protected $fillable = [
        'descricao',
        'quantidade',
        'unidade',
        'valor',
    ];

    protected function casts(): array
    {
        return [
            'quantidade' => 'decimal:4',
            'valor' => 'decimal:2',
        ];
    }

    public function lancamento(): BelongsTo
    {
        return $this->belongsTo(Lancamento::class);
    }
}
