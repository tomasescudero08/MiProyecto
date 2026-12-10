<?php

namespace App\Exports;

use App\Exports\Sheets\ReservasSheet;
use App\Exports\Sheets\ResumenSheet;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/** Libro de Excel con dos hojas: el historial de reservas y el resumen de indicadores. */
class ReservationsExport implements WithMultipleSheets
{
    public function __construct(private Collection $reservas, private array $resumen)
    {
    }

    public function sheets(): array
    {
        return [
            new ReservasSheet($this->reservas),
            new ResumenSheet($this->resumen),
        ];
    }
}
