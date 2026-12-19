<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-bold text-gray-800">Categorias</h1>
        <x-button :href="route('categorias.create')"><x-icone nome="plus" /> Nova categoria</x-button>
    </x-slot>

    <div class="grid items-start gap-6 lg:grid-cols-2">
        @foreach ($porTipo as ['tipo' => $tipo, 'categorias' => $categorias])
            <section class="min-w-0">
                <h2 class="mb-3 text-lg font-semibold text-gray-800">{{ $tipo->rotulo() }}s</h2>
                <x-tabela>
                    <x-slot name="cabecalho">
                        <x-th>Categoria</x-th>
                        <x-th class="hidden text-right sm:table-cell">Lançamentos</x-th>
                        <x-th class="w-px"><span class="sr-only">Ações</span></x-th>
                    </x-slot>

                    @forelse ($categorias as $principal)
                        @foreach ([$principal, ...$principal->subcategorias] as $categoria)
                            <tr class="hover:bg-slate-50">
                                <td @class(['py-3 pr-4', 'pl-4' => ! $categoria->parent_id, 'pl-8 sm:pl-10' => $categoria->parent_id])>
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $categoria->classesCor() }}"><x-icone :nome="$categoria->icone" /></span>
                                        <div class="min-w-0">
                                            <p @class(['font-medium' => ! $categoria->parent_id])>{{ $categoria->nome }}</p>
                                            @if ($categoria->regra)
                                                <p class="text-xs text-slate-500">Nas sugestões: {{ mb_strtolower($categoria->regra->rotulo()) }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="hidden px-4 py-3 text-right tabular-nums text-gray-600 sm:table-cell">{{ $categoria->lancamentos_count }}</td>
                                <td class="px-2 py-3">
                                    <div class="flex items-center justify-end">
                                        @unless ($categoria->parent_id)
                                            <x-botao-icone icone="plus" :titulo="'Nova subcategoria de '.$categoria->nome" :href="route('categorias.create', ['parent_id' => $categoria->id])" />
                                        @endunless
                                        <x-botao-icone icone="pencil-square" titulo="Editar" :href="route('categorias.edit', $categoria)" />
                                        <x-form-excluir :action="route('categorias.destroy', $categoria)" :confirmacao="'Excluir a categoria “'.$categoria->nome.'”?'" />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @empty
                        <tr><td colspan="3" class="px-4 py-10 text-center text-slate-500">Nenhuma categoria cadastrada.</td></tr>
                    @endforelse
                </x-tabela>
            </section>
        @endforeach
    </div>
    <p class="mt-3 text-xs text-slate-500">No relatório mensal, as subcategorias somam na categoria principal.</p>
</x-app-layout>
