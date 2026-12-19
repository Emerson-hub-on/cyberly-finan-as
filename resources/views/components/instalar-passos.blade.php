{{-- O iPhone não deixa o site instalar sozinho: só dá para mostrar o caminho. --}}
<x-modal name="instalar-iphone" max-width="sm" focusable>
    <div class="p-6">
        <h2 class="text-lg font-semibold text-gray-800">Instalar no iPhone</h2>

        <ol class="mt-4 space-y-4 text-sm text-slate-600">
            <li class="flex gap-3">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-marinho text-xs font-semibold text-amber-50">1</span>
                <span class="pt-1">Toque em <strong class="text-gray-800">Compartilhar</strong> <x-icone nome="arrow-up-on-square" class="inline h-5 w-5 align-text-bottom text-marinho-destaque" /> na barra do navegador. Se não aparecer, toque antes nos três pontinhos (•••).</span>
            </li>
            <li class="flex gap-3">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-marinho text-xs font-semibold text-amber-50">2</span>
                <span class="pt-1">Role a lista para baixo e toque em <strong class="text-gray-800">Adicionar à Tela de Início</strong>. Se não estiver na lista, toque em "Ver mais" ou "Editar ações".</span>
            </li>
            <li class="flex gap-3">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-marinho text-xs font-semibold text-amber-50">3</span>
                <span class="pt-1">Toque em <strong class="text-gray-800">Adicionar</strong>. O ícone Finanças aparece na tela do iPhone.</span>
            </li>
        </ol>

        <p class="mt-4 rounded-lg bg-slate-100 p-3 text-xs text-slate-600">Abriu pelo WhatsApp ou Instagram? Abra este endereço no Safari primeiro.</p>

        <x-button type="button" class="mt-6 w-full" x-on:click="$dispatch('close')">Entendi</x-button>
    </div>
</x-modal>
