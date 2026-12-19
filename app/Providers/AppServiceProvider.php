<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('administrar', fn (User $user) => $user->ehAdmin());

        // O Laravel só conhece o singular em inglês.
        Route::resourceParameters([
            'lancamentos' => 'lancamento',
            'transferencias' => 'transferencia',
            'contas' => 'conta',
            'categorias' => 'categoria',
            'comprovantes' => 'comprovante',
            'acessos' => 'acesso',
        ]);
    }
}
