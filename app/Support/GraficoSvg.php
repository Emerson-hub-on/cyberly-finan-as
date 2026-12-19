<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Versões estáticas dos gráficos do relatório para o PDF, onde não há JavaScript. Devolvem uma URI "data:". */
class GraficoSvg
{
    private const MARINHO = '#10284a';

    /** @param Collection<int, array<string, mixed>> $fatias de FatiasDeGasto */
    public static function rosca(Collection $fatias): string
    {
        $total = $fatias->sum(fn ($f) => Dinheiro::paraCentavos($f['valor']));

        if ($fatias->count() === 1) {
            return self::uri(200, 200, '<circle cx="100" cy="100" r="76" fill="none" stroke="'.$fatias->first()['hex'].'" stroke-width="30"/>');
        }

        $inicio = -M_PI / 2;
        $partes = '';

        foreach ($fatias as $fatia) {
            $fim = $inicio + Dinheiro::paraCentavos($fatia['valor']) / $total * 2 * M_PI;
            $arcoMaior = $fim - $inicio > M_PI ? 1 : 0;
            $ponto = fn (float $angulo, int $raio) => sprintf('%.3F %.3F', 100 + $raio * cos($angulo), 100 + $raio * sin($angulo));

            $partes .= sprintf(
                '<path d="M %s A 91 91 0 %d 1 %s L %s A 61 61 0 %d 0 %s Z" fill="%s" stroke="#ffffff" stroke-width="2"/>',
                $ponto($inicio, 91), $arcoMaior, $ponto($fim, 91), $ponto($fim, 61), $arcoMaior, $ponto($inicio, 61), $fatia['hex'],
            );
            $inicio = $fim;
        }

        return self::uri(200, 200, $partes);
    }

    /** @param array<int, array{dia: string, saldo: string}> $evolucao */
    public static function linha(array $evolucao): string
    {
        [$largura, $altura, $esquerda, $direita, $topo, $base] = [700, 220, 78, 690, 10, 195];
        $saldos = array_map(fn ($p) => (float) $p['saldo'], $evolucao);
        $passo = self::passo(max(0, ...$saldos) - min(0, ...$saldos));
        $minimo = floor(min(0, ...$saldos) / $passo) * $passo;
        $maximo = max($passo, ceil(max(0, ...$saldos) / $passo) * $passo);
        $ultimo = count($evolucao) - 1;

        $x = fn (int $i) => $esquerda + ($ultimo === 0 ? 0 : ($direita - $esquerda) * $i / $ultimo);
        $y = fn (float $valor) => $base - ($valor - $minimo) / ($maximo - $minimo) * ($base - $topo);
        $texto = fn (float $x, float $y, string $ancora, string $conteudo) => sprintf(
            '<text x="%.1F" y="%.1F" text-anchor="%s" font-family="Helvetica" font-size="10" fill="#64748b">%s</text>', $x, $y, $ancora, $conteudo,
        );

        $grade = '';
        for ($valor = $minimo; $valor <= $maximo + $passo / 2; $valor += $passo) {
            $grade .= sprintf('<line x1="%d" y1="%.1F" x2="%d" y2="%.1F" stroke="%s" stroke-width="1"/>', $esquerda, $y($valor), $direita, $y($valor), abs($valor) < $passo / 2 ? '#94a3b8' : '#e2e8f0');
            $grade .= $texto($esquerda - 8, $y($valor) + 3, 'end', ($valor < 0 ? '-' : '').'R$ '.number_format(abs($valor), 0, ',', '.'));
        }

        $pontos = implode(' ', array_map(fn ($i) => sprintf('%.1F,%.1F', $x($i), $y($saldos[$i])), array_keys($saldos)));
        $area = sprintf('<polygon points="%.1F,%.1F %s %.1F,%.1F" fill="#e7e9ed"/>', $x(0), $y(0), $pontos, $x($ultimo), $y(0));

        $dias = '';
        $intervalo = max(1, (int) ceil($ultimo / 10));
        for ($i = 0; $i <= $ultimo; $i += $intervalo) {
            $dias .= $texto($x($i), $base + 18, $i === 0 ? 'start' : 'middle', Carbon::parse($evolucao[$i]['dia'])->format('d/m'));
        }

        return self::uri($largura, $altura, $area.$grade
            .sprintf('<polyline points="%s" fill="none" stroke="%s" stroke-width="2"/>', $pontos, self::MARINHO)
            .sprintf('<circle cx="%.1F" cy="%.1F" r="4" fill="%s"/>', $x($ultimo), $y($saldos[$ultimo]), self::MARINHO)
            .$dias);
    }

    /** Intervalo "redondo" (1, 2 ou 5 × potência de 10) que rende de 3 a 6 linhas de grade. */
    private static function passo(float $amplitude): float
    {
        $bruto = max($amplitude, 1) / 4;
        $potencia = 10 ** floor(log10($bruto));

        foreach ([1, 2, 5, 10] as $multiplo) {
            if ($multiplo * $potencia >= $bruto) {
                break;
            }
        }

        return $multiplo * $potencia;
    }

    private static function uri(int $largura, int $altura, string $conteudo): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode(
            "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"{$largura}\" height=\"{$altura}\" viewBox=\"0 0 {$largura} {$altura}\">{$conteudo}</svg>"
        );
    }
}
