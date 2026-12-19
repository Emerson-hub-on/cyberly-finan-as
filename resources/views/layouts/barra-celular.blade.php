{{-- Atalhos ao alcance do polegar; o menu completo continua no botão do topo. --}}
<nav aria-label="Atalhos" class="fixed inset-x-0 bottom-0 z-20 grid grid-cols-5 border-t border-slate-200 bg-white pb-[env(safe-area-inset-bottom)] md:hidden">
    @foreach ([
        ['Início', 'home', 'dashboard', 'dashboard'],
        ['Lançamentos', 'list-bullet', 'lancamentos.index', 'lancamentos.*'],
        null,
        ['Relatório', 'chart-pie', 'relatorios.show', 'relatorios.*'],
        ['Contas', 'building-library', 'contas.index', 'contas.*'],
    ] as $atalho)
        @if ($atalho === null)
            <a href="{{ route('lancamentos.create') }}" aria-label="Novo lançamento" class="flex items-center justify-center">
                <span class="flex h-12 w-12 items-center justify-center rounded-full bg-marinho text-amber-50 shadow-md active:bg-marinho-claro"><x-icone nome="plus" class="h-7 w-7" /></span>
            </a>
        @else
            @php([$rotulo, $icone, $rota, $grupo] = $atalho)
            <a href="{{ route($rota) }}" @if (request()->routeIs($grupo)) aria-current="page" @endif
                @class(['flex h-16 flex-col items-center justify-center gap-1 text-[11px] font-medium', 'text-marinho' => request()->routeIs($grupo), 'text-slate-500' => ! request()->routeIs($grupo)])>
                <x-icone :nome="$icone" class="h-6 w-6" />
                {{ $rotulo }}
            </a>
        @endif
    @endforeach
</nav>
