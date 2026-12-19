@use('App\Enums\FormaPagamento')

@php($lancamento ??= null)
@php($nota ??= null)
@php($dados = $lancamento ?? $modelo ?? null)

<form method="POST" enctype="multipart/form-data" action="{{ $lancamento ? route('lancamentos.update', $lancamento) : route('lancamentos.store') }}"
    x-data="{
        tipo: @js(old('tipo', $dados?->tipo->value ?? 'saida')),
        contaId: @js((string) old('conta_id', $dados?->conta_id)),
        categoriaId: @js((string) old('categoria_id', $dados?->categoria_id)),
        forma: @js(old('forma_pagamento', $dados?->forma_pagamento?->value) ?? ''),
        tiposDeConta: @js($contas->mapWithKeys(fn ($conta) => [$conta->id => $conta->tipo->value])),
        categorias: @js($categorias->map(fn ($categoria) => ['id' => (string) $categoria->id, 'nome' => $categoria->nomeCompleto(), 'tipo' => $categoria->tipo->value])),
        arquivos: [],
        sugerirForma() {
            const tipoConta = this.tiposDeConta[this.contaId];
            if (tipoConta === 'cartao') {
                this.forma = 'credito';
            } else if (tipoConta === 'carteira') {
                this.forma = 'dinheiro';
            } else if (! ['pix', 'debito'].includes(this.forma)) {
                this.forma = 'pix';
            }
        },
        escolherArquivos(lista) {
            this.arquivos.forEach(arquivo => arquivo.previa && URL.revokeObjectURL(arquivo.previa));
            this.arquivos = [...lista].map(arquivo => ({
                nome: arquivo.name,
                grande: arquivo.size > 5 * 1024 * 1024,
                previa: arquivo.type.startsWith('image/') ? URL.createObjectURL(arquivo) : null,
            }));
        },
    }">
    @csrf
    @if ($lancamento)
        @method('PUT')
    @endif

    @if ($nota)
        <input type="hidden" name="nfce" value="{{ $nota['chave'] }}">
        <input type="hidden" name="tipo" value="saida">
        <x-input-error :messages="$errors->get('nfce')" class="mb-4" />
    @endif

    <x-card class="space-y-5">
        @unless ($nota)
        <fieldset class="grid grid-cols-2 gap-2 rounded-xl bg-slate-100 p-1">
            <legend class="sr-only">Tipo do lançamento</legend>
            @foreach ([['saida', 'Saída', 'peer-checked:bg-red-600'], ['entrada', 'Entrada', 'peer-checked:bg-emerald-600']] as [$valor, $rotulo, $cor])
                <label class="cursor-pointer">
                    <input type="radio" name="tipo" value="{{ $valor }}" x-model="tipo" x-on:change="categoriaId = ''" class="peer sr-only">
                    <span class="block rounded-lg py-2 text-center text-sm font-semibold text-slate-600 transition peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-marinho/40 {{ $cor }}">{{ $rotulo }}</span>
                </label>
            @endforeach
        </fieldset>
        @endunless
        @error('tipo')
            <x-input-error :messages="$errors->get('tipo')" />
        @enderror

        <div class="grid gap-5 sm:grid-cols-2">
            <x-input-valor nome="valor" rotulo="Valor" :valor="$dados?->valor" required :autofocus="! $dados" />
            <x-input nome="data" rotulo="Data" type="date" :valor="($dados ? $dados->data : today())?->format('Y-m-d')" required />
        </div>

        <x-input nome="descricao" rotulo="Descrição" :valor="$dados?->descricao" required maxlength="255" />

        <div class="grid gap-5 sm:grid-cols-2">
            <x-select nome="categoria_id" rotulo="Categoria" required x-on:change="categoriaId = $event.target.value">
                <option value="">Selecione</option>
                <template x-for="categoria in categorias.filter(c => c.tipo === tipo)" :key="categoria.id">
                    <option :value="categoria.id" :selected="categoria.id === categoriaId" x-text="categoria.nome"></option>
                </template>
            </x-select>
            <x-select nome="conta_id" rotulo="Conta" required x-model="contaId" x-on:change="sugerirForma()">
                <option value="">Selecione</option>
                @foreach ($contas as $conta)
                    <option value="{{ $conta->id }}">{{ $conta->nome }}</option>
                @endforeach
            </x-select>
        </div>

        <div x-show="tipo === 'saida'" class="space-y-5">
            <x-select nome="forma_pagamento" rotulo="Forma de pagamento" x-model="forma" x-bind:disabled="tipo !== 'saida'" x-bind:required="tipo === 'saida'">
                <option value="">Selecione</option>
                @foreach (FormaPagamento::cases() as $forma)
                    <option value="{{ $forma->value }}">{{ $forma->rotulo() }}</option>
                @endforeach
            </x-select>

            <div>
                <x-input-label for="comprovantes">Comprovantes <span class="font-normal normal-case tracking-normal text-slate-400">(opcional, JPG, PNG, WEBP ou PDF de até 5 MB)</span></x-input-label>
                <input id="comprovantes" name="comprovantes[]" type="file" multiple accept="image/jpeg,image/png,image/webp,application/pdf"
                    x-bind:disabled="tipo !== 'saida'" x-on:change="escolherArquivos($event.target.files)"
                    class="mt-1.5 block w-full text-sm text-slate-600 file:mr-3 file:rounded-xl file:border-0 file:bg-marinho file:px-4 file:py-3 md:file:py-2 file:text-sm file:font-semibold file:text-amber-50 hover:file:bg-marinho-claro">
                <x-input-error :messages="collect($errors->get('comprovantes'))->merge(collect($errors->get('comprovantes.*'))->flatten())->all()" class="mt-1" />
                <ul x-show="arquivos.length" class="mt-3 flex flex-wrap gap-3">
                    <template x-for="arquivo in arquivos" :key="arquivo.nome">
                        <li class="w-24 text-xs">
                            <img x-show="arquivo.previa" :src="arquivo.previa" alt="" class="h-24 w-24 rounded-lg object-cover ring-1 ring-slate-200">
                            <span x-show="! arquivo.previa" class="flex h-24 w-24 items-center justify-center rounded-lg bg-slate-100 text-slate-500"><x-icone nome="document-text" class="h-8 w-8" /></span>
                            <span class="mt-1 block truncate text-slate-600" x-text="arquivo.nome"></span>
                            <span x-show="arquivo.grande" class="text-red-600">Passa de 5 MB</span>
                        </li>
                    </template>
                </ul>
            </div>
        </div>

        <x-textarea nome="observacao" rotulo="Observação" :valor="$dados?->observacao" maxlength="2000" />

        <div class="flex gap-3 border-t border-slate-100 pt-5 *:flex-1 sm:justify-end sm:*:flex-none">
            <x-button variante="secundario" :href="route('lancamentos.index')">Cancelar</x-button>
            <x-button>Salvar</x-button>
        </div>
    </x-card>
</form>
