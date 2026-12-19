<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransferenciaRequest;
use App\Services\TransferenciaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransferenciaController extends Controller
{
    public function __construct(private TransferenciaService $service) {}

    public function create(Request $request): View
    {
        return view('transferencias.create', [
            'contas' => $request->user()->donoDasFinancas()->contas()->where('ativo', true)->orderBy('nome')->get(),
        ]);
    }

    public function store(TransferenciaRequest $request): RedirectResponse
    {
        $this->service->criar($request->user()->donoDasFinancas(), $request->validated());

        return redirect()->route('contas.index')->with('sucesso', 'Transferência registrada.');
    }

    public function edit(Request $request, string $transferencia): View
    {
        $titular = $request->user()->donoDasFinancas();
        $lados = $this->service->buscar($titular, $transferencia);

        return view('transferencias.edit', [
            'id' => $transferencia,
            'saida' => $lados['saida'],
            'entrada' => $lados['entrada'],
            'contas' => $titular->contas()
                ->where(fn ($q) => $q->where('ativo', true)->orWhereIn('id', [$lados['saida']->conta_id, $lados['entrada']->conta_id]))
                ->orderBy('nome')->get(),
        ]);
    }

    public function update(TransferenciaRequest $request, string $transferencia): RedirectResponse
    {
        $this->service->atualizar($request->user()->donoDasFinancas(), $transferencia, $request->validated());

        return redirect()->route('contas.index')->with('sucesso', 'Transferência atualizada.');
    }
}
