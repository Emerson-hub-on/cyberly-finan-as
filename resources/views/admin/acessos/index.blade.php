<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Acessos</h1>
            <p class="mt-1 text-sm text-slate-500">Quem pode entrar e ver estas mesmas finanças.</p>
        </div>
        <x-button :href="route('admin.acessos.create')"><x-icone nome="plus" /> Novo acesso</x-button>
    </x-slot>

    <x-tabela>
        <x-slot name="cabecalho">
            <x-th>Nome</x-th>
            <x-th class="hidden md:table-cell">E-mail</x-th>
            <x-th class="hidden sm:table-cell">Perfil</x-th>
            <x-th>Situação</x-th>
            <x-th class="w-px"><span class="sr-only">Ações</span></x-th>
        </x-slot>

        @foreach ($acessos as $acesso)
            @php($perfil = $acesso->ehAdmin() ? 'Administrador' : 'Usuário')
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 font-medium">
                    {{ $acesso->name }}
                    @if ($acesso->is(Auth::user()))
                        <span class="text-xs font-normal text-slate-500">(você)</span>
                    @endif
                    <span class="block break-all text-xs font-normal text-slate-500 md:hidden">{{ $acesso->email }}</span>
                    <span class="block text-xs font-normal text-slate-500 sm:hidden">{{ $perfil }}</span>
                </td>
                <td class="hidden px-4 py-3 text-gray-600 md:table-cell">{{ $acesso->email }}</td>
                <td class="hidden px-4 py-3 text-gray-600 sm:table-cell">{{ $perfil }}</td>
                <td class="px-4 py-3">
                    <span @class(['rounded-full px-2.5 py-1 text-xs font-medium', 'bg-emerald-50 text-emerald-700' => $acesso->ativo, 'bg-slate-200 text-slate-600' => ! $acesso->ativo])>{{ $acesso->ativo ? 'Ativo' : 'Desativado' }}</span>
                </td>
                <td class="px-2 py-3">
                    @can('update', $acesso)
                        <div class="flex items-center">
                            <x-botao-icone icone="pencil-square" titulo="Editar" :href="route('admin.acessos.edit', $acesso)" />
                            <x-form-excluir :action="route('admin.acessos.destroy', $acesso)" :confirmacao="'Excluir o acesso de '.$acesso->name.'? Os lançamentos serão mantidos.'" />
                        </div>
                    @endcan
                </td>
            </tr>
        @endforeach
    </x-tabela>
</x-app-layout>
