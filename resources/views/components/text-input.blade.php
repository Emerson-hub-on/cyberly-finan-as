@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-xl border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 hover:border-slate-300 focus:bg-white focus:border-marinho/40 focus:ring-2 focus:ring-marinho/30 transition disabled:bg-slate-100 disabled:text-slate-500']) }}>
