<?php

namespace App\Models;

use App\Enums\FormaPagamento;
use App\Enums\OrigemLancamento;
use App\Enums\TipoLancamento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lancamento extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'lancamentos';

    protected $attributes = [
        'origem' => 'manual',
    ];

    protected $fillable = [
        'conta_id',
        'categoria_id',
        'transferencia_id',
        'tipo',
        'forma_pagamento',
        'valor',
        'data',
        'descricao',
        'observacao',
        'recorrencia_id',
        'parcela_atual',
        'total_parcelas',
        'origem',
        'id_externo',
    ];

    protected function casts(): array
    {
        return [
            'tipo' => TipoLancamento::class,
            'forma_pagamento' => FormaPagamento::class,
            'origem' => OrigemLancamento::class,
            'valor' => 'decimal:2',
            'data' => 'date:Y-m-d',
            'parcela_atual' => 'integer',
            'total_parcelas' => 'integer',
        ];
    }

    /** Transferência entre contas próprias não é ganho nem gasto. */
    public function scopeSemTransferencias(Builder $query): void
    {
        $query->whereNull('transferencia_id');
    }

    public function ehTransferencia(): bool
    {
        return $this->transferencia_id !== null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function conta(): BelongsTo
    {
        return $this->belongsTo(Conta::class);
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    /** Produtos da nota fiscal, quando o lançamento veio de uma. */
    public function itens(): HasMany
    {
        return $this->hasMany(LancamentoItem::class);
    }

    public function comprovantes(): HasMany
    {
        return $this->hasMany(Comprovante::class);
    }
}
