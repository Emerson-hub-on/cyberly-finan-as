<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Sem conexão - {{ config('app.name') }}</title>
        <x-pwa />
        @vite('resources/css/app.css')
    </head>
    <body class="flex min-h-screen items-center justify-center bg-slate-100 p-4 font-sans text-gray-800 antialiased">
        <main class="w-full max-w-sm rounded-xl bg-white p-8 text-center shadow-sm ring-1 ring-slate-200">
            <img src="/icones/icone-192.png" alt="" class="mx-auto h-16 w-16">
            <h1 class="mt-6 text-xl font-semibold">Sem conexão</h1>
            <p class="mb-6 mt-2 text-sm text-slate-600">Não foi possível falar com o {{ config('app.name') }}. Verifique sua internet e tente de novo.</p>
            <x-button type="button" onclick="location.reload()">Tentar de novo</x-button>
        </main>
    </body>
</html>
