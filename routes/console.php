<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Fecha o mês anterior logo no dia 1. Roda de hora em hora porque ignora quem já foi fechado e,
// assim, recupera o fechamento se o computador estava desligado na virada do mês.
Schedule::command('relatorios:fechar')->hourly();
