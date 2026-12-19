@props(['nome', 'rotulo', 'ajuda' => null, 'marcado' => false])

{{-- O campo oculto faz o "desmarcado" chegar ao servidor e ser lembrado quando a validação falha. --}}
<div>
    <input type="hidden" name="{{ $nome }}" value="0">
    <label class="flex items-start gap-3">
        <input type="checkbox" name="{{ $nome }}" value="1" @checked(old($nome, $marcado)) class="mt-0.5 rounded border-slate-300 text-marinho focus:ring-marinho/40">
        <span class="text-sm text-slate-700">
            {{ $rotulo }}
            @if ($ajuda)
                <span class="block text-xs text-slate-500">{{ $ajuda }}</span>
            @endif
        </span>
    </label>
</div>
