<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Vite;

class PwaController extends Controller
{
    private const ICONES = ['/icones/icone-192.png', '/icones/icone-512.png', '/icones/icone-mascara-512.png', '/icones/icone-apple-180.png'];

    public function offline(): Response
    {
        return response()->view('pwa.offline');
    }

    /**
     * A versão muda quando os arquivos compilados, os ícones ou a página offline mudam,
     * e é isso que faz os aparelhos instalados baixarem a versão nova.
     */
    public function serviceWorker(): Response
    {
        $compilados = collect(['resources/css/app.css', 'resources/js/app.js'])
            ->map(fn (string $arquivo): string => parse_url(Vite::asset($arquivo), PHP_URL_PATH));

        $versao = collect(self::ICONES)
            ->map(fn (string $icone): string => File::hash(public_path($icone)))
            ->push(Vite::manifestHash(), md5(view('pwa.offline')->render()))
            ->implode('');

        return response()
            ->view('pwa.service-worker', [
                'versao' => substr(md5($versao), 0, 12),
                'arquivos' => ['/offline', ...$compilados, ...self::ICONES],
            ])
            ->header('Content-Type', 'application/javascript; charset=utf-8')
            ->header('Cache-Control', 'no-cache');
    }
}
