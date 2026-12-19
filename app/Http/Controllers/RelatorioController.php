<?php

namespace App\Http\Controllers;

use App\Exports\RelatorioMensalExport;
use App\Models\RelatorioMensal;
use App\Services\RelatorioMensalService;
use App\Services\RelatorioPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class RelatorioController extends Controller
{
    public function __construct(private RelatorioMensalService $service) {}

    public function show(Request $request): View
    {
        $mes = Validator::make($request->query(), ['mes' => ['required', 'date_format:Y-m']])->valid()['mes'] ?? now()->format('Y-m');

        $atual = $this->service->gerar($request->user()->donoDasFinancas(), $mes);
        $fechado = $this->fechado($request, $mes);

        return view('relatorios.show', [
            'mes' => Carbon::createFromFormat('!Y-m', $mes),
            // Mês fechado mostra o retrato gravado; se algo mudou depois, a tela oferece atualizar.
            'resumo' => $fechado?->resumo_json ?? $atual,
            'fechado' => $fechado,
            'situacao' => $this->situacao($mes, $fechado),
            // Os totais saem das movimentações: comparar o que a tela mostra já basta.
            'desatualizado' => $fechado !== null && $fechado->resumo_json['movimentacoes'] != $atual['movimentacoes'],
            'podeFechar' => $mes < now()->format('Y-m'),
        ]);
    }

    public function fechar(Request $request, string $mes): RedirectResponse
    {
        abort_unless($mes < now()->format('Y-m'), 404);

        $this->service->fechar($request->user()->donoDasFinancas(), $mes);

        return redirect()->route('relatorios.show', ['mes' => $mes])->with('sucesso', 'Relatório do mês gravado.');
    }

    /** Exporta os mesmos números da tela: o retrato, se o mês está fechado, ou o cálculo atual. */
    public function exportar(Request $request, string $mes, string $formato, RelatorioPdfService $pdf): Response
    {
        $fechado = $this->fechado($request, $mes);
        $resumo = $fechado?->resumo_json ?? $this->service->gerar($request->user()->donoDasFinancas(), $mes);

        if ($resumo['movimentacoes'] === []) {
            return redirect()->route('relatorios.show', ['mes' => $mes])->with('erro', 'Não há o que exportar neste mês.');
        }

        $situacao = $this->situacao($mes, $fechado);

        return $formato === 'pdf'
            ? response($pdf->gerar($resumo, $situacao), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => "attachment; filename=\"relatorio-{$mes}.pdf\"",
            ])
            : Excel::download(new RelatorioMensalExport($resumo, $situacao), "relatorio-{$mes}.xlsx");
    }

    private function fechado(Request $request, string $mes): ?RelatorioMensal
    {
        return $request->user()->donoDasFinancas()->relatoriosMensais()->where('mes_referencia', $mes)->first();
    }

    private function situacao(string $mes, ?RelatorioMensal $fechado): string
    {
        return match (true) {
            $fechado !== null => 'Fechado em '.$fechado->gerado_em->format('d/m/Y \à\s H:i'),
            $mes < now()->format('Y-m') => 'Ainda não fechado',
            default => 'Mês em andamento',
        };
    }
}
