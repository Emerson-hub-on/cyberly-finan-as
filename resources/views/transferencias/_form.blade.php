@php
    $saida ??= null;
    $entrada ??= null;
@endphp

<form method="POST" action="{{ $saida ? route('transferencias.update', $id) : route('transferencias.store') }}">
    @csrf
    @if ($saida)
        @method('PUT')
    @endif

    <x-card class="space-y-5">
        <div class="grid gap-5 sm:grid-cols-2">
            @foreach ([['conta_origem_id', 'Sai de', $saida?->conta_id], ['conta_destino_id', 'Entra em', $entrada?->conta_id]] as [$nome, $rotulo, $atual])
                <x-select :nome="$nome" :rotulo="$rotulo" required>
                    <option value="">Selecione</option>
                    @foreach ($contas as $conta)
                        <option value="{{ $conta->id }}" @selected(old($nome, $atual) == $conta->id)>{{ $conta->nome }}</option>
                    @endforeach
                </x-select>
            @endforeach
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-input-valor nome="valor" rotulo="Valor" :valor="$saida?->valor" required />
            <x-input nome="data" rotulo="Data" type="date" :valor="($saida?->data ?? today())->format('Y-m-d')" required />
        </div>
        <x-input nome="descricao" rotulo="Descrição" opcional :valor="$saida?->descricao" maxlength="255" placeholder="Ex.: pagamento da fatura" />
        <x-textarea nome="observacao" rotulo="Observação" :valor="$saida?->observacao" maxlength="2000" />

        <div class="flex gap-3 border-t border-slate-100 pt-5 *:flex-1 sm:justify-end sm:*:flex-none">
            <x-button variante="secundario" :href="route('contas.index')">Cancelar</x-button>
            <x-button>Salvar</x-button>
        </div>
    </x-card>
</form>
