<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <x-pwa />

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-slate-100 font-sans text-gray-800 antialiased">
        <div class="grid min-h-screen content-start lg:grid-cols-2 lg:content-stretch">
            <aside class="flex flex-col justify-center bg-gradient-to-br from-marinho to-marinho-destaque px-6 py-8 text-white lg:px-14">
                <div class="flex items-center gap-3">
                    <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20"><x-icone nome="wallet" class="h-7 w-7" /></span>
                    <span class="text-xl font-semibold tracking-tight">{{ config('app.name') }}</span>
                </div>
                <p class="mt-10 hidden max-w-md text-4xl font-semibold leading-tight lg:block">Saiba para onde o seu dinheiro vai.</p>
                <p class="mt-4 hidden max-w-md text-blue-100/90 lg:block">Registre ganhos e gastos do dia a dia e acompanhe o saldo de todas as contas em um só lugar.</p>
            </aside>

            <main class="flex items-center justify-center p-4 sm:p-8">
                <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200 sm:p-8">
                    {{ $slot }}
                </div>
            </main>
        </div>

        <x-instalar-passos />
    </body>
</html>
