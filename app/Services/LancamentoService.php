<?php

namespace App\Services;

use App\Enums\OrigemLancamento;
use App\Enums\TipoLancamento;
use App\Models\Lancamento;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LancamentoService
{
    public function __construct(private ComprovanteService $comprovantes) {}

    /** @param array{mes: string, categoria_id?: ?int, conta_id?: ?int, tipo?: ?string} $filtros */
    public function filtrar(User $titular, array $filtros): HasMany
    {
        $mes = Carbon::createFromFormat('!Y-m', $filtros['mes']);

        return $titular->lancamentos()
            ->whereBetween('data', [$mes->toDateString(), $mes->copy()->endOfMonth()->toDateString()])
            ->when($filtros['categoria_id'] ?? null, fn (Builder $q, $id) => $q->whereHas(
                'categoria',
                fn (Builder $q) => $q->where('id', $id)->orWhere('parent_id', $id), // a principal inclui as subcategorias
            ))
            ->when($filtros['conta_id'] ?? null, fn (Builder $q, $id) => $q->where('conta_id', $id))
            ->when($filtros['tipo'] ?? null, fn (Builder $q, $tipo) => $q->where('tipo', $tipo));
    }

    /**
     * Soma em SQL, com a precisão do DECIMAL. Transferências ficam de fora.
     *
     * @return array{entradas: string, saidas: string, saldo: string}
     */
    public function totais(HasMany $consulta): array
    {
        $totais = (clone $consulta)
            ->semTransferencias()
            ->toBase()
            ->selectRaw("
                COALESCE(SUM(CASE WHEN tipo = 'entrada' THEN valor END), 0) AS entradas,
                COALESCE(SUM(CASE WHEN tipo = 'saida' THEN valor END), 0) AS saidas,
                COALESCE(SUM(CASE WHEN tipo = 'entrada' THEN valor ELSE -valor END), 0) AS saldo
            ")
            ->first();

        return (array) $totais;
    }

    /** @param array<int, UploadedFile> $arquivos */
    public function criar(User $titular, array $dados, array $arquivos = []): Lancamento
    {
        return DB::transaction(function () use ($titular, $dados, $arquivos) {
            $lancamento = $titular->lancamentos()->create($this->preparar($dados));
            $this->comprovantes->anexar($lancamento, $arquivos);

            return $lancamento;
        });
    }

    /** @param array<int, UploadedFile> $arquivos */
    public function atualizar(Lancamento $lancamento, array $dados, array $arquivos = []): void
    {
        DB::transaction(function () use ($lancamento, $dados, $arquivos) {
            $lancamento->update($this->preparar($dados));
            $this->comprovantes->anexar($lancamento, $arquivos);
        });
    }

    /** Cópia com a data de hoje, sem comprovantes nem vínculo com importação. Transferência é copiada inteira. */
    public function duplicar(Lancamento $lancamento): Lancamento
    {
        return DB::transaction(function () use ($lancamento) {
            $novaTransferencia = $lancamento->ehTransferencia() ? (string) Str::uuid() : null;
            $copia = null;

            foreach ($this->comPar($lancamento) as $original) {
                $nova = $original->replicate(['recorrencia_id', 'parcela_atual', 'total_parcelas', 'id_externo']);
                $nova->fill([
                    'data' => today(),
                    'origem' => OrigemLancamento::Manual,
                    'transferencia_id' => $novaTransferencia,
                ])->save();

                if ($original->is($lancamento)) {
                    $copia = $nova;
                }
            }

            return $copia;
        });
    }

    /** Exclusão lógica; em transferência, remove os dois lados para não deixar saldo errado. */
    public function excluir(Lancamento $lancamento): void
    {
        DB::transaction(fn () => $this->comPar($lancamento)->each->delete());
    }

    private function comPar(Lancamento $lancamento)
    {
        return $lancamento->ehTransferencia()
            ? Lancamento::where('user_id', $lancamento->user_id)
                ->where('transferencia_id', $lancamento->transferencia_id)
                ->get()
            : collect([$lancamento]);
    }

    private function preparar(array $dados): array
    {
        if ($dados['tipo'] === TipoLancamento::Entrada->value) {
            $dados['forma_pagamento'] = null;
        }

        return $dados;
    }
}
