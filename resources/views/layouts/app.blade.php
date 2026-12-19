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
    <body class="min-h-screen bg-slate-100 font-sans text-gray-800 antialiased" x-data="{ menu: false }" x-on:keydown.escape.window="menu = false">
        @include('layouts.navigation')

        <div class="md:pl-56">
            <header class="sticky top-0 z-20 flex h-14 items-center justify-between gap-4 border-b border-white/10 bg-marinho px-3 shadow-sm md:px-6">
                <button type="button" x-on:click="menu = true" aria-label="Abrir menu" class="rounded-lg p-2 text-slate-300 hover:bg-amber-50/10 hover:text-amber-50 md:invisible">
                    <x-icone nome="bars-3" class="h-6 w-6" />
                </button>

                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button type="button" class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm font-medium text-slate-200 hover:bg-amber-50/10 hover:text-amber-50">
                            <x-icone nome="user-circle" class="h-6 w-6" />
                            <span class="max-w-40 truncate">{{ Auth::user()->name }}</span>
                            <x-icone nome="chevron-down" class="h-4 w-4" />
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">Meu perfil</x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block w-full px-4 py-2 text-start text-sm text-gray-700 hover:bg-gray-100">Sair</button>
                        </form>
                    </x-slot>
                </x-dropdown>
            </header>

            <main class="mx-auto max-w-6xl p-3 pb-24 sm:p-5 md:p-8">
                @isset($header)
                    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">{{ $header }}</div>
                @endisset

                <x-alertas />

                {{ $slot }}
            </main>
        </div>

        @unless (request()->routeIs('*.create', '*.edit'))
            <a href="{{ route('lancamentos.create') }}" aria-label="Novo lançamento" class="fixed bottom-5 right-5 z-20 flex h-14 w-14 items-center justify-center rounded-full bg-marinho text-amber-50 shadow-lg ring-4 ring-white/60 hover:bg-marinho-claro md:hidden">
                <x-icone nome="plus" class="h-7 w-7" />
            </a>
        @endunless

        <x-instalar-passos />
    </body>
</html>
