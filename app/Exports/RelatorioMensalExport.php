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
    private const NIVEIS = ['atencao' => 'Atenção', 'alerta' => 'Alerta', 'dica' => 'Dica'];

    public function __construct(private array $resumo, private string $situacao) {}

    public function sheets(): array
    {
        $resumo = $this->resumo;
        $mes = Carbon::createFromFormat('!Y-m', $resumo['mes']);

        $abas = [
            new AbaRelatorio('Movimentações', ['Data', 'Tipo', 'Descrição', 'Valor', 'Status'],
                array_map(fn ($m) => [
                    $this->data($m['data']), $m['categoria'], $m['descricao'], $this->valor($m['valor']), TipoLancamento::from($m['tipo'])->rotulo(),
                ], $resumo['movimentacoes']),
                larguras: ['A' => 12, 'B' => 26, 'C' => 45, 'D' => 16, 'E' => 12],
                formatos: ['A' => AbaRelatorio::DATA, 'D' => AbaRelatorio::REAIS],
                totais: [
                    ['Total de entradas', null, null, $this->valor($resumo['total_entradas'])],
                    ['Total de saídas', null, null, $this->valor($resumo['total_saidas'])],
                ]),
            new AbaRelatorio('Resumo', ['Indicador', 'Valor'], [
                ['Mês', ucfirst($mes->translatedFormat('F \d\e Y'))],
                ['Situação', $this->situacao],
                ['Total de entradas', $this->valor($resumo['total_entradas'])],
                ['Total de saídas', $this->valor($resumo['total_saidas'])],
                ['Saldo', $this->valor($resumo['saldo'])],
                ['Taxa de economia', $this->percentual($resumo['taxa_economia']) ?? 'Sem entradas'],
            ], larguras: ['A' => 22, 'B' => 34], formatos: ['B4:B6' => AbaRelatorio::REAIS, 'B7' => AbaRelatorio::PERCENTUAL]),
        ];

        if ($resumo['sugestoes']) {
            $abas[] = new AbaRelatorio('O que ajustar', ['Nível', 'Assunto', 'Detalhe'],
                array_map(fn ($s) => [self::NIVEIS[$s['nivel']], $s['titulo'], $s['texto']], $resumo['sugestoes']),
                larguras: ['A' => 12, 'B' => 32, 'C' => 100]);
        }

        if ($resumo['categorias']) {
            $abas[] = new AbaRelatorio('Categorias',
                ['Categoria', 'Este mês', '% dos gastos', 'Mês anterior', 'Variação', "Média ({$this->meses()})", 'Variação'],
                array_map(fn ($c) => [
                    $c['nome'], $this->valor($c['valor']), $this->percentual($c['percentual']),
                    $this->valor($c['mes_anterior']), $this->percentual($c['variacao_anterior']),
                    $resumo['meses_na_media'] ? $this->valor($c['media']) : null, $this->percentual($c['variacao_media']),
                ], $resumo['categorias']),
                larguras: ['A' => 30, 'B' => 16, 'C' => 14, 'D' => 16, 'E' => 12, 'F' => 18, 'G' => 12],
                formatos: ['B' => AbaRelatorio::REAIS, 'C' => AbaRelatorio::PERCENTUAL, 'D' => AbaRelatorio::REAIS, 'E' => AbaRelatorio::PERCENTUAL, 'F' => AbaRelatorio::REAIS, 'G' => AbaRelatorio::PERCENTUAL]);
        }

        if ($resumo['maiores_gastos']) {
            $abas[] = new AbaRelatorio('Maiores gastos', ['Data', 'Descrição', 'Categoria', 'Valor'],
                array_map(fn ($g) => [$this->data($g['data']), $g['descricao'], $g['categoria'], $this->valor($g['valor'])], $resumo['maiores_gastos']),
                larguras: ['A' => 12, 'B' => 45, 'C' => 30, 'D' => 16],
                formatos: ['A' => AbaRelatorio::DATA, 'D' => AbaRelatorio::REAIS]);
        }

        $abas[] = new AbaRelatorio('Saldo diário', ['Dia', 'Saldo acumulado'],
            array_map(fn ($p) => [$this->data($p['dia']), $this->valor($p['saldo'])], $resumo['evolucao']),
            larguras: ['A' => 12, 'B' => 20],
            formatos: ['A' => AbaRelatorio::DATA, 'B' => AbaRelatorio::REAIS]);

        return $abas;
    }

    /** Número de verdade, para a planilha poder somar. */
    private function valor(string $decimal): float
    {
        return Dinheiro::paraCentavos($decimal) / 100;
    }

    private function percentual(?float $percentual): ?float
    {
        return $percentual === null ? null : round($percentual / 100, 4);
    }

    private function data(string $data): float
    {
        return (float) Date::PHPToExcel(Carbon::parse($data));
    }

    private function meses(): string
    {
        return match ($this->resumo['meses_na_media']) {
            0 => 'sem histórico',
            1 => '1 mês',
            default => "{$this->resumo['meses_na_media']} meses",
        };
    }
}
