@use('App\Support\Dinheiro')
@props(['itens', 'pago' => null])

@php
    $soma = collect($itens)->sum(fn ($item) => Dinheiro::paraCentavos($item['valor']));
    $diferenca = $pago === null ? 0 : Dinheiro::paraCentavos($pago) - $soma;
@endphp

@if (count($itens))
    <details {{ $attributes->merge(['class' => 'rounded-xl bg-white shadow-sm ring-1 ring-slate-200']) }}>
        <summary class="min-h-11 cursor-pointer px-4 py-3 text-sm font-semibold text-gray-800 sm:px-6">Itens da nota ({{ count($itens) }})</summary>
        <ul class="divide-y divide-slate-100 border-t border-slate-100 px-4 text-sm sm:px-6">
            @foreach ($itens as $item)
                <li class="flex items-start justify-between gap-4 py-2.5">
                    <span class="min-w-0 break-words">
                        {{ $item['descricao'] }}
                        @if ($item['quantidade'] !== null)
                            <span class="block text-xs text-slate-500">{{ rtrim(rtrim(number_format((float) $item['quantidade'], 4, ',', '.'), '0'), ',') }} {{ $item['unidade'] }}</span>
                        @endif
                    </span>
                    <span class="whitespace-nowrap tabular-nums">{{ Dinheiro::formatar($item['valor']) }}</span>
                </li>
            @endforeach
            @if ($diferenca !== 0)
                <li class="flex justify-between gap-4 py-2.5 text-slate-600">
                    <span>{{ $diferenca < 0 ? 'Descontos' : 'Acréscimos' }}</span>
                    <span class="whitespace-nowrap tabular-nums">{{ Dinheiro::formatar(Dinheiro::deCentavos($diferenca)) }}</span>
                </li>
            @endif
        </ul>
    </details>
@endif
