@props(['percentual', 'valor'])

{{-- Em gastos, subir é ruim (vermelho) e cair é bom (verde); a seta repete o sentido sem depender da cor. --}}
@if ($percentual === null)
    <span class="text-xs text-slate-400">{{ \App\Support\Dinheiro::paraCentavos($valor) > 0 ? 'novo' : '' }}</span>
@elseif ($percentual == 0)
    <span class="text-xs text-slate-500">igual</span>
@else
    <span @class(['inline-flex items-center gap-0.5 whitespace-nowrap text-xs font-medium', 'text-red-600' => $percentual > 0, 'text-emerald-700' => $percentual < 0])>
        <x-icone :nome="$percentual > 0 ? 'arrow-up' : 'arrow-down'" class="h-3 w-3" />
        <span class="sr-only">{{ $percentual > 0 ? 'subiu' : 'caiu' }}</span>{{ number_format(abs($percentual), 0, ',', '.') }}%
    </span>
@endif
