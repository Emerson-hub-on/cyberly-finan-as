@props(['href', 'icone', 'ativo' => false])

<a href="{{ $href }}" @if ($ativo) aria-current="page" @endif
    {{ $attributes->class([
        'flex items-center gap-3 rounded-lg px-3 py-3 md:py-2.5 text-sm font-medium transition',
        'bg-amber-50/10 text-amber-50' => $ativo,
        'text-slate-300 hover:bg-amber-50/10 hover:text-amber-50' => ! $ativo,
    ]) }}>
    <x-icone :nome="$icone" />
    {{ $slot }}
</a>
