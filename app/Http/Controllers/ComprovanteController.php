<?php

namespace App\Http\Controllers;

use App\Models\Comprovante;
use App\Services\ComprovanteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ComprovanteController extends Controller
{
    public function show(Request $request, Comprovante $comprovante): StreamedResponse
    {
        Gate::authorize('view', $comprovante);

        $disco = Storage::disk('local');
        abort_unless($disco->exists($comprovante->caminho), 404);

        return $disco->response(
            $comprovante->caminho,
            $comprovante->nome_original,
            ['Content-Type' => $comprovante->mime, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'],
            $request->boolean('baixar') ? 'attachment' : 'inline',
        );
    }

    public function destroy(Comprovante $comprovante, ComprovanteService $service): RedirectResponse
    {
        Gate::authorize('delete', $comprovante);

        $service->excluir($comprovante);

        return back()->with('sucesso', 'Comprovante removido.');
    }
}
