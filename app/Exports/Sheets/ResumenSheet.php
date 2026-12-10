<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ResumenSheet implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStyles
{
    public function __construct(private array $resumen)
    {
    }

    public function array(): array
    {
        return $this->resumen;
    }

    public function headings(): array
    {
        return ['Indicador', 'Valor'];
    }

    public function title(): string
    {
        return 'Resumen';
    }

    public function styles(Worksheet $hoja): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => '111111']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'C9A227']],
            ],
        ];
    }
}
