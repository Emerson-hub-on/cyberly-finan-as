<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div>
        <div class="space-y-6">
            <div class="p-4 sm:p-8 bg-white shadow-sm ring-1 ring-slate-200 rounded-xl">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            {{-- Senha e exclusão dos acessos ficam com o administrador --}}
            @if ($user->ehTitular())
                <div class="p-4 sm:p-8 bg-white shadow-sm ring-1 ring-slate-200 rounded-xl">
                    <div class="max-w-xl">
                        @include('profile.partials.update-password-form')
                    </div>
                </div>

                <div class="p-4 sm:p-8 bg-white shadow-sm ring-1 ring-slate-200 rounded-xl">
                    <div class="max-w-xl">
                        @include('profile.partials.delete-user-form')
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
