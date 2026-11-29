<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreReservationRequest;
use App\Http\Requests\Api\V1\UpdateReservationRequest;
use App\Http\Resources\Api\V1\ReservationResource;
use App\Mail\ReservationConfirmationMail;
use App\Models\Reservation;
use App\Models\Room;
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

        // Recalcula el total si cambió la habitación o las fechas
        if ($request->hasAny(['room_id', 'check_in', 'check_out'])) {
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

    private function calcularTotal(Room $room, string $checkIn, string $checkOut): float|int
    {
        $nights = (new \DateTime($checkIn))->diff(new \DateTime($checkOut))->days;
        $nights = $nights > 0 ? $nights : 1;

        $pricePerNight = $room->price_per_night ?? $room->price ?? 0;

        return $nights * $pricePerNight;
    }
}