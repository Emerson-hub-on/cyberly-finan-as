@use('App\Enums\TipoLancamento')
@use('App\Support\Dinheiro')
@use('Illuminate\Support\Carbon')

@php
    $titulo = ucfirst($mes->translatedFormat('F \d\e Y'));
    $vazio = $resumo['movimentacoes'] === [];

    $economia = $resumo['taxa_economia'];
    $indicadores = [
        ['Total de entradas', Dinheiro::formatar($resumo['total_entradas']), 'text-emerald-600'],
        ['Total de saídas', Dinheiro::formatar($resumo['total_saidas']), 'text-red-600'],
        ['Saldo', Dinheiro::formatar($resumo['saldo']), $resumo['saldo'] < 0 ? 'text-red-600' : 'text-marinho'],
        ['Taxa de economia', $economia === null ? 'Sem entradas' : number_format($economia, 1, ',', '.').'%', $economia < 0 ? 'text-red-600' : 'text-marinho'],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Relatório de {{ mb_strtolower($titulo) }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $situacao }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @unless ($vazio)
                <x-button variante="secundario" :href="route('relatorios.exportar', [$mes->format('Y-m'), 'pdf'])"><x-icone nome="arrow-down-tray" /> PDF</x-button>
                <x-button variante="secundario" :href="route('relatorios.exportar', [$mes->format('Y-m'), 'excel'])"><x-icone nome="arrow-down-tray" /> Excel</x-button>
            @endunless
            <x-button variante="secundario" :href="route('comparativo.show', ['mes' => $mes->format('Y-m')])"><x-icone nome="chart-bar" /> Comparar</x-button>
            <form method="GET" x-data x-on:change="$el.requestSubmit()" class="flex items-center gap-1">
                <x-botao-icone icone="chevron-left" titulo="Mês anterior" :href="route('relatorios.show', ['mes' => $mes->copy()->subMonth()->format('Y-m')])" />
                <x-text-input type="month" name="mes" :value="$mes->format('Y-m')" aria-label="Mês" class="bg-white" />
                <x-botao-icone icone="chevron-right" titulo="Próximo mês" :href="route('relatorios.show', ['mes' => $mes->copy()->addMonth()->format('Y-m')])" />
            </form>
        </div>
    </x-slot>

    @if ($desatualizado || ($podeFechar && ! $fechado && ! $vazio))
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">
            <p>{{ $desatualizado ? 'Algo mudou nos lançamentos ou categorias depois do fechamento. Os números abaixo são os do fechamento.' : 'Este mês já terminou. Feche para guardar o relatório como está.' }}</p>
            <form method="POST" action="{{ route('relatorios.fechar', $mes->format('Y-m')) }}">
                @csrf
                <x-button variante="secundario"><x-icone :nome="$desatualizado ? 'arrow-path' : 'lock-closed'" /> {{ $desatualizado ? 'Atualizar relatório' : 'Fechar mês' }}</x-button>
            </form>
        </div>
    @endif

    @if ($vazio)
        <x-card class="py-12 text-center text-sm text-slate-500">
            <p>Nenhum ganho ou gasto neste mês.</p>
            <x-button :href="route('lancamentos.create')" class="mt-4"><x-icone nome="plus" /> Novo lançamento</x-button>
        </x-card>
    @else
        <dl class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            @foreach ($indicadores as [$rotulo, $valor, $cor])
                <x-card>
                    <dt class="text-sm text-slate-500">{{ $rotulo }}</dt>
                    <dd class="mt-1 text-lg font-semibold sm:text-2xl {{ $cor }}">{{ $valor }}</dd>
                </x-card>
            @endforeach
        </dl>

        <h2 class="mb-3 mt-8 text-lg font-semibold text-gray-800">Movimentações</h2>
        <x-tabela>
            <x-slot name="cabecalho">
                <x-th class="hidden sm:table-cell">Data</x-th>
                <x-th class="max-sm:px-2">Tipo</x-th>
                <x-th class="max-sm:px-2">Descrição</x-th>
                <x-th class="text-right max-sm:px-2">Valor</x-th>
                <x-th class="max-sm:px-2">Status</x-th>
            </x-slot>

            @foreach ($resumo['movimentacoes'] as $movimentacao)
                @php
                    $entrada = $movimentacao['tipo'] === TipoLancamento::Entrada->value;
                    $data = Carbon::parse($movimentacao['data'])->format('d/m/Y');
                @endphp
                <tr class="align-top hover:bg-slate-50 max-sm:text-xs">
                    <td class="hidden whitespace-nowrap px-4 py-3 tabular-nums text-gray-600 sm:table-cell">{{ $data }}</td>
                    <td class="px-2 py-3 text-gray-600 sm:px-4">{{ $movimentacao['categoria'] }}</td>
                    <td class="px-2 py-3 sm:px-4">
                        <span class="font-medium [overflow-wrap:anywhere]">{{ $movimentacao['descricao'] }}</span>
                        <span class="block text-slate-500 sm:hidden">{{ $data }}</span>
                    </td>
                    <td class="whitespace-nowrap px-2 py-3 text-right font-semibold tabular-nums sm:px-4 {{ $entrada ? 'text-emerald-600' : 'text-red-600' }}">{{ Dinheiro::formatar($movimentacao['valor']) }}</td>
                    <td class="px-2 py-3 sm:px-4">
                        <span class="inline-block rounded-full px-2 py-0.5 text-xs font-medium {{ $entrada ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">{{ TipoLancamento::from($movimentacao['tipo'])->rotulo() }}</span>
                    </td>
                </tr>
            @endforeach
        </x-tabela>

        <p class="mt-3 text-xs text-slate-500">Transferências entre contas não entram no relatório.</p>
    @endif
</x-app-layout>
