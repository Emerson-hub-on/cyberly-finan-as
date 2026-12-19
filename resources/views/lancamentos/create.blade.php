@use('Illuminate\Support\Carbon')

<x-app-layout>
    <div class="mx-auto max-w-2xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold text-gray-800">{{ $nota ? 'Conferir compra' : 'Novo lançamento' }}</h1>
            <x-button variante="secundario" :href="route('nfce.create')"><x-icone nome="qr-code" /> {{ $nota ? 'Ler outra nota' : 'Ler nota fiscal' }}</x-button>
        </div>

        @if ($nota && $nota['completa'])
            <p class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-900 ring-1 ring-emerald-200">Nota nº {{ $nota['numero'] }} lida. Confira os dados, escolha a categoria e salve.</p>
        @elseif ($nota)
            <div class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">
                <p>A SEFAZ ({{ $nota['uf'] }}) não entregou os dados da nota nº {{ $nota['numero'] }}, de {{ Carbon::createFromFormat('!Y-m', $nota['mes'])->translatedFormat('F \d\e Y') }}. Complete os campos que faltam e salve.</p>
                <a href="{{ $nota['endereco'] }}" target="_blank" rel="noopener noreferrer" class="flex min-h-11 items-center font-semibold underline">Ver a nota no site da SEFAZ</a>
            </div>
        @endif

        @include('lancamentos._form')

        @if ($nota)
            <x-itens-da-nota :itens="$nota['itens']" :pago="$nota['valor']" />
        @endif
    </div>
</x-app-layout>
