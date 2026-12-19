<?php

namespace App\Console\Commands;

use App\Services\RelatorioMensalService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('relatorios:fechar')]
#[Description('Grava o relatório do mês anterior de quem ainda não tem')]
class FecharRelatorios extends Command
{
    public function handle(RelatorioMensalService $service): int
    {
        $mes = now()->startOfMonth()->subMonth()->format('Y-m');
        $this->info("{$mes}: {$service->fecharPendentes($mes)} relatório(s) fechado(s).");

        return self::SUCCESS;
    }
}
