<?php

namespace App\Services;

use App\Models\Conta;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class ContaService
{
    /**
     * Contas com o atributo saldo_atual: saldo inicial + lançamentos até hoje.
     * Transferências entram na conta, pois movem dinheiro entre elas.
     *
     * @return Collection<int, Conta>
     */
    public function comSaldo(User $titular): Collection
    {
        return $titular->contas()
            ->select('contas.*')
            ->selectRaw(
                "contas.saldo_inicial + COALESCE((
                    SELECT SUM(CASE WHEN l.tipo = 'entrada' THEN l.valor ELSE -l.valor END)
                    FROM lancamentos l
                    WHERE l.conta_id = contas.id AND l.deleted_at IS NULL AND l.data <= ?
                ), 0) AS saldo_atual",
                [today()->toDateString()],
            )
            ->withCasts(['saldo_atual' => 'decimal:2'])
            ->orderByDesc('ativo')
            ->orderBy('nome')
            ->get();
    }

    /** Falso quando há histórico (inclusive excluído): nesse caso a conta deve ser desativada. */
    public function excluir(Conta $conta): bool
    {
        if ($conta->lancamentos()->withTrashed()->exists()) {
            return false;
        }

        return (bool) $conta->delete();
    }
}
