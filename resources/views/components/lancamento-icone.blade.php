@props(['lancamento'])

@php
    $transferencia = $lancamento->ehTransferencia();
    $cor = $transferencia || ! $lancamento->categoria ? 'bg-slate-200 text-slate-700' : $lancamento->categoria->classesCor();
    $icone = $transferencia ? 'arrows-right-left' : ($lancamento->categoria?->icone ?? 'tag');
@endphp

<span {{ $attributes->merge(['class' => 'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg '.$cor]) }}><x-icone :nome="$icone" /></span>
