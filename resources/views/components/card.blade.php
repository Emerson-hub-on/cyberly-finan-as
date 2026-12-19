@props(['titulo' => null])

<section {{ $attributes->merge(['class' => 'bg-white rounded-xl shadow-sm ring-1 ring-slate-200 p-4 sm:p-6']) }}>
    @if ($titulo)
        <h2 class="mb-4 text-base font-semibold text-gray-800">{{ $titulo }}</h2>
    @endif

    {{ $slot }}
</section>
