@if (session('sucesso'))
    <div role="status" class="mb-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-emerald-200">{{ session('sucesso') }}</div>
@endif
@if (session('erro'))
    <div role="alert" class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200">{{ session('erro') }}</div>
@endif
