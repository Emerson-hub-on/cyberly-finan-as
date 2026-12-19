@use('App\Enums\TipoLancamento')
@use('App\Models\Categoria')
@use('App\Support\Dinheiro')
@use('App\Support\FatiasDeGasto')
@use('Illuminate\Support\Carbon')

@php
    $titulo = ucfirst($mes->translatedFormat('F \d\e Y'));
    $vazio = $resumo['evolucao'] === [];

    $fatias = FatiasDeGasto::calcular($resumo['categorias']);

    $economia = $resumo['taxa_economia'];
    $indicadores = [
        ['Total de entradas', Dinheiro::formatar($resumo['total_entradas']), 'text-emerald-600'],
        ['Total de saídas', Dinheiro::formatar($resumo['total_saidas']), 'text-red-600'],
        ['Saldo', Dinheiro::formatar($resumo['saldo']), $resumo['saldo'] < 0 ? 'text-red-600' : 'text-marinho'],
        ['Taxa de economia', $economia === null ? 'Sem entradas' : number_format($economia, 1, ',', '.').'%', $economia < 0 ? 'text-red-600' : 'text-marinho'],
    ];
    $niveis = [
        'atencao' => ['exclamation-triangle', 'bg-red-50 text-red-700', 'Atenção'],
        'alerta' => ['exclamation-circle', 'bg-amber-50 text-amber-700', 'Alerta'],
        'dica' => ['light-bulb', 'bg-blue-50 text-blue-700', 'Dica'],
    ];
    $media = match ($resumo['meses_na_media']) {
        0 => null,
        1 => 'Média (1 mês)',
        default => "Média ({$resumo['meses_na_media']} meses)",
    };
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

        <x-card titulo="O que ajustar" class="mt-6">
            <ul class="space-y-4 text-sm">
                @forelse ($resumo['sugestoes'] as $sugestao)
                    @php [$icone, $cor, $rotulo] = $niveis[$sugestao['nivel']]; @endphp
                    <li class="flex gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $cor }}"><x-icone :nome="$icone" /></span>
                        <div>
                            <p class="font-semibold text-gray-800"><span class="sr-only">{{ $rotulo }}:</span> {{ $sugestao['titulo'] }}</p>
                            <p class="mt-0.5 text-slate-600">{{ str_replace('R$ ', "R$\u{00A0}", $sugestao['texto']) }}</p>
                        </div>
                    </li>
                @empty
                    <li class="text-slate-500">Nenhum ponto de atenção neste mês.</li>
                @endforelse
            </ul>
        </x-card>

        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <x-card titulo="Para onde o dinheiro foi">
                @if ($fatias->isEmpty())
                    <p class="text-sm text-slate-500">Nenhum gasto neste mês.</p>
                @else
                    <div class="flex flex-col items-center gap-6 sm:flex-row lg:flex-col">
                        <div class="relative h-48 w-48 shrink-0" x-data="grafico('rosca', @js($fatias->values()))">
                            <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
                                <span class="text-xs text-slate-500">Total gasto</span>
                                <span class="text-sm font-semibold text-gray-800">{{ Dinheiro::formatar($resumo['total_saidas']) }}</span>
                            </div>
                            <canvas x-ref="canvas" role="img" aria-label="Gráfico de rosca com o gasto por categoria. Os valores estão na lista ao lado." class="relative max-h-full max-w-full"></canvas>
                        </div>
                        <ul class="w-full min-w-0 space-y-2 text-sm">
                            @foreach ($fatias as $fatia)
                                <li class="flex items-center gap-2">
                                    <span class="h-3 w-3 shrink-0 rounded-sm {{ $fatia['classe'] }}"></span>
                                    <span class="min-w-0 flex-1 truncate" title="{{ $fatia['nome'] }}">{{ $fatia['nome'] }}</span>
                                    <span class="whitespace-nowrap font-medium">{{ Dinheiro::formatar($fatia['valor']) }}</span>
                                    <span class="w-12 text-right tabular-nums text-slate-500">{{ number_format($fatia['percentual'], 1, ',', '.') }}%</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </x-card>

            <x-card titulo="Os 5 maiores gastos">
                <ol class="divide-y divide-gray-100 text-sm">
                    @forelse ($resumo['maiores_gastos'] as $gasto)
                        <li class="flex items-center justify-between gap-3 py-2.5">
                            <div class="min-w-0">
                                <p class="truncate font-medium">{{ $gasto['descricao'] }}</p>
                                <p class="truncate text-xs text-slate-500">{{ Carbon::parse($gasto['data'])->format('d/m/Y') }} · {{ $gasto['categoria'] }}</p>
                            </div>
                            <span class="whitespace-nowrap font-semibold">{{ Dinheiro::formatar($gasto['valor']) }}</span>
                        </li>
                    @empty
                        <li class="py-2.5 text-slate-500">Nenhum gasto neste mês.</li>
                    @endforelse
                </ol>
            </x-card>
        </div>

        <x-card titulo="Saldo do mês, dia a dia" class="mt-6">
            <p class="-mt-3 mb-4 text-xs text-slate-500">Entradas menos saídas, acumuladas desde o dia 1.</p>
            <div class="relative h-64" x-data="grafico('linha', @js($resumo['evolucao']))">
                <canvas x-ref="canvas" role="img" aria-label="Gráfico de linha com o saldo acumulado de cada dia. Os valores estão na tabela abaixo." class="max-h-full max-w-full"></canvas>
            </div>
            <details class="mt-4 text-sm">
                <summary class="cursor-pointer font-medium text-marinho-destaque">Ver valores em tabela</summary>
                <table class="mt-3 w-full max-w-sm">
                    <thead class="bg-marinho text-left text-xs uppercase tracking-wide text-amber-50"><tr><x-th>Dia</x-th><x-th class="text-right">Saldo acumulado</x-th></tr></thead>
                    <tbody class="divide-y divide-gray-100 tabular-nums">
                        @foreach ($resumo['evolucao'] as $ponto)
                            <tr><td class="px-4 py-1.5">{{ Carbon::parse($ponto['dia'])->format('d/m/Y') }}</td><td class="px-4 py-1.5 text-right">{{ Dinheiro::formatar($ponto['saldo']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        </x-card>

        @if ($resumo['categorias'])
            <h2 class="mb-3 mt-8 text-lg font-semibold text-gray-800">Comparação por categoria</h2>
            <x-tabela>
                <x-slot name="cabecalho">
                    <x-th>Categoria</x-th>
                    <x-th class="text-right">Este mês</x-th>
                    <x-th class="hidden text-right sm:table-cell">Mês anterior</x-th>
                    @if ($media)
                        <x-th class="text-right">{{ $media }}</x-th>
                    @endif
                </x-slot>

                @foreach ($resumo['categorias'] as $categoria)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <span class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-lg sm:flex {{ Categoria::classesDaCor($categoria['cor']) }}"><x-icone :nome="$categoria['icone']" /></span>
                                <span class="font-medium">{{ $categoria['nome'] }}</span>
                            </div>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right align-top font-semibold tabular-nums">{{ Dinheiro::formatar($categoria['valor']) }}</td>
                        <td class="hidden whitespace-nowrap px-4 py-3 text-right align-top tabular-nums text-gray-600 sm:table-cell">
                            {{ Dinheiro::formatar($categoria['mes_anterior']) }}
                            <span class="block"><x-variacao :percentual="$categoria['variacao_anterior']" :valor="$categoria['valor']" /></span>
                        </td>
                        @if ($media)
                            <td class="whitespace-nowrap px-4 py-3 text-right align-top tabular-nums text-gray-600">
                                {{ Dinheiro::formatar($categoria['media']) }}
                                <span class="block"><x-variacao :percentual="$categoria['variacao_media']" :valor="$categoria['valor']" /></span>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </x-tabela>
            <p class="mt-3 text-xs text-slate-500">As setas mostram quanto o gasto deste mês subiu ou caiu. Transferências entre contas não entram no relatório.</p>
        @endif
    @endif
</x-app-layout>
