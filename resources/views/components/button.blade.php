@props(['variante' => 'primario', 'href' => null])

@php
    $classes = 'inline-flex items-center justify-center gap-2 rounded-xl min-h-11 md:min-h-0 px-4 py-2 text-sm font-semibold whitespace-nowrap transition focus:outline-none focus:ring-2 focus:ring-marinho/40 disabled:opacity-60 disabled:cursor-not-allowed '.[
        'primario' => 'bg-marinho text-amber-50 shadow-sm hover:bg-marinho-claro',
        'secundario' => 'bg-white border border-slate-200 text-slate-700 hover:border-marinho/40 hover:text-marinho',
        'perigo' => 'bg-red-600 text-white shadow-sm hover:bg-red-500',
    ][$variante];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $classes]) }}>{{ $slot }}</button>
@endif
