<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Uma aba da planilha: cabeçalho azul-marinho seguido dos dados. Se houver totais, eles vêm antes, no topo. */
class AbaRelatorio implements FromArray, WithColumnWidths, WithCustomValueBinder, WithHeadings, WithStrictNullComparison, WithStyles, WithTitle
{
    public const REAIS = '"R$" #,##0.00;[Red]-"R$" #,##0.00';

    public const PERCENTUAL = '0.0%';

    public const DATA = 'dd/mm/yyyy';

    /**
     * @param  array<string, int>  $larguras  por coluna
     * @param  array<string, string>  $formatos  por coluna ("B") ou intervalo ("B4:B6")
     * @param  array<int, array>  $totais  linhas acima do cabeçalho, com o rótulo na coluna A e o valor na D
     */
    public function __construct(
        private string $titulo,
        private array $cabecalho,
        private array $linhas,
        private array $larguras,
        private array $formatos = [],
        private array $totais = [],
    ) {}

    public function title(): string
    {
        return $this->titulo;
    }

    public function headings(): array
    {
        return $this->totais ? [...$this->totais, [null], $this->cabecalho] : $this->cabecalho;
    }

    public function array(): array
    {
        return $this->linhas;
    }

    public function columnWidths(): array
    {
        return $this->larguras;
    }

    /** Texto sempre entra como texto: uma descrição como "=1+1" não pode virar fórmula. */
    public function bindValue(Cell $cell, mixed $value): bool
    {
        $cell->setValueExplicit($value, match (true) {
            $value === null => DataType::TYPE_NULL,
            is_int($value), is_float($value) => DataType::TYPE_NUMERIC,
            default => DataType::TYPE_STRING,
        });

        return true;
    }

    public function styles(Worksheet $sheet): ?array
    {
        $ultimaColuna = array_key_last($this->larguras);
        $linhaCabecalho = $this->totais ? count($this->totais) + 2 : 1;
        $sheet->freezePane('A'.($linhaCabecalho + 1));

        $sheet->getStyle('A1:'.$ultimaColuna.(count($this->linhas) + $linhaCabecalho))->getAlignment()
            ->setWrapText(true)
            ->setVertical(Alignment::VERTICAL_TOP);

        foreach ($this->formatos as $onde => $formato) {
            $sheet->getStyle($onde)->getNumberFormat()->setFormatCode($formato);
        }

        foreach (array_keys($this->totais) as $i) {
            $linha = $i + 1;
            $sheet->mergeCells("A{$linha}:C{$linha}");
            $sheet->getStyle("A{$linha}:D{$linha}")->getFont()->setBold(true);
        }

        return [
            "A{$linhaCabecalho}:{$ultimaColuna}{$linhaCabecalho}" => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFBEB']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '10284A']],
            ],
        ];
    }
}
