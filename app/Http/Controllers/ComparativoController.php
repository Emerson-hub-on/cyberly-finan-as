<?php

namespace App\Http\Controllers;

use App\Services\ComparativoService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class ComparativoController extends Controller
{
    /** Sem escolha válida, compara o mês atual com o anterior a ele. */
    public function __invoke(Request $request, ComparativoService $service): View
    {
        $validos = Validator::make($request->query(), [
            'mes' => ['required', 'date_format:Y-m'],
            'base' => ['required', 'date_format:Y-m'],
        ])->valid();

        $mes = $validos['mes'] ?? now()->format('Y-m');
        $base = $validos['base'] ?? Carbon::createFromFormat('!Y-m', $mes)->subMonth()->format('Y-m');
        $titular = $request->user()->donoDasFinancas();

        return view('comparativo.show', [
            'mes' => Carbon::createFromFormat('!Y-m', $mes),
            'base' => Carbon::createFromFormat('!Y-m', $base),
            ...$service->comparar($titular, $mes, $base),
            'ultimos' => $service->ultimosMeses($titular, $mes),
        ]);
    }
}
