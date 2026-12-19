<?php

namespace App\Exports;

use App\Enums\TipoLancamento;
use App\Support\Dinheiro;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class RelatorioMensalExport implements Export, WithMultipleSheets
{
    public function __construct(private array $resumo, private string $situacao) {}

    public function sheets(): array
    {
        $resumo = $this->resumo;
        $mes = Carbon::createFromFormat('!Y-m', $resumo['mes']);

        return [
            new AbaRelatorio('Movimentações', ['Data', 'Tipo', 'Descrição', 'Valor', 'Status'],
                array_map(fn ($m) => [
                    $this->data($m['data']), $m['categoria'], $m['descricao'], $this->valor($m['valor']), TipoLancamento::from($m['tipo'])->rotulo(),
                ], $resumo['movimentacoes']),
                larguras: ['A' => 12, 'B' => 26, 'C' => 45, 'D' => 16, 'E' => 12],
                formatos: ['A' => AbaRelatorio::DATA, 'D' => AbaRelatorio::REAIS],
                topo: [
                    ["Relatório de {$mes->translatedFormat('F \d\e Y')} ({$this->situacao})"],
                    ['Total de entradas', null, null, $this->valor($resumo['total_entradas'])],
                    ['Total de saídas', null, null, $this->valor($resumo['total_saidas'])],
                    ['Saldo', null, null, $this->valor($resumo['saldo'])],
                ]),
        ];
    }

    /** Número de verdade, para a planilha poder somar. */
    private function valor(string $decimal): float
    {
        return Dinheiro::paraCentavos($decimal) / 100;
    }

    private function data(string $data): float
    {
        return (float) Date::PHPToExcel(Carbon::parse($data));
    }
}
