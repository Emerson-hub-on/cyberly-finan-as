<?php

namespace App\Services;

use App\Enums\TipoLancamento;
use App\Models\Categoria;
use App\Models\Lancamento;
use App\Models\RelatorioMensal;
use App\Models\User;
use App\Support\Dinheiro;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * As contas são feitas em centavos (inteiros) e devolvidas como decimal em texto, sem passar por float.
 * Transferências ficam de fora de tudo.
 */
class RelatorioMensalService
{
    private const MESES_DA_MEDIA = 3;

    private const MAIORES_GASTOS = 5;

    public function __construct(private SugestoesService $sugestoes) {}

    /** Calcula o relatório com os lançamentos atuais, sem gravar nada. */
    public function gerar(User $titular, string $mes): array
    {
        $inicio = Carbon::createFromFormat('!Y-m', $mes);
        $porDia = $this->totaisPorDia($titular, $inicio);
        $entradas = (int) $porDia->sum('entradas');
        $saidas = (int) $porDia->sum('saidas');
        $mesesNaMedia = $this->mesesNaMedia($titular, $inicio);

        $resumo = [
            'mes' => $mes,
            'total_entradas' => Dinheiro::deCentavos($entradas),
            'total_saidas' => Dinheiro::deCentavos($saidas),
            'saldo' => Dinheiro::deCentavos($entradas - $saidas),
            'taxa_economia' => $this->percentual($entradas - $saidas, $entradas),
            'meses_na_media' => $mesesNaMedia,
            'movimentacoes' => $this->movimentacoes($titular, $inicio),
            'categorias' => $this->categorias($titular, $inicio, $saidas, $mesesNaMedia),
            'maiores_gastos' => $this->maioresGastos($titular, $inicio),
            'evolucao' => $this->evolucao($inicio, $porDia),
            'gastos_pequenos' => $this->gastosPequenos($titular, $inicio),
        ];

        return [...$resumo, 'sugestoes' => $this->sugestoes->gerar($resumo)];
    }

    /** Grava (ou regrava) o retrato do mês. */
    public function fechar(User $titular, string $mes): RelatorioMensal
    {
        $resumo = $this->gerar($titular, $mes);

        return $titular->relatoriosMensais()->updateOrCreate(['mes_referencia' => $mes], [
            'total_entradas' => $resumo['total_entradas'],
            'total_saidas' => $resumo['total_saidas'],
            'saldo' => $resumo['saldo'],
            'resumo_json' => $resumo,
            'sugestoes_texto' => collect($resumo['sugestoes'])->map(fn ($s) => "{$s['titulo']}: {$s['texto']}")->implode("\n") ?: null,
            'gerado_em' => now(),
        ]);
    }

    /** Fecha o mês de todo titular que teve lançamentos e ainda não tem o retrato. Devolve quantos fechou. */
    public function fecharPendentes(string $mes): int
    {
        $inicio = Carbon::createFromFormat('!Y-m', $mes);

        return User::whereNull('titular_id')
            ->whereHas('lancamentos', fn ($q) => $q->whereBetween('data', $this->periodo($inicio)))
            ->whereDoesntHave('relatoriosMensais', fn ($q) => $q->where('mes_referencia', $mes))
            ->get()
            ->each(fn (User $titular) => $this->fechar($titular, $mes))
            ->count();
    }

    private function consulta(User $titular, Carbon $inicio, ?Carbon $fim = null): HasMany
    {
        return $titular->lancamentos()
            ->semTransferencias()
            ->whereBetween('lancamentos.data', $this->periodo($inicio, $fim));
    }

    private function gastos(User $titular, Carbon $inicio, ?Carbon $fim = null): HasMany
    {
        return $this->consulta($titular, $inicio, $fim)->where('lancamentos.tipo', TipoLancamento::Saida);
    }

    /** @return array{string, string} do primeiro dia de $inicio ao último dia do mês de $fim */
    private function periodo(Carbon $inicio, ?Carbon $fim = null): array
    {
        return [$inicio->toDateString(), ($fim ?? $inicio)->copy()->endOfMonth()->toDateString()];
    }

