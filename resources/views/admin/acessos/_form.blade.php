@php($acesso ??= null)

<form method="POST" action="{{ $acesso ? route('admin.acessos.update', $acesso) : route('admin.acessos.store') }}">
    @csrf
    @if ($acesso)
        @method('PUT')
    @endif

    <x-card class="space-y-5">
        <x-input nome="name" rotulo="Nome" :valor="$acesso?->name" required maxlength="255" autocomplete="off" />
        <x-input nome="email" rotulo="E-mail" type="email" :valor="$acesso?->email" required maxlength="255" autocomplete="off" />
        <div class="grid gap-5 sm:grid-cols-2">
            <x-input nome="password" :rotulo="$acesso ? 'Nova senha' : 'Senha'" :opcional="(bool) $acesso" type="password" :required="! $acesso" autocomplete="new-password" />
            <x-input nome="password_confirmation" rotulo="Confirmar senha" :opcional="(bool) $acesso" type="password" :required="! $acesso" autocomplete="new-password" />
        </div>
        <x-caixa-selecao nome="ativo" rotulo="Acesso ativo" ajuda="Ao desativar, a pessoa é desconectada e não consegue mais entrar." :marcado="$acesso?->ativo ?? true" />

        <div class="flex gap-3 border-t border-slate-100 pt-5 *:flex-1 sm:justify-end sm:*:flex-none">
            <x-button variante="secundario" :href="route('admin.acessos.index')">Cancelar</x-button>
            <x-button>Salvar</x-button>
        </div>
    </x-card>
</form>
