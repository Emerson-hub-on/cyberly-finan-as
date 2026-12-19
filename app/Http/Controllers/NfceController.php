<?php

namespace App\Http\Controllers;

use App\Http\Requests\NfceRequest;
use App\Services\NfceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class NfceController extends Controller
{
    public function create(): View
    {
        return view('nfce.create');
    }

    /** Nada é gravado aqui: a nota fica na sessão até o usuário conferir e salvar o lançamento. */
    public function store(NfceRequest $request, NfceService $service): RedirectResponse
    {
        $qr = $request->qr();

        if ($existente = $service->jaImportada($request->user()->donoDasFinancas(), $qr->chave)) {
            return redirect()->route('lancamentos.edit', $existente)->with('sucesso', 'Esta nota já tinha sido importada. Aqui está o lançamento dela.');
        }

        $request->session()->put('nfce', $service->consultar($qr));

        return redirect()->route('lancamentos.create', ['nota' => 1]);
    }
}
