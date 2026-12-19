<?php

use App\Http\Controllers\Admin\AcessoController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\ComparativoController;
use App\Http\Controllers\ComprovanteController;
use App\Http\Controllers\ContaController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\LancamentoController;
use App\Http\Controllers\NfceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\RelatorioController;
use App\Http\Controllers\TransferenciaController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// Arquivos do aplicativo instalável: públicos, sem sessão e sem nenhum dado do usuário.
Route::withoutMiddleware('web')->group(function () {
    Route::get('/offline', [PwaController::class, 'offline'])->name('pwa.offline');
    Route::get('/service-worker.js', [PwaController::class, 'serviceWorker'])->name('pwa.service-worker');
});

Route::get('/dashboard', InicioController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::post('/lancamentos/{lancamento}/duplicar', [LancamentoController::class, 'duplicar'])->name('lancamentos.duplicar');
    Route::resource('lancamentos', LancamentoController::class)->except('show');

    Route::get('/nota-fiscal', [NfceController::class, 'create'])->name('nfce.create');
    Route::post('/nota-fiscal', [NfceController::class, 'store'])->middleware('throttle:20,1')->name('nfce.store');

    Route::resource('transferencias', TransferenciaController::class)
        ->only(['create', 'store', 'edit', 'update'])
        ->whereUuid('transferencia');

    Route::resource('contas', ContaController::class)->except('show');

    Route::resource('categorias', CategoriaController::class)->except('show');

    Route::get('/relatorios', [RelatorioController::class, 'show'])->name('relatorios.show');
    Route::post('/relatorios/{mes}/fechar', [RelatorioController::class, 'fechar'])
        ->where('mes', '\d{4}-(0[1-9]|1[0-2])')
        ->name('relatorios.fechar');
    Route::get('/relatorios/{mes}/{formato}', [RelatorioController::class, 'exportar'])
        ->where(['mes' => '\d{4}-(0[1-9]|1[0-2])', 'formato' => 'pdf|excel'])
        ->name('relatorios.exportar');

    Route::get('/comparativo', ComparativoController::class)->name('comparativo.show');

    Route::resource('comprovantes', ComprovanteController::class)->only(['show', 'destroy']);

    Route::prefix('admin')->name('admin.')->middleware('can:administrar')->group(function () {
        Route::resource('acessos', AcessoController::class)->except('show');
    });
});

require __DIR__.'/auth.php';
