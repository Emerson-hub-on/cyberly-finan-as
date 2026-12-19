<x-app-layout>
    <div class="mx-auto max-w-2xl space-y-6">
        <h1 class="text-2xl font-bold text-gray-800">Editar lançamento</h1>
        @include('lancamentos._form')

        <x-itens-da-nota :itens="$lancamento->itens" :pago="$lancamento->valor" />

        @if ($lancamento->comprovantes->isNotEmpty())
            <x-card titulo="Comprovantes anexados">
                <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                    @foreach ($lancamento->comprovantes as $comprovante)
                        <li class="overflow-hidden rounded-xl ring-1 ring-slate-200">
                            <a href="{{ route('comprovantes.show', $comprovante) }}" target="_blank" class="block">
                                @if (str_starts_with($comprovante->mime, 'image/'))
                                    <img src="{{ route('comprovantes.show', $comprovante) }}" alt="Prévia de {{ $comprovante->nome_original }}" loading="lazy" class="h-32 w-full object-cover">
                                @else
                                    <span class="flex h-32 items-center justify-center bg-slate-100 text-slate-500"><x-icone nome="document-text" class="h-10 w-10" /></span>
                                @endif
                            </a>
                            <div class="flex items-center gap-1 px-2 py-1.5">
                                <span class="min-w-0 flex-1 truncate text-xs text-slate-600" title="{{ $comprovante->nome_original }}">{{ $comprovante->nome_original }}</span>
                                <x-botao-icone icone="arrow-down-tray" titulo="Baixar" :href="route('comprovantes.show', [$comprovante, 'baixar' => 1])" />
                                <x-form-excluir :action="route('comprovantes.destroy', $comprovante)" confirmacao="Remover este comprovante?" titulo="Remover" />
                            </div>
                        </li>
                    @endforeach
                </ul>
            </x-card>
        @endif
    </div>
</x-app-layout>
