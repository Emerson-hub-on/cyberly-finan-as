<div x-show="menu" x-cloak x-transition.opacity x-on:click="menu = false" class="fixed inset-0 z-30 bg-slate-900/50 md:hidden [&[x-cloak]]:hidden"></div>

<aside class="fixed inset-y-0 left-0 z-40 flex w-56 -translate-x-full flex-col overflow-y-auto bg-marinho pb-[env(safe-area-inset-bottom)] transition-transform md:translate-x-0" :class="{ '-translate-x-full': ! menu }">
    <a href="{{ route('dashboard') }}" class="flex h-14 shrink-0 items-center gap-3 border-b border-white/10 px-4 text-amber-50">
        <x-icone nome="wallet" class="h-6 w-6" />
        <span class="truncate font-semibold">{{ config('app.name') }}</span>
    </a>

    <nav class="flex flex-1 flex-col gap-1 px-3 py-4">
        <x-link-menu :href="route('dashboard')" icone="home" :ativo="request()->routeIs('dashboard')">Início</x-link-menu>
        <x-link-menu :href="route('lancamentos.index')" icone="list-bullet" :ativo="request()->routeIs('lancamentos.*')">Lançamentos</x-link-menu>
        <x-link-menu :href="route('nfce.create')" icone="qr-code" :ativo="request()->routeIs('nfce.*')">Ler nota fiscal</x-link-menu>
        <x-link-menu :href="route('transferencias.create')" icone="arrows-right-left" :ativo="request()->routeIs('transferencias.*')">Transferência</x-link-menu>
        <x-link-menu :href="route('relatorios.show')" icone="chart-pie" :ativo="request()->routeIs('relatorios.*')">Relatório mensal</x-link-menu>
        <x-link-menu :href="route('comparativo.show')" icone="chart-bar" :ativo="request()->routeIs('comparativo.*')">Comparativo mensal</x-link-menu>
        <x-link-menu :href="route('contas.index')" icone="building-library" :ativo="request()->routeIs('contas.*')">Contas</x-link-menu>
        <x-link-menu :href="route('categorias.index')" icone="tag" :ativo="request()->routeIs('categorias.*')">Categorias</x-link-menu>

        @can('administrar')
            <p class="mt-5 px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Administração</p>
            <x-link-menu :href="route('admin.acessos.index')" icone="users" :ativo="request()->routeIs('admin.acessos.*')">Acessos</x-link-menu>
        @endcan

        <x-instalar-botao class="mt-auto flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-300 transition hover:bg-amber-50/10 hover:text-amber-50" />
    </nav>
</aside>
