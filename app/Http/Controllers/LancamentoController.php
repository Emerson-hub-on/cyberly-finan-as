<?php

namespace App\Http\Controllers;

use App\Enums\TipoLancamento;
use App\Http\Requests\LancamentoRequest;
use App\Models\Lancamento;
use App\Models\User;
use App\Services\CategoriaService;
use App\Services\LancamentoService;
use App\Services\NfceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LancamentoController extends Controller
{
    public function __construct(private LancamentoService $service, private CategoriaService $categorias, private NfceService $nfce) {}

    public function index(Request $request): View
    {
        $titular = $request->user()->donoDasFinancas();

        // Filtro inválido na URL é ignorado, em vez de virar erro.
        $filtros = Validator::make($request->query(), [
            'mes' => ['required', 'date_format:Y-m'],
            'categoria_id' => ['nullable', 'integer'],
            'conta_id' => ['nullable', 'integer'],
            'tipo' => ['nullable', Rule::enum(TipoLancamento::class)],
        ])->valid();
        $filtros['mes'] ??= now()->format('Y-m');

        $consulta = $this->service->filtrar($titular, $filtros);

        return view('lancamentos.index', [
            'filtros' => $filtros,
            'mes' => Carbon::createFromFormat('!Y-m', $filtros['mes']),
            'totais' => $this->service->totais($consulta),
            'lancamentos' => $consulta->with(['categoria', 'conta'])->withCount('comprovantes')
                ->orderByDesc('data')->orderByDesc('id')->get(),
            'contas' => $titular->contas()->orderBy('nome')->get(),
            'categorias' => $this->categorias->opcoes($titular),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $titular = $request->user()->donoDasFinancas();
        $nota = $request->boolean('nota') ? $request->session()->get('nfce') : null;

        if ($request->boolean('nota') && ! $nota) {
            return redirect()->route('nfce.create');
        }

        return view('lancamentos.create', [
            'nota' => $nota,
            'modelo' => $nota ? $this->nfce->sugerir($titular, $nota) : null,
            ...$this->opcoes($titular),
        ]);
    }

    public function store(LancamentoRequest $request): RedirectResponse
    {
        $titular = $request->user()->donoDasFinancas();

        if ($nota = $request->nota()) {
            $lancamento = $this->nfce->importar($titular, $nota, $request->dados(), $request->arquivos());
            $request->session()->forget('nfce');

            return $this->voltarParaLista($lancamento, 'Compra importada da nota fiscal.');
        }

        $lancamento = $this->service->criar($titular, $request->dados(), $request->arquivos());

        return $this->voltarParaLista($lancamento, 'Lançamento salvo.');
    }

    public function edit(Request $request, Lancamento $lancamento): View|RedirectResponse
    {
        Gate::authorize('update', $lancamento);

        if ($lancamento->ehTransferencia()) {
            return redirect()->route('transferencias.edit', $lancamento->transferencia_id);
        }

        return view('lancamentos.edit', [
            'lancamento' => $lancamento->load(['comprovantes', 'itens']),
            ...$this->opcoes($request->user()->donoDasFinancas(), $lancamento),
        ]);
    }

    public function update(LancamentoRequest $request, Lancamento $lancamento): RedirectResponse
    {
        abort_if($lancamento->ehTransferencia(), 404);

        $this->service->atualizar($lancamento, $request->dados(), $request->arquivos());

        return $this->voltarParaLista($lancamento, 'Lançamento atualizado.');
    }

    public function duplicar(Lancamento $lancamento): RedirectResponse
    {
        Gate::authorize('update', $lancamento);

        $copia = $this->service->duplicar($lancamento);

        return redirect()->route('lancamentos.edit', $copia)
            ->with('sucesso', 'Lançamento duplicado com a data de hoje. Ajuste o que precisar.');
    }

    public function destroy(Lancamento $lancamento): RedirectResponse
    {
        Gate::authorize('delete', $lancamento);

        $this->service->excluir($lancamento);

        return $this->voltarParaLista($lancamento, 'Lançamento excluído.');
    }

    private function opcoes(User $titular, ?Lancamento $lancamento = null): array
    {
        return [
            'contas' => $titular->contas()
                ->where(fn ($q) => $q->where('ativo', true)->orWhere('id', $lancamento?->conta_id))
                ->orderBy('nome')->get(),
            'categorias' => $this->categorias->opcoes($titular),
        ];
    }

    private function voltarParaLista(Lancamento $lancamento, string $mensagem): RedirectResponse
    {
        return redirect()->route('lancamentos.index', ['mes' => $lancamento->data->format('Y-m')])->with('sucesso', $mensagem);
    }
}
