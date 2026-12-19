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
    $niveis = ['atencao' => ['Atenção', 'text-red-700'], 'alerta' => ['Alerta', 'text-amber-700'], 'dica' => ['Dica', 'text-blue-700']];
    $variacao = fn (?float $percentual, string $valor) => match (true) {
        $percentual === null => [Dinheiro::paraCentavos($valor) > 0 ? 'novo' : '', 'text-slate-500'],
        $percentual == 0 => ['igual', 'text-slate-500'],
        $percentual > 0 => ['subiu '.number_format($percentual, 0, ',', '.').'%', 'text-red-600'],
        default => ['caiu '.number_format(-$percentual, 0, ',', '.').'%', 'text-emerald-700'],
    };
    $media = $resumo['meses_na_media'] === 1 ? 'Média (1 mês)' : "Média ({$resumo['meses_na_media']} meses)";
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

        <div class="mb-1 mt-5 text-sm font-bold text-marinho">O que ajustar</div>
        <table class="w-full border-collapse">
            @forelse ($resumo['sugestoes'] as $sugestao)
                <tr>
                    <td class="w-16 py-1 align-top font-bold {{ $niveis[$sugestao['nivel']][1] }}">{{ $niveis[$sugestao['nivel']][0] }}</td>
                    <td class="py-1 align-top"><span class="font-bold">{{ $sugestao['titulo'] }}.</span> {{ str_replace('R$ ', "R$\u{00A0}", $sugestao['texto']) }}</td>
                </tr>
            @empty
                <tr><td class="py-1">Nenhum ponto de atenção neste mês.</td></tr>
            @endforelse
        </table>

        @if ($rosca)
            <div class="[page-break-inside:avoid]">
                <div class="mb-1 mt-5 text-sm font-bold text-marinho">Para onde o dinheiro foi</div>
                <table class="w-full border-collapse">
                    <tr>
                        <td class="w-48 align-middle"><img src="{{ $rosca }}" width="160" height="160" alt=""></td>
                        <td class="align-middle">
                            <table class="w-full border-collapse">
                                @foreach ($fatias as $fatia)
                                    <tr>
                                        <td class="w-5 py-1"><div class="h-3 w-3 {{ $fatia['classe'] }}"></div></td>
                                        <td class="py-1">{{ $fatia['nome'] }}</td>
                                        <td class="py-1 text-right font-bold">{{ Dinheiro::formatar($fatia['valor']) }}</td>
                                        <td class="w-16 py-1 text-right text-slate-500">{{ number_format($fatia['percentual'], 1, ',', '.') }}%</td>
                                    </tr>
                                @endforeach
                            </table>
                        </td>
                    </tr>
                </table>
            </div>
        @endif

        <div class="[page-break-inside:avoid]">
            <div class="mb-1 mt-5 text-sm font-bold text-marinho">Saldo do mês, dia a dia</div>
            <img src="{{ $linha }}" width="700" height="220" alt="">
        </div>

        @if ($resumo['maiores_gastos'])
            <div class="[page-break-inside:avoid]">
                <div class="mb-1 mt-5 text-sm font-bold text-marinho">Os {{ count($resumo['maiores_gastos']) }} maiores gastos</div>
                <table class="w-full border-collapse">
                    <tr class="bg-marinho text-amber-50">
                        <th class="px-2 py-1 text-left">Data</th><th class="px-2 py-1 text-left">Descrição</th><th class="px-2 py-1 text-left">Categoria</th><th class="px-2 py-1 text-right">Valor</th>
                    </tr>
                    @foreach ($resumo['maiores_gastos'] as $gasto)
                        <tr>
                            <td class="border-0 border-b border-solid border-slate-200 px-2 py-1">{{ Carbon::parse($gasto['data'])->format('d/m/Y') }}</td>
                            <td class="border-0 border-b border-solid border-slate-200 px-2 py-1">{{ $gasto['descricao'] }}</td>
                            <td class="border-0 border-b border-solid border-slate-200 px-2 py-1">{{ $gasto['categoria'] }}</td>
                            <td class="whitespace-nowrap border-0 border-b border-solid border-slate-200 px-2 py-1 text-right font-bold">{{ Dinheiro::formatar($gasto['valor']) }}</td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @endif

        @if ($resumo['categorias'])
            <div class="mb-1 mt-5 text-sm font-bold text-marinho">Comparação por categoria</div>
            <table class="w-full border-collapse">
                <thead>
                    <tr class="bg-marinho text-amber-50">
                        <th class="px-2 py-1 text-left">Categoria</th>
                        <th class="px-2 py-1 text-right">Este mês</th>
                        <th class="px-2 py-1 text-right">Mês anterior</th>
                        @if ($resumo['meses_na_media'])
                            <th class="px-2 py-1 text-right">{{ $media }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($resumo['categorias'] as $categoria)
                        <tr>
                            <td class="border-0 border-b border-solid border-slate-200 px-2 py-1 align-top">{{ $categoria['nome'] }}</td>
                            <td class="border-0 border-b border-solid border-slate-200 px-2 py-1 text-right align-top font-bold">{{ Dinheiro::formatar($categoria['valor']) }}</td>
                            @foreach ($resumo['meses_na_media'] ? ['mes_anterior' => 'variacao_anterior', 'media' => 'variacao_media'] : ['mes_anterior' => 'variacao_anterior'] as $base => $comparacao)
                                <td class="border-0 border-b border-solid border-slate-200 px-2 py-1 text-right align-top">
                                    {{ Dinheiro::formatar($categoria[$base]) }}
                                    <div class="text-[9px] {{ $variacao($categoria[$comparacao], $categoria['valor'])[1] }}">{{ $variacao($categoria[$comparacao], $categoria['valor'])[0] }}</div>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <p class="mt-3 text-[9px] text-slate-500">Transferências entre contas não entram no relatório. Gerado em {{ now()->format('d/m/Y H:i') }}.</p>
    </body>
</html>
