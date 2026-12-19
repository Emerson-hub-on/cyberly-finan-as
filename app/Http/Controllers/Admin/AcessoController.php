<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AcessoRequest;
use App\Models\User;
use App\Services\AcessoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AcessoController extends Controller
{
    public function __construct(private AcessoService $service) {}

    public function index(Request $request): View
    {
        return view('admin.acessos.index', ['acessos' => $this->service->listar($request->user()->donoDasFinancas())]);
    }

    public function create(): View
    {
        return view('admin.acessos.create');
    }

    public function store(AcessoRequest $request): RedirectResponse
    {
        $this->service->criar($request->user()->donoDasFinancas(), $request->validated());

        return redirect()->route('admin.acessos.index')->with('sucesso', 'Acesso criado.');
    }

    public function edit(User $acesso): View
    {
        Gate::authorize('update', $acesso);

        return view('admin.acessos.edit', ['acesso' => $acesso]);
    }

    public function update(AcessoRequest $request, User $acesso): RedirectResponse
    {
        $this->service->atualizar($acesso, $request->validated());

        return redirect()->route('admin.acessos.index')->with('sucesso', 'Acesso atualizado.');
    }

    public function destroy(User $acesso): RedirectResponse
    {
        Gate::authorize('delete', $acesso);

        $acesso->delete();

        return redirect()->route('admin.acessos.index')->with('sucesso', 'Acesso excluído. Os lançamentos foram mantidos.');
    }
}
