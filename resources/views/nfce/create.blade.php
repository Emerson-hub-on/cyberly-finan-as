<x-app-layout>
    <div class="mx-auto max-w-2xl">
        <h1 class="mb-2 text-2xl font-bold text-gray-800">Ler nota fiscal</h1>
        <p class="mb-6 text-sm text-slate-600">Aponte a câmera para o QR Code do cupom. Você confere tudo antes de salvar.</p>

        <form method="POST" action="{{ route('nfce.store') }}" x-data="leitorNota" x-ref="formulario" x-on:submit="enviando = true"
            x-on:pageshow.window="enviando = false" x-on:visibilitychange.document="document.hidden && fechar()">
            @csrf

            <x-card class="flex flex-col gap-5">
                <p x-show="erro" x-text="erro" x-cloak role="alert" class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200 [&[x-cloak]]:hidden"></p>

                <div x-show="camera" x-cloak class="space-y-3 [&[x-cloak]]:hidden">
                    <div class="relative mx-auto aspect-square w-full max-w-sm overflow-hidden rounded-xl bg-slate-900">
                        <video x-ref="video" playsinline muted class="h-full w-full object-cover"></video>
                        <div class="pointer-events-none absolute inset-8 rounded-2xl ring-4 ring-white/70"></div>
                    </div>
                    <p class="text-center text-sm text-slate-600">Deixe o QR Code inteiro dentro da moldura.</p>
                    <x-button type="button" variante="secundario" class="w-full" x-on:click="fechar()">Fechar câmera</x-button>
                </div>

                <div x-show="! camera" class="grid gap-3 sm:grid-cols-2">
                    <x-button type="button" x-on:click="abrir()" x-bind:disabled="enviando"><x-icone nome="qr-code" /> Abrir câmera</x-button>
                    <label class="inline-flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition focus-within:ring-2 focus-within:ring-marinho/40 hover:border-marinho/40 hover:text-marinho md:min-h-0">
                        <x-icone nome="paper-clip" /> Usar uma foto
                        <input type="file" accept="image/*" class="sr-only" x-on:change="lerFoto($event.target)" x-bind:disabled="enviando">
                    </label>
                </div>

                <div class="space-y-3 border-t border-slate-100 pt-5">
                    <div>
                        <x-input-label for="codigo">Ou digite a chave de acesso</x-input-label>
                        <x-text-input id="codigo" name="codigo" x-ref="codigo" type="text" :value="old('codigo')" required maxlength="2000" autocomplete="off" placeholder="44 números, perto do QR Code" class="mt-1.5 block w-full" />
                        <x-input-error :messages="$errors->get('codigo')" class="mt-1" />
                    </div>
                    <x-button class="w-full sm:w-auto" x-bind:disabled="enviando"><span x-text="enviando ? 'Buscando a nota…' : 'Buscar nota'">Buscar nota</span></x-button>
                </div>
            </x-card>
        </form>
    </div>
</x-app-layout>
