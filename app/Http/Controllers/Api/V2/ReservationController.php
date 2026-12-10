<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V2\ReservationResource;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReservationController extends Controller
{
    /**
     * Lista las reservas (v2).
     *
     * El cliente solo ve las suyas; el administrador ve todas.
     * A diferencia de la v1, la paginación llega en `pagination` (sin `links`)
     * y cada reserva usa el contrato agrupado de la v2.
     */
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Reservation::class);

        $request->validate([
            'status' => ['sometimes', 'in:pending,confirmed,cancelled'],
            'room_id' => ['sometimes', 'integer'],
            'desde' => ['sometimes', 'date'],
            'hasta' => ['sometimes', 'date', 'after_or_equal:desde'],
            'buscar' => ['sometimes', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $usuario = $request->user();

        $reservas = Reservation::with('room')
            ->when(! $usuario->is_admin, fn ($q) => $q->where('user_id', $usuario->id))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->room_id, fn ($q, $v) => $q->where('room_id', $v))
            ->when($request->desde, fn ($q, $v) => $q->whereDate('check_in', '>=', $v))
            ->when($request->hasta, fn ($q, $v) => $q->whereDate('check_in', '<=', $v))
            ->when($request->buscar, fn ($q, $v) => $q->where(function ($w) use ($v) {
                $w->where('customer_name', 'like', "%{$v}%")
                  ->orWhere('customer_email', 'like', "%{$v}%");
            }))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return response()->json([
            'data' => ReservationResource::collection($reservas->getCollection())->resolve($request),
            'pagination' => [
                'page' => $reservas->currentPage(),
                'per_page' => $reservas->perPage(),
                'total' => $reservas->total(),
                'total_pages' => $reservas->lastPage(),
                'has_more' => $reservas->hasMorePages(),
            ],
        ]);
    }

    /** Muestra una reserva (v2). */
    public function show(Reservation $reservation)
    {
        Gate::authorize('view', $reservation);

        return new ReservationResource($reservation->load('room'));
    }
}
