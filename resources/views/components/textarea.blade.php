@props(['nome', 'rotulo', 'valor' => null])

<div>
    <x-input-label :for="$nome">
        {{ $rotulo }}
        <span class="font-normal normal-case tracking-normal text-slate-400">(opcional)</span>
    </x-input-label>
    <textarea id="{{ $nome }}" name="{{ $nome }}" rows="2" {{ $attributes->merge(['class' => 'mt-1.5 block w-full rounded-xl border-slate-200 bg-slate-50 px-3 py-2 text-base md:text-sm text-slate-800 hover:border-slate-300 focus:bg-white focus:border-marinho/40 focus:ring-2 focus:ring-marinho/30 transition']) }}>{{ old($nome, $valor) }}</textarea>
    <x-input-error :messages="$errors->get($nome)" class="mt-1" />
</div>
