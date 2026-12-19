<?php

namespace App\Services;

use App\Enums\TipoLancamento;
use App\Models\Lancamento;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransferenciaService
{
    private const DESCRICAO_PADRAO = 'Transferência entre contas';

    public function criar(User $titular, array $dados): string
    {
        $id = (string) Str::uuid();

        DB::transaction(function () use ($titular, $dados, $id) {
            foreach ($this->lados($dados) as $lado) {
                $titular->lancamentos()->create([...$lado, 'transferencia_id' => $id]);
            }
        });

        return $id;
    }

    public function atualizar(User $titular, string $id, array $dados): void
    {
        $transferencia = $this->buscar($titular, $id);

        DB::transaction(function () use ($transferencia, $dados) {
            foreach ($this->lados($dados) as $tipo => $lado) {
                $transferencia[$tipo]->update($lado);
            }
        });
    }

    /** @return array{saida: Lancamento, entrada: Lancamento} */
    public function buscar(User $titular, string $id): array
    {
        $lados = $titular->lancamentos()->where('transferencia_id', $id)->get()
            ->keyBy(fn (Lancamento $lancamento) => $lancamento->tipo->value);

        if ($lados->count() !== 2) {
            throw (new ModelNotFoundException)->setModel(Lancamento::class, [$id]);
        }

        return ['saida' => $lados['saida'], 'entrada' => $lados['entrada']];
    }

    /** @return array<string, array<string, mixed>> */
    private function lados(array $dados): array
    {
        $comum = [
            'categoria_id' => null,
            'valor' => $dados['valor'],
            'data' => $dados['data'],
            'descricao' => $dados['descricao'] ?? self::DESCRICAO_PADRAO,
            'observacao' => $dados['observacao'] ?? null,
        ];

        return [
            'saida' => [...$comum, 'tipo' => TipoLancamento::Saida, 'conta_id' => $dados['conta_origem_id']],
            'entrada' => [...$comum, 'tipo' => TipoLancamento::Entrada, 'conta_id' => $dados['conta_destino_id']],
        ];
    }
}