    private function totaisPorDia(User $titular, Carbon $inicio): Collection
    {
        return $this->consulta($titular, $inicio)->toBase()
            ->selectRaw("
                DATE_FORMAT(data, '%Y-%m-%d') AS dia,
                CAST(SUM(CASE WHEN tipo = 'entrada' THEN valor ELSE 0 END) * 100 AS SIGNED) AS entradas,
                CAST(SUM(CASE WHEN tipo = 'saida' THEN valor ELSE 0 END) * 100 AS SIGNED) AS saidas
            ")
            ->groupBy('dia')
            ->get()
            ->keyBy('dia');
    }

    /**
     * Quantos dos 3 meses anteriores já tinham uso do sistema. Sem isso, quem começou há um mês teria a
     * média dividida por 3 e receberia alertas falsos.
     */
    private function mesesNaMedia(User $titular, Carbon $inicio): int
    {
        $primeiro = $titular->lancamentos()->semTransferencias()->min('data');

        if ($primeiro === null) {
            return 0;
        }

        $meses = (int) Carbon::parse($primeiro)->startOfMonth()->diffInMonths($inicio);

        return max(0, min(self::MESES_DA_MEDIA, $meses));
    }

    /** Gasto de cada categoria (subcategorias somam na principal) comparado ao mês anterior e à média. */
    private function categorias(User $titular, Carbon $inicio, int $totalSaidas, int $mesesNaMedia): array
    {
        $somas = $this->gastos($titular, $inicio->copy()->subMonths(self::MESES_DA_MEDIA), $inicio)
            ->leftJoin('categorias', 'categorias.id', '=', 'lancamentos.categoria_id')
            ->toBase()
            ->selectRaw("
                COALESCE(categorias.parent_id, categorias.id, 0) AS categoria,
                DATE_FORMAT(lancamentos.data, '%Y-%m') AS mes,
                CAST(SUM(lancamentos.valor) * 100 AS SIGNED) AS total
            ")
            ->groupBy('categoria', 'mes')
            ->get()
            ->groupBy('categoria');

        $cadastro = $titular->categorias()->get()->keyBy('id');
        $mesAtual = $inicio->format('Y-m');
        $mesAnterior = $inicio->copy()->subMonth()->format('Y-m');

        return $somas
            ->map(function (Collection $meses, int $id) use ($cadastro, $mesAtual, $mesAnterior, $totalSaidas, $mesesNaMedia) {
                $totais = $meses->pluck('total', 'mes');
                $valor = (int) ($totais[$mesAtual] ?? 0);
                $anterior = (int) ($totais[$mesAnterior] ?? 0);
                $media = $mesesNaMedia > 0 ? (int) round($totais->except($mesAtual)->sum() / $mesesNaMedia) : 0;
                /** @var ?Categoria $categoria */
                $categoria = $cadastro[$id] ?? null;

                return [
                    'id' => $id,
                    'nome' => $categoria?->nome ?? 'Sem categoria',
                    'cor' => $categoria?->cor ?? 'slate',
                    'icone' => $categoria?->icone ?? 'tag',
                    'regra' => $categoria?->regra?->value,
                    'valor' => Dinheiro::deCentavos($valor),
                    'percentual' => $this->percentual($valor, $totalSaidas),
                    'mes_anterior' => Dinheiro::deCentavos($anterior),
                    'variacao_anterior' => $this->percentual($valor - $anterior, $anterior),
                    'media' => Dinheiro::deCentavos($media),
                    'variacao_media' => $this->percentual($valor - $media, $media),
                ];
            })
            ->sortBy([
                fn ($a, $b) => Dinheiro::paraCentavos($b['valor']) <=> Dinheiro::paraCentavos($a['valor']),
                fn ($a, $b) => $a['nome'] <=> $b['nome'],
            ])
            ->values()
            ->all();
    }

    /** Cada ganho e gasto do mês, na ordem em que aconteceu. */
    private function movimentacoes(User $titular, Carbon $inicio): array
    {
        return $this->consulta($titular, $inicio)
            ->with('categoria')
            ->orderBy('data')->orderBy('id')
            ->get()
            ->map(fn (Lancamento $lancamento) => [
                'data' => $lancamento->data->toDateString(),
                'categoria' => $lancamento->categoria?->nome ?? 'Sem categoria',
                'descricao' => $lancamento->descricao,
                'valor' => $lancamento->valor,
                'tipo' => $lancamento->tipo->value,
            ])
            ->all();
    }

    private function maioresGastos(User $titular, Carbon $inicio): array
    {
        return $this->gastos($titular, $inicio)
            ->with('categoria')
            ->orderByDesc('valor')->orderBy('data')->orderBy('id')
            ->limit(self::MAIORES_GASTOS)
            ->get()
            ->map(fn (Lancamento $lancamento) => [
                'descricao' => $lancamento->descricao,
                'data' => $lancamento->data->toDateString(),
                'categoria' => $lancamento->categoria?->nome ?? 'Sem categoria',
                'valor' => $lancamento->valor,
            ])
            ->all();
    }

    /** Saldo acumulado dia a dia. No mês em andamento, vai até hoje ou até o último lançamento. */
    private function evolucao(Carbon $inicio, Collection $porDia): array
    {
        if ($porDia->isEmpty()) {
            return [];
        }

        $fim = $inicio->copy()->endOfMonth()->toDateString();

        if ($fim > today()->toDateString()) {
            $fim = max(min(today()->toDateString(), $fim), $porDia->keys()->max());
        }

        $acumulado = 0;
        $evolucao = [];

        for ($dia = $inicio->copy(); $dia->toDateString() <= $fim; $dia->addDay()) {
            $doDia = $porDia[$dia->toDateString()] ?? null;
            $acumulado += (int) $doDia?->entradas - (int) $doDia?->saidas;
            $evolucao[] = ['dia' => $dia->toDateString(), 'saldo' => Dinheiro::deCentavos($acumulado)];
        }

        return $evolucao;
    }

    private function gastosPequenos(User $titular, Carbon $inicio): array
    {
        $pequenos = $this->gastos($titular, $inicio)
            ->where('valor', '<=', SugestoesService::VALOR_PEQUENO)
            ->toBase()
            ->selectRaw('COUNT(*) AS quantidade, CAST(COALESCE(SUM(valor), 0) * 100 AS SIGNED) AS total')
            ->first();

        return ['quantidade' => (int) $pequenos->quantidade, 'total' => Dinheiro::deCentavos((int) $pequenos->total)];
    }

    private function percentual(int $parte, int $todo): ?float
    {
        return $todo > 0 ? round($parte / $todo * 100, 1) : null;
    }
}
