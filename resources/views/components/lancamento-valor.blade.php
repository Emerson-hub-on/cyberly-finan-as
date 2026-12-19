@props(['lancamento'])

@php
    $entrada = $lancamento->tipo === \App\Enums\TipoLancamento::Entrada;
    $cor = $lancamento->ehTransferencia() ? 'text-slate-500' : ($entrada ? 'text-emerald-600' : 'text-red-600');
@endphp

<span {{ $attributes->merge(['class' => 'whitespace-nowrap font-semibold '.$cor]) }}>{{ $entrada ? '+' : '-' }} {{ \App\Support\Dinheiro::formatar($lancamento->valor) }}</span>
