@props(['titulo', 'acoes'])

{{-- Cada ação: [rótulo, ícone, endereço, método (padrão GET), confirmação]. No computador, ícones lado a lado; no celular, três pontinhos. --}}
@php($acoes = array_map(fn (array $acao) => $acao + [3 => 'GET', 4 => null], $acoes))

<div x-data>
    <div class="hidden items-center justify-end md:flex">
        @foreach ($acoes as [$rotulo, $icone, $endereco, $metodo, $confirmacao])
            @if ($metodo === 'GET')
                <x-botao-icone :icone="$icone" :titulo="$rotulo" :href="$endereco" />
            @else
                <x-form-acao :action="$endereco" :metodo="$metodo" :confirmacao="$confirmacao">
                    <x-botao-icone :icone="$icone" :titulo="$rotulo" :perigo="$metodo === 'DELETE'" />
                </x-form-acao>
            @endif
        @endforeach
    </div>

    <button type="button" x-on:click="$refs.menu.showModal()" aria-haspopup="dialog" aria-label="Ações de {{ $titulo }}" class="flex h-11 w-11 items-center justify-center rounded-lg text-slate-500 active:bg-slate-100 md:hidden">
        <x-icone nome="ellipsis-vertical" class="h-6 w-6" />
    </button>

    <dialog x-ref="menu" aria-label="Ações de {{ $titulo }}" x-on:click="($event.target === $el || $event.target.closest('a')) && $el.close()"
        class="mx-auto mb-0 mt-auto w-full max-w-none rounded-t-2xl bg-white p-0 text-base text-slate-700 shadow-xl backdrop:bg-slate-900/50 sm:max-w-md md:hidden">
        <div class="px-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] pt-4">
            <p class="truncate px-3 pb-2 text-sm font-semibold text-slate-500">{{ $titulo }}</p>
            @foreach ($acoes as [$rotulo, $icone, $endereco, $metodo, $confirmacao])
                @php($classes = 'flex min-h-12 w-full items-center gap-3 rounded-lg px-3 font-medium active:bg-slate-100 '.($metodo === 'DELETE' ? 'text-red-600' : ''))
                @if ($metodo === 'GET')
                    <a href="{{ $endereco }}" class="{{ $classes }}"><x-icone :nome="$icone" /> {{ $rotulo }}</a>
                @else
                    <x-form-acao :action="$endereco" :metodo="$metodo" :confirmacao="$confirmacao">
                        <button class="{{ $classes }}"><x-icone :nome="$icone" /> {{ $rotulo }}</button>
                    </x-form-acao>
                @endif
            @endforeach
            <button type="button" x-on:click="$refs.menu.close()" class="mt-2 flex min-h-12 w-full items-center justify-center rounded-lg bg-slate-100 font-semibold">Cancelar</button>
        </div>
    </dialog>
</div>
