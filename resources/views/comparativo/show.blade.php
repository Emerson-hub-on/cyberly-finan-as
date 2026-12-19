@use('App\Models\Categoria')
@use('App\Support\Dinheiro')
@use('Illuminate\Support\Carbon')

@php
    $nome = fn (Carbon $data) => ucfirst($data->translatedFormat('M/Y'));
    $emAndamento = collect([$mes, $base])->first(fn (Carbon $data) => $data->isCurrentMonth());
@endphp

<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-bold text-gray-800">Comparativo mensal</h1>
        <form method="GET" x-data x-on:change="$el.requestSubmit()" class="grid w-full gap-3 sm:w-auto sm:grid-cols-2">
            <x-input nome="base" rotulo="Comparar" type="month" :valor="$base->format('Y-m')" class="min-w-0 bg-white" required />
            <x-input nome="mes" rotulo="Com" type="month" :valor="$mes->format('Y-m')" class="min-w-0 bg-white" required />
        </form>
    </x-slot>

    @if ($emAndamento)
        <p class="mb-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">{{ ucfirst($emAndamento->translatedFormat('F')) }} ainda está em andamento, então os números vão mudar até o fim do mês.</p>
    @endif

    <h2 class="mb-3 text-lg font-semibold text-gray-800">Totais</h2>
    <x-tabela>
        <x-slot name="cabecalho">
            <x-th class="max-sm:px-1.5"><span class="sr-only">Total</span></x-th>
            <x-th class="text-right max-sm:px-1.5">{{ $nome($base) }}</x-th>
            <x-th class="text-right max-sm:px-1.5">{{ $nome($mes) }}</x-th>
            <x-th class="text-right max-sm:px-1.5">Diferença</x-th>
        </x-slot>

        <x-linha-comparativo :linha="$totais['entradas']">Entradas</x-linha-comparativo>
        <x-linha-comparativo :linha="$totais['saidas']" :subir-eh-bom="false">Saídas</x-linha-comparativo>
        <x-linha-comparativo :linha="$totais['saldo']">Saldo</x-linha-comparativo>
    </x-tabela>

    @foreach (['saida' => 'Saídas por categoria', 'entrada' => 'Entradas por categoria'] as $tipo => $titulo)
        @if ($categorias[$tipo])
            <h2 class="mb-3 mt-8 text-lg font-semibold text-gray-800">{{ $titulo }}</h2>
            <x-tabela>
                <x-slot name="cabecalho">
                    <x-th class="max-sm:px-1.5">Categoria</x-th>
                    <x-th class="text-right max-sm:px-1.5">{{ $nome($base) }}</x-th>
                    <x-th class="text-right max-sm:px-1.5">{{ $nome($mes) }}</x-th>
                    <x-th class="text-right max-sm:px-1.5">Diferença</x-th>
                </x-slot>

                @foreach ($categorias[$tipo] as $categoria)
                    <x-linha-comparativo :linha="$categoria" :subir-eh-bom="$tipo === 'entrada'">
                        <span class="flex items-center gap-3">
                            <span class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-lg sm:flex {{ Categoria::classesDaCor($categoria['cor']) }}"><x-icone :nome="$categoria['icone']" /></span>
                            {{ $categoria['nome'] }}
                        </span>
                    </x-linha-comparativo>
                @endforeach
            </x-tabela>
        @endif
    @endforeach

    <h2 class="mb-3 mt-8 text-lg font-semibold text-gray-800">Últimos {{ count($ultimos) }} meses</h2>
    <x-tabela>
        <x-slot name="cabecalho">
            <x-th class="max-sm:px-1.5">Mês</x-th>
            <x-th class="text-right max-sm:px-1.5">Entradas</x-th>
            <x-th class="text-right max-sm:px-1.5">Saídas</x-th>
            <x-th class="text-right max-sm:px-1.5">Saldo</x-th>
        </x-slot>

        @foreach ($ultimos as $ultimo)
            <tr class="hover:bg-slate-50 max-sm:text-xs max-sm:tracking-tight">
                <td class="whitespace-nowrap px-1.5 sm:px-4"><a href="{{ route('relatorios.show', ['mes' => $ultimo['mes']]) }}" class="flex min-h-11 items-center font-medium text-marinho-destaque hover:underline">{{ $nome(Carbon::createFromFormat('!Y-m', $ultimo['mes'])) }}</a></td>
                <td class="whitespace-nowrap px-1.5 text-right tabular-nums text-emerald-600 sm:px-4">{{ Dinheiro::formatar($ultimo['entradas']) }}</td>
                <td class="whitespace-nowrap px-1.5 text-right tabular-nums text-red-600 sm:px-4">{{ Dinheiro::formatar($ultimo['saidas']) }}</td>
                <td @class(['whitespace-nowrap px-1.5 text-right font-semibold tabular-nums sm:px-4', 'text-red-600' => $ultimo['saldo'] < 0])>{{ Dinheiro::formatar($ultimo['saldo']) }}</td>
            </tr>
        @endforeach
    </x-tabela>

    <p class="mt-3 text-xs text-slate-500">Usa os lançamentos como estão agora. Transferências entre contas não entram, e subcategorias somam na categoria principal.</p>
</x-app-layout>
