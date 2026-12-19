<?php

namespace App\Services;

use App\Enums\TipoLancamento;
use App\Models\Categoria;
use App\Models\User;
use App\Support\Dinheiro;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/** Compara meses com os lançamentos atuais. Contas em centavos; transferências ficam de fora. */
class ComparativoService
{
    private const ULTIMOS_MESES = 6;

    /**
     * Dois meses lado a lado: totais e categorias (subcategorias somam na principal).
     *
     * @return array{totais: array<string, array>, categorias: array<string, array>}
     */
    public function comparar(User $titular, string $mes, string $base): array
    {
        $somas = $titular->lancamentos()
            ->semTransferencias()
            ->where(function (Builder $q) use ($mes, $base) {
                foreach (array_unique([$mes, $base]) as $periodo) {
                    $q->orWhereBetween('lancamentos.data', $this->periodo($periodo));
                }
            })
            ->leftJoin('categorias', 'categorias.id', '=', 'lancamentos.categoria_id')
            ->toBase()
            ->selectRaw("
                lancamentos.tipo AS tipo,
                COALESCE(categorias.parent_id, categorias.id, 0) AS categoria,
                DATE_FORMAT(lancamentos.data, '%Y-%m') AS mes,
                CAST(SUM(lancamentos.valor) * 100 AS SIGNED) AS total
            ")
            ->groupBy('tipo', 'categoria', 'mes')
            ->get();

        $soma = fn (string $tipo, string $periodo): int => (int) $somas->where('tipo', $tipo)->where('mes', $periodo)->sum('total');
        [$entrada, $saida] = [TipoLancamento::Entrada->value, TipoLancamento::Saida->value];
        $cadastro = $titular->categorias()->get()->keyBy('id');

        return [
            'totais' => [
                'entradas' => $this->linha($soma($entrada, $mes), $soma($entrada, $base)),
                'saidas' => $this->linha($soma($saida, $mes), $soma($saida, $base)),
                'saldo' => $this->linha($soma($entrada, $mes) - $soma($saida, $mes), $soma($entrada, $base) - $soma($saida, $base)),
            ],
            'categorias' => collect([$saida, $entrada])->mapWithKeys(fn (string $tipo) => [
                $tipo => $somas->where('tipo', $tipo)->groupBy('categoria')
                    ->map(function ($meses, int $id) use ($cadastro, $mes, $base) {
                        /** @var ?Categoria $categoria */
                        $categoria = $cadastro[$id] ?? null;
                        $totais = $meses->pluck('total', 'mes');

                        return [
                            'nome' => $categoria?->nome ?? 'Sem categoria',
                            'cor' => $categoria?->cor ?? 'slate',
                            'icone' => $categoria?->icone ?? 'tag',
                            ...$this->linha((int) ($totais[$mes] ?? 0), (int) ($totais[$base] ?? 0)),
                        ];
                    })
                    ->sortBy([
                        fn ($a, $b) => Dinheiro::paraCentavos($b['atual']) <=> Dinheiro::paraCentavos($a['atual']),
                        fn ($a, $b) => Dinheiro::paraCentavos($b['base']) <=> Dinheiro::paraCentavos($a['base']),
                        fn ($a, $b) => $a['nome'] <=> $b['nome'],
                    ])
                    ->values()
                    ->all(),
            ])->all(),
        ];
    }

    /** Totais de cada um dos últimos meses até $mes, do mais novo para o mais antigo. */
    public function ultimosMeses(User $titular, string $mes): array
    {
        $fim = Carbon::createFromFormat('!Y-m', $mes);
        $inicio = $fim->copy()->subMonths(self::ULTIMOS_MESES - 1);

        $somas = $titular->lancamentos()
            ->semTransferencias()
            ->whereBetween('data', [$inicio->toDateString(), $fim->copy()->endOfMonth()->toDateString()])
            ->toBase()
            ->selectRaw("
                DATE_FORMAT(data, '%Y-%m') AS mes,
                CAST(SUM(CASE WHEN tipo = 'entrada' THEN valor ELSE 0 END) * 100 AS SIGNED) AS entradas,
                CAST(SUM(CASE WHEN tipo = 'saida' THEN valor ELSE 0 END) * 100 AS SIGNED) AS saidas
            ")
            ->groupBy('mes')
            ->get()
            ->keyBy('mes');

        return array_map(function (int $atras) use ($fim, $somas) {
            $mes = $fim->copy()->subMonths($atras)->format('Y-m');
            [$entradas, $saidas] = [(int) $somas->get($mes)?->entradas, (int) $somas->get($mes)?->saidas];

            return [
                'mes' => $mes,
                'entradas' => Dinheiro::deCentavos($entradas),
                'saidas' => Dinheiro::deCentavos($saidas),
                'saldo' => Dinheiro::deCentavos($entradas - $saidas),
            ];
        }, range(0, self::ULTIMOS_MESES - 1));
    }

    /** Sem percentual quando a base é zero ou negativa: a conta não teria sentido. */
    private function linha(int $atual, int $base): array
    {
        return [
            'atual' => Dinheiro::deCentavos($atual),
            'base' => Dinheiro::deCentavos($base),
            'diferenca' => Dinheiro::deCentavos($atual - $base),
            'percentual' => $base > 0 ? round(($atual - $base) / $base * 100, 1) : null,
        ];
    }

    /** @return array{string, string} */
    private function periodo(string $mes): array
    {
        $inicio = Carbon::createFromFormat('!Y-m', $mes);

        return [$inicio->toDateString(), $inicio->copy()->endOfMonth()->toDateString()];
    }
}
