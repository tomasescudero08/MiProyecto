<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Room;
use Illuminate\Support\Facades\DB;

class ResumenController extends Controller
{
    public function __invoke()
    {
        $porEstado = Reservation::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $topOrigen = Reservation::whereNotNull('ciudad_origen')
            ->select('departamento_origen', 'ciudad_origen', DB::raw('count(*) as total'))
            ->groupBy('departamento_origen', 'ciudad_origen')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        return response()->json([
            'data' => [
                'reservas' => [
                    'total' => (int) $porEstado->sum(),
                    'por_estado' => [
                        'pending' => (int) ($porEstado['pending'] ?? 0),
                        'confirmed' => (int) ($porEstado['confirmed'] ?? 0),
                        'cancelled' => (int) ($porEstado['cancelled'] ?? 0),
                    ],
                    'proximas_llegadas' => Reservation::where('status', '!=', 'cancelled')
                        ->whereDate('check_in', '>=', now()->toDateString())
                        ->count(),
                ],
                'ingresos' => [
                    'confirmados' => (float) Reservation::where('status', 'confirmed')->sum('total_price'),
                    'pendientes' => (float) Reservation::where('status', 'pending')->sum('total_price'),
                ],
                'habitaciones' => [
                    'total' => Room::count(),
                    'activas' => Room::where('is_active', true)->count(),
                ],
                'top_ciudades_origen' => $topOrigen,
            ],
        ]);
    }
}