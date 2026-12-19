@use('App\Enums\TipoLancamento')
@use('App\Support\Dinheiro')

<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-bold text-gray-800">Lançamentos</h1>
        <div class="flex flex-wrap gap-2">
            <x-button variante="secundario" :href="route('nfce.create')"><x-icone nome="qr-code" /> Ler nota</x-button>
            <x-button :href="route('lancamentos.create')" class="hidden md:inline-flex"><x-icone nome="plus" /> Novo lançamento</x-button>
        </div>
    </x-slot>

    @php($outrosFiltros = collect($filtros)->only(['tipo', 'categoria_id', 'conta_id'])->filter()->all())

    <form method="GET" x-data x-on:change="$el.requestSubmit()" class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-[auto_1fr_1fr_1fr_auto]">
        <div class="col-span-2 flex items-center gap-1 lg:col-span-1">
            <x-botao-icone icone="chevron-left" titulo="Mês anterior" :href="route('lancamentos.index', ['mes' => $mes->copy()->subMonth()->format('Y-m'), ...$outrosFiltros])" />
            <x-text-input type="month" name="mes" :value="$filtros['mes']" aria-label="Mês" class="block w-full bg-white" />
            <x-botao-icone icone="chevron-right" titulo="Próximo mês" :href="route('lancamentos.index', ['mes' => $mes->copy()->addMonth()->format('Y-m'), ...$outrosFiltros])" />
        </div>
        <x-select nome="tipo" aria-label="Tipo" class="bg-white">
            <option value="">Todos os tipos</option>
            @foreach (TipoLancamento::cases() as $tipo)
                <option value="{{ $tipo->value }}" @selected(($filtros['tipo'] ?? null) === $tipo->value)>{{ $tipo->rotulo() }}</option>
            @endforeach
        </x-select>
        <x-select nome="conta_id" aria-label="Conta" class="bg-white">
            <option value="">Todas as contas</option>
            @foreach ($contas as $conta)
                <option value="{{ $conta->id }}" @selected(($filtros['conta_id'] ?? null) == $conta->id)>{{ $conta->nome }}</option>
            @endforeach
        </x-select>
        <div class="col-span-2 lg:col-span-1">
            <x-select nome="categoria_id" aria-label="Categoria" class="bg-white">
                <option value="">Todas as categorias</option>
                @foreach ($categorias as $categoria)
                    <option value="{{ $categoria->id }}" @selected(($filtros['categoria_id'] ?? null) == $categoria->id)>{{ $categoria->nomeCompleto() }}</option>
                @endforeach
            </x-select>
        </div>
        @if ($outrosFiltros || ! $mes->isCurrentMonth())
            <x-button variante="secundario" :href="route('lancamentos.index')" class="col-span-2 lg:col-span-1">Limpar filtros</x-button>
        @endif
    </form>

    <x-tabela>
        <x-slot name="cabecalho">
            <x-th class="hidden md:table-cell">Data</x-th>
            <x-th>Descrição</x-th>
            <x-th class="hidden md:table-cell">Categoria</x-th>
            <x-th class="hidden md:table-cell">Conta</x-th>
            <x-th class="text-right max-md:px-2">Valor</x-th>
            <x-th class="w-px"><span class="sr-only">Ações</span></x-th>
        </x-slot>

        @forelse ($lancamentos as $lancamento)
            <tr class="hover:bg-slate-50">
                <td class="hidden whitespace-nowrap px-4 py-3 text-gray-600 md:table-cell">{{ $lancamento->data->format('d/m/Y') }}</td>
                <td class="w-full max-w-0 py-2 pl-4 pr-2 md:w-auto md:max-w-xs md:px-4 md:py-3">
                    <div class="flex items-center gap-3">
                        <x-lancamento-icone :lancamento="$lancamento" />
                        <div class="min-w-0">
                            <p class="flex items-center gap-1.5 font-medium">
                                <span class="truncate">{{ $lancamento->descricao }}</span>
                                @if ($lancamento->comprovantes_count)
                                    <x-icone nome="paper-clip" class="h-4 w-4 text-slate-400" />
                                    <span class="sr-only">Tem comprovante</span>
                                @endif
                            </p>
                            <p class="truncate text-xs text-slate-500 md:hidden">{{ $lancamento->data->format('d/m') }} · {{ $lancamento->conta->nome }}</p>
                        </div>
                    </div>
                </td>
                <td class="hidden px-4 py-3 text-gray-600 md:table-cell">{{ $lancamento->ehTransferencia() ? 'Transferência' : ($lancamento->categoria?->nome ?? 'Sem categoria') }}</td>
                <td class="hidden px-4 py-3 text-gray-600 md:table-cell">
                    {{ $lancamento->conta->nome }}
                    @if ($lancamento->forma_pagamento)
                        <span class="block text-xs text-slate-400">{{ $lancamento->forma_pagamento->rotulo() }}</span>
                    @endif
                </td>
                <td class="px-2 py-2 text-right md:px-4 md:py-3"><x-lancamento-valor :lancamento="$lancamento" /></td>
                <td class="py-2 pr-1 md:px-2 md:py-3">
                    <x-acoes :titulo="$lancamento->descricao" :acoes="[
                        ['Editar', 'pencil-square', route('lancamentos.edit', $lancamento)],
                        ['Duplicar', 'document-duplicate', route('lancamentos.duplicar', $lancamento), 'POST'],
                        ['Excluir', 'trash', route('lancamentos.destroy', $lancamento), 'DELETE', $lancamento->ehTransferencia() ? 'Excluir esta transferência nas duas contas?' : 'Excluir o lançamento “'.$lancamento->descricao.'”?'],
                    ]" />
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">Nenhum lançamento neste período.</td></tr>
        @endforelse

        <x-slot name="rodape">
            <dl class="grid grid-cols-3 gap-2 border-t border-slate-200 bg-slate-50 px-4 py-3 text-xs sm:text-sm">
                <div><dt class="text-slate-500">Entradas</dt><dd class="font-semibold text-emerald-600">{{ Dinheiro::formatar($totais['entradas']) }}</dd></div>
                <div><dt class="text-slate-500">Saídas</dt><dd class="font-semibold text-red-600">{{ Dinheiro::formatar($totais['saidas']) }}</dd></div>
                <div><dt class="text-slate-500">Saldo</dt><dd class="font-semibold text-marinho">{{ Dinheiro::formatar($totais['saldo']) }}</dd></div>
            </dl>
            @if ($lancamentos->contains(fn ($lancamento) => $lancamento->ehTransferencia()))
                <p class="bg-slate-50 px-4 pb-3 text-xs text-slate-500">Transferências entre contas não entram nestes totais.</p>
            @endif
        </x-slot>
    </x-tabela>
</x-app-layout>
