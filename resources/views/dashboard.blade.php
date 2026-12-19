@use('App\Support\Dinheiro')

<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-bold text-gray-800">Início</h1>
        <x-button :href="route('lancamentos.create')" class="hidden md:inline-flex"><x-icone nome="plus" /> Novo lançamento</x-button>
    </x-slot>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4">
        @foreach ([['Entradas do mês', $totais['entradas'], 'text-emerald-600'], ['Saídas do mês', $totais['saidas'], 'text-red-600'], ['Saldo do mês', $totais['saldo'], $totais['saldo'] < 0 ? 'text-red-600' : 'text-marinho']] as [$rotulo, $valor, $cor])
            <x-card @class(['max-sm:col-span-2' => $loop->last])>
                <p class="text-sm text-slate-500">{{ $rotulo }}</p>
                <p class="mt-1 text-lg font-semibold sm:text-2xl {{ $cor }}">{{ Dinheiro::formatar($valor) }}</p>
            </x-card>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <x-card titulo="Saldo das contas">
            <ul class="divide-y divide-gray-100 text-sm">
                @forelse ($contas as $conta)
                    <li class="flex items-center justify-between gap-3 py-2.5">
                        <span class="truncate">{{ $conta->nome }}</span>
                        <span @class(['font-semibold whitespace-nowrap', 'text-red-600' => $conta->saldo_atual < 0])>{{ Dinheiro::formatar($conta->saldo_atual) }}</span>
                    </li>
                @empty
                    <li class="py-2.5 text-slate-500">Nenhuma conta ativa. <a href="{{ route('contas.create') }}" class="font-semibold text-marinho-destaque hover:underline">Criar conta</a></li>
                @endforelse
            </ul>
        </x-card>

        <x-card titulo="Últimos lançamentos" class="lg:col-span-2">
            <ul class="divide-y divide-gray-100 text-sm">
                @forelse ($recentes as $lancamento)
                    <li class="flex items-center gap-3 py-2.5">
                        <x-lancamento-icone :lancamento="$lancamento" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium">{{ $lancamento->descricao }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $lancamento->data->format('d/m/Y') }} · {{ $lancamento->conta->nome }}</p>
                        </div>
                        <x-lancamento-valor :lancamento="$lancamento" />
                    </li>
                @empty
                    <li class="py-2.5 text-slate-500">Nenhum lançamento ainda.</li>
                @endforelse
            </ul>
        </x-card>
    </div>
</x-app-layout>
