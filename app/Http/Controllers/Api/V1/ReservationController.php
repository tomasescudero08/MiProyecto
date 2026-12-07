<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreReservationRequest;
use App\Http\Requests\Api\V1\UpdateReservationRequest;
use App\Http\Resources\Api\V1\ReservationResource;
use App\Mail\ReservationConfirmationMail;
use App\Models\Reservation;
use App\Models\ReservationConflict;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;

class ReservationController extends Controller
{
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

        $reservations = Reservation::with('room')
            // un cliente solo ve sus reservas; el admin ve todas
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
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return ReservationResource::collection($reservations);
    }

    public function store(StoreReservationRequest $request)
    {
        Gate::authorize('create', Reservation::class);

        $data = $request->validated();

        $room = Room::findOrFail($data['room_id']);

        // REGLA DE NEGOCIO: una habitación no puede tener dos reservas que se crucen.
        if ($cruce = $this->buscarCruce($room->id, $data['check_in'], $data['check_out'])) {
            return $this->rechazarPorCruce($request, $room, $data['check_in'], $data['check_out'], $cruce, 'create');
        }

        $reservation = new Reservation($data + [
            'total_price' => $this->calcularTotal($room, $data['check_in'], $data['check_out']),
            'status' => 'pending',
        ]);
        $reservation->user_id = $request->user()->id;
        $reservation->save();

        try {
            Mail::to($reservation->customer_email)
                ->send(new ReservationConfirmationMail($reservation));
        } catch (\Exception $e) {
            report($e);
        }

        return (new ReservationResource($reservation->load('room')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Reservation $reservation)
    {
        Gate::authorize('view', $reservation);

        return new ReservationResource($reservation->load('room'));
    }

    public function update(UpdateReservationRequest $request, Reservation $reservation)
    {
        Gate::authorize('update', $reservation);

        if ($request->has('status')) {
            Gate::authorize('changeStatus', [$reservation, $request->status]);
        }

        $reservation->fill($request->validated());

        $cambioHabitacionOFechas = $request->hasAny(['room_id', 'check_in', 'check_out']);
        // Reactivar una reserva cancelada también ocupa la habitación otra vez
        $reactiva = $request->has('status')
            && $reservation->getOriginal('status') === 'cancelled'
            && $request->status !== 'cancelled';

        // REGLA DE NEGOCIO: no se permite que dos reservas activas se crucen en la misma habitación.
        if ($reservation->status !== 'cancelled' && ($cambioHabitacionOFechas || $reactiva)) {
            $entrada = Carbon::parse($reservation->check_in)->toDateString();
            $salida = Carbon::parse($reservation->check_out)->toDateString();

            if ($cruce = $this->buscarCruce((int) $reservation->room_id, $entrada, $salida, $reservation->id)) {
                return $this->rechazarPorCruce(
                    $request, Room::findOrFail($reservation->room_id), $entrada, $salida, $cruce, 'update'
                );
            }
        }

        // Recalcula el total si cambió la habitación o las fechas
        if ($cambioHabitacionOFechas) {
            $room = Room::findOrFail($reservation->room_id);
            $reservation->total_price = $this->calcularTotal(
                $room,
                (string) $reservation->check_in,
                (string) $reservation->check_out
            );
        }

        $reservation->save();

        return new ReservationResource($reservation->load('room'));
    }

    public function destroy(Reservation $reservation)
    {
        Gate::authorize('delete', $reservation);

        $reservation->delete();

        return response()->noContent();
    }

    /**
     * Busca una reserva activa (no cancelada) de la misma habitación que se cruce con el rango.
     * Dos reservas se cruzan si la entrada de una es anterior a la salida de la otra y viceversa;
     * salir y entrar el mismo día NO es cruce.
     */
    private function buscarCruce(int $roomId, string $entrada, string $salida, ?int $ignorarId = null): ?Reservation
    {
        return Reservation::where('room_id', $roomId)
            ->where('status', '!=', 'cancelled')
            ->when($ignorarId, fn ($q, $id) => $q->where('id', '!=', $id))
            ->whereDate('check_in', '<', $salida)
            ->whereDate('check_out', '>', $entrada)
            ->orderBy('check_in')
            ->first();
    }

    /** Guarda el evento en el historial y responde 422 con el motivo. */
    private function rechazarPorCruce(Request $request, Room $room, string $entrada, string $salida, Reservation $cruce, string $accion)
    {
        ReservationConflict::create([
            'user_id' => $request->user()->id,
            'room_id' => $room->id,
            'conflicting_reservation_id' => $cruce->id,
            'check_in' => $entrada,
            'check_out' => $salida,
            'action' => $accion,
        ]);

        $desde = Carbon::parse($cruce->check_in)->toDateString();
        $hasta = Carbon::parse($cruce->check_out)->toDateString();
        $mensaje = "La habitación no está disponible: ya tiene una reserva del {$desde} al {$hasta}.";

        return response()->json([
            'message' => $mensaje,
            'errors' => ['check_in' => [$mensaje]],
        ], 422);
    }

    private function calcularTotal(Room $room, string $checkIn, string $checkOut): float|int
    {
        $nights = (new \DateTime($checkIn))->diff(new \DateTime($checkOut))->days;
        $nights = $nights > 0 ? $nights : 1;

        $pricePerNight = $room->price_per_night ?? $room->price ?? 0;

        return $nights * $pricePerNight;
    }
}