<?php

namespace App\Services;

use App\Support\FatiasDeGasto;
use App\Support\GraficoSvg;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;

class RelatorioPdfService
{
    /** Devolve o conteúdo binário do PDF. */
    public function gerar(array $resumo, string $situacao): string
    {
        $fatias = FatiasDeGasto::calcular($resumo['categorias']);

        $pdf = Pdf::loadView('relatorios.pdf', [
            'resumo' => $resumo,
            'mes' => Carbon::createFromFormat('!Y-m', $resumo['mes']),
            'situacao' => $situacao,
            'fatias' => $fatias,
            'rosca' => $fatias->isEmpty() ? null : GraficoSvg::rosca($fatias),
            'linha' => GraficoSvg::linha($resumo['evolucao']),
        ])->setPaper('a4');

        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $dompdf->getCanvas()->page_text(500, 815, 'Página {PAGE_NUM} de {PAGE_COUNT}', $dompdf->getFontMetrics()->getFont('Helvetica'), 7, [0.39, 0.45, 0.55]);

        return $pdf->output();
    }
}
