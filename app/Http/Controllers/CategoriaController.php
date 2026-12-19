<?php

namespace App\Http\Controllers;

use App\Enums\TipoLancamento;
use App\Http\Requests\CategoriaRequest;
use App\Models\Categoria;
use App\Models\User;
use App\Services\CategoriaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CategoriaController extends Controller
{
    public function __construct(private CategoriaService $service) {}

    public function index(Request $request): View
    {
        $categorias = $this->service->listar($request->user()->donoDasFinancas());

        return view('categorias.index', [
            'porTipo' => collect([TipoLancamento::Saida, TipoLancamento::Entrada])
                ->map(fn ($tipo) => ['tipo' => $tipo, 'categorias' => $categorias->where('tipo', $tipo)]),
        ]);
    }

    public function create(Request $request): View
    {
        $pais = $this->pais($request->user()->donoDasFinancas());
        $pai = $pais->firstWhere('id', $request->integer('parent_id'));

        return view('categorias.create', [
            'pais' => $pais,
            'pai' => $pai,
            'tipo' => $pai?->tipo ?? $request->enum('tipo', TipoLancamento::class) ?? TipoLancamento::Saida,
        ]);
    }

    public function store(CategoriaRequest $request): RedirectResponse
    {
        $request->user()->donoDasFinancas()->categorias()->create($request->validated());

        return redirect()->route('categorias.index')->with('sucesso', 'Categoria criada.');
    }

    public function edit(Request $request, Categoria $categoria): View
    {
        Gate::authorize('update', $categoria);

        return view('categorias.edit', [
            'categoria' => $categoria,
            'pais' => $categoria->subcategorias()->exists()
                ? collect()
                : $this->pais($request->user()->donoDasFinancas())->whereNotIn('id', [$categoria->id]),
        ]);
    }

    public function update(CategoriaRequest $request, Categoria $categoria): RedirectResponse
    {
        $categoria->update($request->validated());

        return redirect()->route('categorias.index')->with('sucesso', 'Categoria atualizada.');
    }

    public function destroy(Categoria $categoria): RedirectResponse
    {
        Gate::authorize('delete', $categoria);

        $motivo = $this->service->excluir($categoria);

        return redirect()->route('categorias.index')->with($motivo ? 'erro' : 'sucesso', $motivo ?? 'Categoria excluída.');
    }

    private function pais(User $titular)
    {
        return $titular->categorias()->whereNull('parent_id')->orderBy('nome')->get();
    }
}
