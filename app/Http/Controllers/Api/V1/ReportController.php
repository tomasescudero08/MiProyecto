<?php

namespace App\Http\Controllers\Api\V1;

use App\Exports\ReservationsExport;
use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    /**
     * Exporta el historial de reservas y un resumen de indicadores a Excel.
     *
     * Filtros opcionales: desde, hasta (por fecha de entrada), status, room_id, category_id.
     * El cliente solo exporta sus reservas; el administrador, todas.
     */
    public function excel(Request $request)
    {
        [$reservas, $resumen, $filtros] = $this->datos($request);

        return Excel::download(
            new ReservationsExport($reservas, $resumen),
            'reporte-reservas-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    /**
     * Exporta el reporte de reservas en PDF con formato profesional.
     *
     * Acepta los mismos filtros que el reporte de Excel.
     */
    public function pdf(Request $request)
    {
        [$reservas, $resumen, $filtros] = $this->datos($request);

        return Pdf::loadView('reports.reservations', [
            'reservas' => $reservas,
            'resumen' => $resumen,
            'filtros' => $filtros,
            'usuario' => $request->user()->name,
            'generado' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'landscape')
          ->download('reporte-reservas-' . now()->format('Ymd-His') . '.pdf');
    }

    /** Aplica los filtros y devuelve [filas, resumen de indicadores, filtros usados]. */
    /**
     * @return array{0: \Illuminate\Support\Collection, 1: array, 2: array}
     */
    private function datos(Request $request): array
    {
        Gate::authorize('viewAny', Reservation::class);

        $request->validate([
            'status' => ['sometimes', 'in:pending,confirmed,cancelled'],
            'room_id' => ['sometimes', 'integer'],
            'category_id' => ['sometimes', 'integer'],
            'desde' => ['sometimes', 'date'],
            'hasta' => ['sometimes', 'date', 'after_or_equal:desde'],
        ]);

        $usuario = $request->user();

        $reservas = Reservation::with('room')
            ->when(! $usuario->is_admin, fn ($q) => $q->where('user_id', $usuario->id))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->room_id, fn ($q, $v) => $q->where('room_id', $v))
            ->when($request->category_id, fn ($q, $v) => $q->whereHas('room', fn ($r) => $r->where('category_id', $v)))
            ->when($request->desde, fn ($q, $v) => $q->whereDate('check_in', '>=', $v))
            ->when($request->hasta, fn ($q, $v) => $q->whereDate('check_in', '<=', $v))
            ->orderBy('check_in')
            ->get();

        $estados = ['pending' => 'Pendiente', 'confirmed' => 'Confirmada', 'cancelled' => 'Cancelada'];

        $filas = $reservas->map(function ($r) use ($estados) {
            $entrada = Carbon::parse($r->check_in);
            $salida = Carbon::parse($r->check_out);

            return [
                'id' => $r->id,
                'habitacion' => $r->room?->title ?? '—',
                'cliente' => $r->customer_name,
                'email' => $r->customer_email,
                'entrada' => $entrada->format('d/m/Y'),
                'salida' => $salida->format('d/m/Y'),
                'noches' => max(1, $entrada->diffInDays($salida)),
                'estado' => $estados[$r->status] ?? $r->status,
                'total' => (float) $r->total_price,
                'status_code' => $r->status,
            ];
        })->values();

        $activas = $filas->where('status_code', '!=', 'cancelled');
        $masReservada = $activas->groupBy('habitacion')->map->count()->sortDesc()->keys()->first();

        $resumen = [
            ['Total de reservas', $filas->count()],
            ['Pendientes', $filas->where('status_code', 'pending')->count()],
            ['Confirmadas', $filas->where('status_code', 'confirmed')->count()],
            ['Canceladas', $filas->where('status_code', 'cancelled')->count()],
            ['Ingresos confirmados (USD)', round($filas->where('status_code', 'confirmed')->sum('total'), 2)],
            ['Ingresos pendientes (USD)', round($filas->where('status_code', 'pending')->sum('total'), 2)],
            ['Noches reservadas (sin canceladas)', $activas->sum('noches')],
            ['Habitación más reservada', $masReservada ?? '—'],
        ];

        $filtros = array_filter([
            'Desde' => $request->desde,
            'Hasta' => $request->hasta,
            'Estado' => $request->status ? ($estados[$request->status] ?? $request->status) : null,
            'Habitación' => $request->room_id ? ($reservas->first()?->room?->title ?? "#{$request->room_id}") : null,
            'Categoría (id)' => $request->category_id,
        ]);

        return [$filas, $resumen, $filtros];
    }
}
