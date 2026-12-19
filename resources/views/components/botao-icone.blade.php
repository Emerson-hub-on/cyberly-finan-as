@props(['icone', 'titulo', 'href' => null, 'perigo' => false])

@php
    $classes = 'inline-flex rounded-lg p-3 md:p-1.5 text-gray-500 transition hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-marinho/40 '.($perigo ? 'hover:text-red-600' : 'hover:text-marinho');
@endphp

@if ($href)
    <a href="{{ $href }}" title="{{ $titulo }}" aria-label="{{ $titulo }}" {{ $attributes->merge(['class' => $classes]) }}><x-icone :nome="$icone" /></a>
@else
    <button type="submit" title="{{ $titulo }}" aria-label="{{ $titulo }}" {{ $attributes->merge(['class' => $classes]) }}><x-icone :nome="$icone" /></button>
@endif
