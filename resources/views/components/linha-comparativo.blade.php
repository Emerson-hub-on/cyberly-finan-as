@use('App\Support\Dinheiro')
@props(['linha', 'subirEhBom' => true])

{{-- O sinal e o texto repetem o sentido, para não depender só da cor. --}}
@php
    $centavos = Dinheiro::paraCentavos($linha['diferenca']);
    $cor = match (true) {
        $centavos === 0 => 'text-slate-500',
        ($centavos > 0) === $subirEhBom => 'text-emerald-700',
        default => 'text-red-600',
    };
    $detalhe = match (true) {
        $centavos === 0 => null,
        $linha['percentual'] !== null => ($centavos > 0 ? 'subiu ' : 'caiu ').number_format(abs($linha['percentual']), 0, ',', '.').'%',
        default => $centavos > 0 ? 'subiu' : 'caiu',
    };
@endphp

<tr class="align-top sm:align-middle hover:bg-slate-50 max-sm:text-xs max-sm:tracking-tight">
    <td class="px-1.5 py-3 font-medium sm:px-4">{{ $slot }}</td>
    <td class="whitespace-nowrap px-1.5 py-3 text-right tabular-nums text-gray-600 sm:px-4">{{ Dinheiro::formatar($linha['base']) }}</td>
    <td class="whitespace-nowrap px-1.5 py-3 text-right font-semibold tabular-nums sm:px-4">{{ Dinheiro::formatar($linha['atual']) }}</td>
    <td class="whitespace-nowrap px-1.5 py-3 text-right tabular-nums sm:px-4 {{ $cor }}">
        <span class="font-semibold">{{ $centavos === 0 ? 'igual' : ($centavos > 0 ? '+' : '').Dinheiro::formatar($linha['diferenca']) }}</span>
        @if ($detalhe)
            <span class="block text-xs">{{ $detalhe }}</span>
        @endif
    </td>
</tr>
