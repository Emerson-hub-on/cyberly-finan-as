{{-- Só aparece quando o aparelho permite instalar e o sistema ainda não está aberto como aplicativo. --}}
<button type="button" x-data x-cloak x-show="$store.instalar.disponivel" x-on:click="$store.instalar.acionar()" {{ $attributes->class('[&[x-cloak]]:hidden') }}>
    <x-icone nome="device-phone-mobile" />
    Instalar aplicativo
</button>
