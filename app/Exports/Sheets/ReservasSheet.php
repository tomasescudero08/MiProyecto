<?php

namespace App\Exports\Sheets;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReservasSheet implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize, WithStyles
{
    public function __construct(private Collection $filas)
    {
    }

    public function collection(): Collection
    {
        return $this->filas->map(fn ($f) => [
            $f['id'], $f['habitacion'], $f['cliente'], $f['email'],
            $f['entrada'], $f['salida'], $f['noches'], $f['estado'], $f['total'],
        ]);
    }

    public function headings(): array
    {
        return ['ID', 'Habitación', 'Cliente', 'Correo', 'Entrada', 'Salida', 'Noches', 'Estado', 'Total (USD)'];
    }

    public function title(): string
    {
        return 'Reservas';
    }

    public function styles(Worksheet $hoja): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '111111']],
            ],
        ];
    }
}
