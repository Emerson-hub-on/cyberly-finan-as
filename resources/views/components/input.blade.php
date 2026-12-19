@props(['nome', 'rotulo', 'valor' => null, 'opcional' => false])

<div>
    <x-input-label :for="$nome">
        {{ $rotulo }}
        @if ($opcional)
            <span class="font-normal normal-case tracking-normal text-slate-400">(opcional)</span>
        @endif
    </x-input-label>
    <x-text-input :id="$nome" :name="$nome" :value="$attributes->get('type') === 'password' ? null : old($nome, $valor)" {{ $attributes->merge(['type' => 'text', 'class' => 'mt-1.5 block w-full']) }} />
    <x-input-error :messages="$errors->get($nome)" class="mt-1" />
</div>
