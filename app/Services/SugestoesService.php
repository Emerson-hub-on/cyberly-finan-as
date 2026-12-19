<?php

namespace App\Services;

use App\Enums\RegraSugestao;
use App\Support\Dinheiro;
use Illuminate\Support\Collection;

/** Regras fixas aplicadas sobre o resumo do RelatorioMensalService. */
class SugestoesService
{
    /** Gasto de até este valor (em reais) conta como pequeno. */
    public const VALOR_PEQUENO = 30;

    /** A partir de quantos gastos pequenos no mês vale avisar. */
    private const QUANTIDADE_FREQUENTE = 8;

    private const ALTA_SOBRE_A_MEDIA = 20;

    private const LIMITE_SOBRE_ENTRADAS = 30;

    /** @return array<int, array{nivel: 'atencao'|'alerta'|'dica', titulo: string, texto: string}> */
    public function gerar(array $resumo): array
    {
        $categorias = collect($resumo['categorias']);

        return collect([
            $this->saldoNegativo($resumo, $categorias),
            $this->dividas($resumo, $categorias),
            $this->superfluos($resumo, $categorias),
            ...$this->altas($resumo, $categorias),
            $this->gastosPequenos($resumo),
        ])->filter()->values()->all();
    }

    private function saldoNegativo(array $resumo, Collection $categorias): ?array
    {
        $falta = -Dinheiro::paraCentavos($resumo['saldo']);

        if ($falta <= 0) {
            return null;
        }

        $cresceram = $categorias
            ->map(fn ($c) => [...$c, 'aumento' => Dinheiro::paraCentavos($c['valor']) - Dinheiro::paraCentavos($c['mes_anterior'])])
            ->filter(fn ($c) => $c['aumento'] > 0)
            ->sortByDesc('aumento')
            ->take(3)
            ->map(fn ($c) => "{$c['nome']} (+{$this->reais($c['aumento'])})");

        return $this->sugestao('atencao', 'Saldo negativo', "Você gastou {$this->reais($falta)} a mais do que ganhou."
            .($cresceram->isNotEmpty() ? " O que mais cresceu em relação ao mês anterior: {$cresceram->join(', ', ' e ')}." : ''));
    }

    private function dividas(array $resumo, Collection $categorias): ?array
    {
        $total = $this->somar($categorias, [RegraSugestao::Dividas]);
        $parte = $this->acimaDoLimite($total, $resumo);

        return $parte === null ? null : $this->sugestao('atencao', 'Dívidas pesando no orçamento',
            "Empréstimos e dívidas levaram {$this->porcento($parte)} das entradas ({$this->reais($total)}). Priorize a quitação, começando pela dívida de juros mais altos, e evite assumir novas parcelas.");
    }

    private function superfluos(array $resumo, Collection $categorias): ?array
    {
        $total = $this->somar($categorias, [RegraSugestao::Lazer, RegraSugestao::Assinaturas]);
        $parte = $this->acimaDoLimite($total, $resumo);

        if ($parte === null) {
            return null;
        }

        $teto = intdiv(Dinheiro::paraCentavos($resumo['total_entradas']) * self::LIMITE_SOBRE_ENTRADAS, 100);

        return $this->sugestao('alerta', 'Lazer e assinaturas altos',
            "Juntos, somaram {$this->porcento($parte)} das entradas ({$this->reais($total)}). Para o próximo mês, tente um teto de {$this->reais($teto)}.");
    }

    private function altas(array $resumo, Collection $categorias): array
    {
        $base = $resumo['meses_na_media'] === 1 ? 'o mês anterior' : "a média dos últimos {$resumo['meses_na_media']} meses";

        // Compara os valores, e não a variação já arredondada.
        return $categorias
            ->filter(fn ($c) => Dinheiro::paraCentavos($c['media']) > 0
                && Dinheiro::paraCentavos($c['valor']) * 100 > Dinheiro::paraCentavos($c['media']) * (100 + self::ALTA_SOBRE_A_MEDIA))
            ->map(fn ($c) => $this->sugestao('alerta', "{$c['nome']} subiu {$this->porcento($c['variacao_media'])}",
                'Foram '.Dinheiro::formatar($c['valor'])." neste mês, contra {$base} de ".Dinheiro::formatar($c['media']).'.'))
            ->values()
            ->all();
    }

    private function gastosPequenos(array $resumo): ?array
    {
        ['quantidade' => $quantidade, 'total' => $total] = $resumo['gastos_pequenos'];

        if ($quantidade < self::QUANTIDADE_FREQUENTE) {
            return null;
        }

        return $this->sugestao('dica', 'Gastos pequenos que somam',
            "Foram {$quantidade} gastos de até {$this->reais(self::VALOR_PEQUENO * 100)}, num total de ".Dinheiro::formatar($total)
            .'. Se todo mês for assim, dá '.$this->reais(Dinheiro::paraCentavos($total) * 12).' por ano.');
    }

    /** @param array<int, RegraSugestao> $regras */
    private function somar(Collection $categorias, array $regras): int
    {
        return $categorias
            ->filter(fn ($c) => $c['regra'] !== null && in_array(RegraSugestao::from($c['regra']), $regras, true))
            ->sum(fn ($c) => Dinheiro::paraCentavos($c['valor']));
    }

    /** Percentual das entradas, ou nulo se não passou do limite. Sem entradas não há proporção a calcular. */
    private function acimaDoLimite(int $total, array $resumo): ?float
    {
        $entradas = Dinheiro::paraCentavos($resumo['total_entradas']);

        return $entradas > 0 && $total * 100 > $entradas * self::LIMITE_SOBRE_ENTRADAS
            ? $total / $entradas * 100
            : null;
    }

    private function sugestao(string $nivel, string $titulo, string $texto): array
    {
        return compact('nivel', 'titulo', 'texto');
    }

    private function reais(int $centavos): string
    {
        return Dinheiro::formatar(Dinheiro::deCentavos($centavos));
    }

    private function porcento(float $valor): string
    {
        return number_format($valor, 0, ',', '.').'%';
    }
}
