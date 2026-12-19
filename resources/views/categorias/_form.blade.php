@use('App\Enums\RegraSugestao')
@use('App\Enums\TipoLancamento')
@use('App\Models\Categoria')

@php
    $categoria ??= null;
    $pai ??= null;
    $tipoAtual = old('tipo', ($categoria?->tipo ?? $tipo)->value);
    $tipoTravado = $categoria?->tipoTravado() ?? false;
    $corAtual = old('cor', $categoria?->cor ?? $pai?->cor ?? 'blue');
    $iconeAtual = old('icone', $categoria?->icone ?? $pai?->icone ?? 'tag');
    $regraAtual = old('regra', $categoria?->regra?->value);
@endphp

<form method="POST" action="{{ $categoria ? route('categorias.update', $categoria) : route('categorias.store') }}"
    x-data="{
        tipo: @js($tipoAtual),
        paiId: @js((string) old('parent_id', $categoria?->parent_id ?? $pai?->id)),
        pais: @js($pais->map(fn ($p) => ['id' => (string) $p->id, 'nome' => $p->nome, 'tipo' => $p->tipo->value])->values()),
    }">
    @csrf
    @if ($categoria)
        @method('PUT')
    @endif

    <x-card class="space-y-5">
        <x-input nome="nome" rotulo="Nome" :valor="$categoria?->nome" required maxlength="100" :autofocus="! $categoria" />

        <div class="grid gap-5 sm:grid-cols-2">
            @if ($tipoTravado)
                <div>
                    <x-input-label>Tipo</x-input-label>
                    <input type="hidden" name="tipo" value="{{ $categoria->tipo->value }}">
                    <p class="mt-1.5 py-2 text-sm">{{ $categoria->tipo->rotulo() }}
                        <span class="block text-xs text-slate-500">Não muda porque já tem lançamentos ou subcategorias.</span>
                    </p>
                    <x-input-error :messages="$errors->get('tipo')" class="mt-1" />
                </div>
            @else
                <x-select nome="tipo" rotulo="Tipo" required x-model="tipo" x-on:change="paiId = ''">
                    @foreach (TipoLancamento::cases() as $opcao)
                        <option value="{{ $opcao->value }}">{{ $opcao->rotulo() }}</option>
                    @endforeach
                </x-select>
            @endif

            @if ($pais->isNotEmpty())
                <x-select nome="parent_id" rotulo="Dentro de" x-on:change="paiId = $event.target.value">
                    <option value="">Nenhuma (categoria principal)</option>
                    <template x-for="pai in pais.filter(p => p.tipo === tipo)" :key="pai.id">
                        <option :value="pai.id" :selected="pai.id === paiId" x-text="pai.nome"></option>
                    </template>
                </x-select>
            @endif
        </div>

        <fieldset>
            <legend class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Cor</legend>
            <div class="mt-2 flex flex-wrap gap-2">
                @foreach (Categoria::CORES as $cor => $rotulo)
                    <label class="cursor-pointer" title="{{ $rotulo }}">
                        <input type="radio" name="cor" value="{{ $cor }}" @checked($corAtual === $cor) required class="peer sr-only">
                        <span class="flex h-10 items-center rounded-lg px-3 text-xs font-medium ring-marinho peer-checked:ring-2 peer-focus-visible:ring-2 peer-focus-visible:ring-marinho/40 {{ Categoria::classesDaCor($cor) }}">{{ $rotulo }}</span>
                    </label>
                @endforeach
            </div>
            <x-input-error :messages="$errors->get('cor')" class="mt-1" />
        </fieldset>

        <fieldset>
            <legend class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Ícone</legend>
            <div class="mt-2 flex flex-wrap gap-2">
                @foreach (Categoria::ICONES as $icone => $rotulo)
                    <label class="cursor-pointer" title="{{ $rotulo }}">
                        <input type="radio" name="icone" value="{{ $icone }}" aria-label="{{ $rotulo }}" @checked($iconeAtual === $icone) required class="peer sr-only">
                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-slate-600 hover:bg-slate-200 peer-checked:bg-marinho peer-checked:text-amber-50 peer-focus-visible:ring-2 peer-focus-visible:ring-marinho/40"><x-icone :nome="$icone" /></span>
                    </label>
                @endforeach
            </div>
            <x-input-error :messages="$errors->get('icone')" class="mt-1" />
        </fieldset>

        <div x-show="tipo === 'saida' && ! paiId">
            <x-select nome="regra" rotulo="Nas sugestões do relatório, conta como">
                <option value="">Nenhum destes</option>
                @foreach (RegraSugestao::cases() as $regra)
                    <option value="{{ $regra->value }}" @selected($regraAtual === $regra->value)>{{ $regra->rotulo() }}</option>
                @endforeach
            </x-select>
            <p class="mt-1 text-xs text-slate-500">Define quais gastos entram nos avisos de lazer, assinaturas e dívidas, mesmo que você mude o nome.</p>
        </div>

        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <x-button variante="secundario" :href="route('categorias.index')">Cancelar</x-button>
            <x-button>Salvar</x-button>
        </div>
    </x-card>
</form>
