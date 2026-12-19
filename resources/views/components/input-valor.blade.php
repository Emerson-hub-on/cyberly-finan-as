@props(['nome', 'rotulo', 'valor' => null, 'negativo' => false])

<div x-data>
    <x-input-label :for="$nome">{{ $rotulo }}</x-input-label>
    <div class="relative mt-1.5">
        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-base text-slate-400 md:text-sm">R$</span>
        <x-text-input :id="$nome" :name="$nome" type="text" autocomplete="off" placeholder="0,00"
            :inputmode="$negativo ? 'text' : 'numeric'"
            :value="\App\Support\Dinheiro::paraCampo(old($nome, $valor))"
            x-on:input="$el.value = $reais($el.value, {{ $negativo ? 'true' : 'false' }})"
            {{ $attributes->merge(['class' => 'block w-full pl-10 font-semibold']) }} />
    </div>
    <x-input-error :messages="$errors->get($nome)" class="mt-1" />
</div>
