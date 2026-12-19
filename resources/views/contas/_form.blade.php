@use('App\Enums\TipoConta')

@php($conta ??= null)

<form method="POST" action="{{ $conta ? route('contas.update', $conta) : route('contas.store') }}" x-data="{ tipo: @js(old('tipo', $conta?->tipo->value ?? 'corrente')) }">
    @csrf
    @if ($conta)
        @method('PUT')
    @endif

    <x-card class="space-y-5">
        <x-input nome="nome" rotulo="Nome" :valor="$conta?->nome" required maxlength="100" />
        <div class="grid gap-5 sm:grid-cols-2">
            <x-select nome="tipo" rotulo="Tipo" required x-model="tipo">
                @foreach (TipoConta::cases() as $tipo)
                    <option value="{{ $tipo->value }}">{{ $tipo->rotulo() }}</option>
                @endforeach
            </x-select>
            <x-input-valor nome="saldo_inicial" rotulo="Saldo inicial" :valor="$conta?->saldo_inicial ?? '0'" negativo />
        </div>
        <div x-show="tipo === 'cartao'" class="grid gap-5 sm:grid-cols-2">
            <x-input nome="dia_fechamento" rotulo="Dia do fechamento" type="number" inputmode="numeric" min="1" max="31" :valor="$conta?->dia_fechamento" x-bind:disabled="tipo !== 'cartao'" />
            <x-input nome="dia_vencimento" rotulo="Dia do vencimento" type="number" inputmode="numeric" min="1" max="31" :valor="$conta?->dia_vencimento" x-bind:disabled="tipo !== 'cartao'" />
        </div>
        <x-caixa-selecao nome="ativo" rotulo="Conta ativa" ajuda="Contas desativadas mantêm o histórico, mas não aparecem em novos lançamentos." :marcado="$conta?->ativo ?? true" />

        <div class="flex gap-3 border-t border-slate-100 pt-5 *:flex-1 sm:justify-end sm:*:flex-none">
            <x-button variante="secundario" :href="route('contas.index')">Cancelar</x-button>
            <x-button>Salvar</x-button>
        </div>
    </x-card>
</form>
