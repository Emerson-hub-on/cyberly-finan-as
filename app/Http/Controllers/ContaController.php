<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContaRequest;
use App\Models\Conta;
use App\Services\ContaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ContaController extends Controller
{
    public function __construct(private ContaService $service) {}

    public function index(Request $request): View
    {
        return view('contas.index', ['contas' => $this->service->comSaldo($request->user()->donoDasFinancas())]);
    }

    public function create(): View
    {
        return view('contas.create');
    }

    public function store(ContaRequest $request): RedirectResponse
    {
        $request->user()->donoDasFinancas()->contas()->create($request->validated());

        return redirect()->route('contas.index')->with('sucesso', 'Conta criada.');
    }

    public function edit(Conta $conta): View
    {
        Gate::authorize('update', $conta);

        return view('contas.edit', ['conta' => $conta]);
    }

    public function update(ContaRequest $request, Conta $conta): RedirectResponse
    {
        $conta->update($request->validated());

        return redirect()->route('contas.index')->with('sucesso', 'Conta atualizada.');
    }

    public function destroy(Conta $conta): RedirectResponse
    {
        Gate::authorize('delete', $conta);

        return $this->service->excluir($conta)
            ? redirect()->route('contas.index')->with('sucesso', 'Conta excluída.')
            : redirect()->route('contas.index')->with('erro', 'Esta conta tem lançamentos e não pode ser excluída. Edite e desative a conta para ocultá-la.');
    }
}
