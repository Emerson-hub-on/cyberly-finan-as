<div {{ $attributes->merge(['class' => 'bg-white rounded-xl shadow-sm ring-1 ring-slate-200 overflow-hidden']) }}>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-marinho text-left text-xs uppercase tracking-wide text-amber-50">
                <tr>{{ $cabecalho }}</tr>
            </thead>
            <tbody class="divide-y divide-gray-100">{{ $slot }}</tbody>
        </table>
    </div>

    {{ $rodape ?? '' }}
</div>
