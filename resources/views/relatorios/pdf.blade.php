@use('App\Enums\TipoLancamento')
@use('App\Support\Dinheiro')
@use('Illuminate\Support\Carbon')

{{-- O DomPDF não suporta flex nem grid: o layout é feito com tabelas. --}}
@php
    $economia = $resumo['taxa_economia'];
    $indicadores = [
        ['Total de entradas', Dinheiro::formatar($resumo['total_entradas']), 'text-emerald-700'],
        ['Total de saídas', Dinheiro::formatar($resumo['total_saidas']), 'text-red-600'],
        ['Saldo', Dinheiro::formatar($resumo['saldo']), $resumo['saldo'] < 0 ? 'text-red-600' : 'text-marinho'],
        ['Taxa de economia', $economia === null ? 'Sem entradas' : number_format($economia, 1, ',', '.').'%', $economia < 0 ? 'text-red-600' : 'text-marinho'],
    ];
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
    <head>
        <meta charset="utf-8">
        <title>Relatório de {{ $mes->translatedFormat('F \d\e Y') }}</title>
        <style>{!! Vite::content('resources/css/pdf.css') !!}</style>
    </head>
    <body class="font-sans text-[11px] leading-normal text-slate-700">
        <table class="w-full border-collapse bg-marinho text-amber-50">
            <tr>
                <td class="px-4 py-3">
                    <div class="text-lg font-bold">Relatório de {{ $mes->translatedFormat('F \d\e Y') }}</div>
                    <div>{{ $situacao }}</div>
                </td>
                <td class="px-4 py-3 text-right align-top">{{ config('app.name') }}</td>
            </tr>
        </table>

        <table class="mt-4 w-full border-collapse">
            <tr>
                @foreach ($indicadores as [$rotulo, $valor, $cor])
                    <td class="w-1/4 border border-solid border-slate-200 px-3 py-2">
                        <div class="text-[10px] text-slate-500">{{ $rotulo }}</div>
                        <div class="text-sm font-bold {{ $cor }}">{{ $valor }}</div>
                    </td>
                @endforeach
            </tr>
        </table>

        <div class="mb-1 mt-5 text-sm font-bold text-marinho">Movimentações</div>
        <table class="w-full border-collapse">
            <thead>
                <tr class="bg-marinho text-amber-50">
                    <th class="px-2 py-1 text-left">Data</th>
                    <th class="px-2 py-1 text-left">Tipo</th>
                    <th class="px-2 py-1 text-left">Descrição</th>
                    <th class="px-2 py-1 text-right">Valor</th>
                    <th class="px-2 py-1 text-left">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($resumo['movimentacoes'] as $movimentacao)
                    @php $cor = $movimentacao['tipo'] === TipoLancamento::Entrada->value ? 'text-emerald-700' : 'text-red-600'; @endphp
                    <tr>
                        <td class="border-0 border-b border-solid border-slate-200 px-2 py-1 align-top">{{ Carbon::parse($movimentacao['data'])->format('d/m/Y') }}</td>
                        <td class="border-0 border-b border-solid border-slate-200 px-2 py-1 align-top">{{ $movimentacao['categoria'] }}</td>
                        <td class="border-0 border-b border-solid border-slate-200 px-2 py-1 align-top">{{ $movimentacao['descricao'] }}</td>
                        <td class="whitespace-nowrap border-0 border-b border-solid border-slate-200 px-2 py-1 text-right align-top font-bold {{ $cor }}">{{ Dinheiro::formatar($movimentacao['valor']) }}</td>
                        <td class="border-0 border-b border-solid border-slate-200 px-2 py-1 align-top {{ $cor }}">{{ TipoLancamento::from($movimentacao['tipo'])->rotulo() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p class="mt-3 text-[9px] text-slate-500">Transferências entre contas não entram no relatório. Gerado em {{ now()->format('d/m/Y H:i') }}.</p>
    </body>
</html>
