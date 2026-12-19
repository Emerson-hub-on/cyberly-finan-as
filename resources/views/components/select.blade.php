@props(['nome', 'rotulo' => null])

<div>
    @if ($rotulo)
        <x-input-label :for="$nome" class="mb-1.5">{{ $rotulo }}</x-input-label>
    @endif
    <select id="{{ $nome }}" name="{{ $nome }}" {{ $attributes->merge(['class' => 'block w-full rounded-xl border-slate-200 bg-slate-50 min-h-11 py-2 pl-3 pr-9 text-base md:min-h-0 md:text-sm text-slate-800 hover:border-slate-300 focus:bg-white focus:border-marinho/40 focus:ring-2 focus:ring-marinho/30 transition']) }}>
        {{ $slot }}
    </select>
    <x-input-error :messages="$errors->get($nome)" class="mt-1" />
</div>
