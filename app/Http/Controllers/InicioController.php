<?php

namespace App\Http\Controllers;

use App\Services\ContaService;
use App\Services\LancamentoService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InicioController extends Controller
{
    public function __invoke(Request $request, ContaService $contas, LancamentoService $lancamentos): View
    {
        $titular = $request->user()->donoDasFinancas();

        return view('dashboard', [
            'contas' => $contas->comSaldo($titular)->where('ativo', true),
            'totais' => $lancamentos->totais($lancamentos->filtrar($titular, ['mes' => now()->format('Y-m')])),
            'recentes' => $titular->lancamentos()->with(['categoria', 'conta'])->latest('data')->latest('id')->limit(5)->get(),
        ]);
    }
}
