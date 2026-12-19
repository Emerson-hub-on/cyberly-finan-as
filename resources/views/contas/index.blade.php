@use('App\Support\Dinheiro')

<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-bold text-gray-800">Contas</h1>
        <div class="flex gap-2">
            <x-button variante="secundario" :href="route('transferencias.create')"><x-icone nome="arrows-right-left" /> Transferir</x-button>
            <x-button :href="route('contas.create')"><x-icone nome="plus" /> Nova conta</x-button>
        </div>
    </x-slot>

    <x-tabela>
        <x-slot name="cabecalho">
            <x-th>Nome</x-th>
            <x-th class="hidden sm:table-cell">Tipo</x-th>
            <x-th class="text-right">Saldo atual</x-th>
            <x-th class="w-px"><span class="sr-only">Ações</span></x-th>
        </x-slot>

        @forelse ($contas as $conta)
            <tr @class(['hover:bg-slate-50', 'opacity-60' => ! $conta->ativo])>
                <td class="px-4 py-3 font-medium">
                    {{ $conta->nome }}
                    @unless ($conta->ativo)
                        <span class="ml-1 rounded-full bg-slate-200 px-2 py-0.5 text-xs font-medium text-slate-600">Desativada</span>
                    @endunless
                    <span class="block text-xs font-normal text-slate-500 sm:hidden">{{ $conta->tipo->rotulo() }}</span>
                </td>
                <td class="hidden px-4 py-3 text-gray-600 sm:table-cell">
                    {{ $conta->tipo->rotulo() }}
                    @if ($conta->dia_vencimento)
                        <span class="block text-xs text-slate-400">Fecha dia {{ $conta->dia_fechamento }}, vence dia {{ $conta->dia_vencimento }}</span>
                    @endif
                </td>
                <td @class(['px-4 py-3 text-right font-semibold whitespace-nowrap', 'text-red-600' => $conta->saldo_atual < 0])>{{ Dinheiro::formatar($conta->saldo_atual) }}</td>
                <td class="px-2 py-3">
                    <div class="flex items-center">
                        <x-botao-icone icone="pencil-square" titulo="Editar" :href="route('contas.edit', $conta)" />
                        <x-form-excluir :action="route('contas.destroy', $conta)" :confirmacao="'Excluir a conta “'.$conta->nome.'”?'" />
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="px-4 py-10 text-center text-slate-500">Nenhuma conta cadastrada.</td></tr>
        @endforelse
    </x-tabela>
    <p class="mt-3 text-xs text-slate-500">O saldo considera o saldo inicial e os lançamentos com data até hoje.</p>
</x-app-layout>
