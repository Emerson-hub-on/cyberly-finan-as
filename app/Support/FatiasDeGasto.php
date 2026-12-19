<?php

namespace App\Support;

use Illuminate\Support\Collection;

/** Fatias da rosca: as 5 maiores categorias e o restante somado em "Demais". */
class FatiasDeGasto
{
    /**
     * A cor segue a posição no ranking (do maior para o menor), não a categoria.
     * Classes por extenso para o Tailwind encontrá-las (ver content em tailwind.config.js).
     */
    private const ESCALA = [
        ['hex' => '#10284a', 'classe' => 'bg-[#10284a]'],
        ['hex' => '#1757ac', 'classe' => 'bg-[#1757ac]'],
        ['hex' => '#257de0', 'classe' => 'bg-[#257de0]'],
        ['hex' => '#519ced', 'classe' => 'bg-[#519ced]'],
        ['hex' => '#84b9f3', 'classe' => 'bg-[#84b9f3]'],
    ];

    private const DEMAIS = ['hex' => '#cbd5e1', 'classe' => 'bg-slate-300'];

    /**
     * @param  array<int, array<string, mixed>>  $categorias  do resumo do relatório, já em ordem decrescente
     * @return Collection<int, array{nome: string, valor: string, percentual: float, hex: string, classe: string}>
     */
    public static function calcular(array $categorias): Collection
    {
        $comGasto = collect($categorias)->filter(fn ($c) => Dinheiro::paraCentavos($c['valor']) > 0)->values();

        $fatias = $comGasto->take(count(self::ESCALA))->map(fn ($c, $i) => [
            'nome' => $c['nome'], 'valor' => $c['valor'], 'percentual' => $c['percentual'], ...self::ESCALA[$i],
        ]);

        $demais = $comGasto->slice(count(self::ESCALA));

        return $demais->isEmpty() ? $fatias : $fatias->push([
            'nome' => $demais->count() === 1 ? $demais->first()['nome'] : "Demais ({$demais->count()})",
            'valor' => Dinheiro::deCentavos($demais->sum(fn ($c) => Dinheiro::paraCentavos($c['valor']))),
            'percentual' => round($demais->sum('percentual'), 1),
            ...self::DEMAIS,
        ]);
    }
}
