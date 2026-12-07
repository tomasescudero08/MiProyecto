<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ReservationConflict;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReservationConflictController extends Controller
{
    /** Historial de cruces rechazados: el admin ve todos; el cliente, solo los suyos. */
    public function index(Request $request)
    {
        $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $usuario = $request->user();

        $conflictos = ReservationConflict::with(['room', 'user', 'conflictingReservation'])
            ->when(! $usuario->is_admin, fn ($q) => $q->where('user_id', $usuario->id))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return response()->json([
            'data' => $conflictos->getCollection()->map(fn ($c) => [
                'id' => $c->id,
                'action' => $c->action,
                'room_id' => $c->room_id,
                'room_title' => $c->room?->title,
                'check_in' => $this->fecha($c->check_in),
                'check_out' => $this->fecha($c->check_out),
                'conflicting_check_in' => $this->fecha($c->conflictingReservation?->check_in),
                'conflicting_check_out' => $this->fecha($c->conflictingReservation?->check_out),
                'user_name' => $c->user?->name,
                'created_at' => $c->created_at?->toIso8601String(),
            ])->values(),
            'meta' => [
                'current_page' => $conflictos->currentPage(),
                'last_page' => $conflictos->lastPage(),
                'total' => $conflictos->total(),
            ],
        ]);
    }

    /** Acepta fechas como Carbon o como texto (la reserva no las convierte) y las devuelve Y-m-d. */
    private function fecha($valor): ?string
    {
        return $valor ? Carbon::parse($valor)->toDateString() : null;
    }
}