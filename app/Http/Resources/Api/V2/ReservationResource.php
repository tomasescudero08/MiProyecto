<?php

namespace App\Http\Resources\Api\V2;

use App\Http\Resources\Api\V1\RoomResource as RoomResourceV1;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Contrato v2 de una reserva.
 *
 * Cambios respecto a la v1:
 *  - Los datos del cliente van agrupados en `customer`.
 *  - Las fechas van en `stay` (con `nights` calculado) y siempre como Y-m-d.
 *  - El precio es un objeto `total` {amount, currency} en vez de un número suelto.
 *  - `room` es un resumen con la imagen, para mostrar qué se reservó sin otra petición.
 *  - `status` incluye su texto en español (`label`).
 */
class ReservationResource extends JsonResource
{
    private const ESTADOS = [
        'pending' => 'Pendiente',
        'confirmed' => 'Confirmada',
        'cancelled' => 'Cancelada',
    ];

    public function toArray(Request $request): array
    {
        $entrada = Carbon::parse($this->check_in);
        $salida = Carbon::parse($this->check_out);

        return [
            'id' => $this->id,
            'status' => [
                'code' => $this->status,
                'label' => self::ESTADOS[$this->status] ?? $this->status,
            ],
            'room' => $this->resumenHabitacion($request),
            'customer' => [
                'name' => $this->customer_name,
                'email' => $this->customer_email,
                'phone' => $this->customer_phone,
            ],
            'stay' => [
                'check_in' => $entrada->toDateString(),
                'check_out' => $salida->toDateString(),
                'nights' => max(1, $entrada->diffInDays($salida)),
            ],
            'total' => [
                'amount' => (float) $this->total_price,
                'currency' => 'USD',
            ],
            'origin' => [
                'department' => $this->departamento_origen,
                'city' => $this->ciudad_origen,
            ],
            'special_requests' => $this->special_requests,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    /** Resumen de la habitación reservada; reutiliza el RoomResource de la v1 para no duplicar lógica. */
    private function resumenHabitacion(Request $request): ?array
    {
        if (! $this->relationLoaded('room') || ! $this->room) {
            return null;
        }

        $room = (new RoomResourceV1($this->room))->resolve($request);

        return [
            'id' => $room['id'] ?? $this->room_id,
            'title' => $room['title'] ?? null,
            'image_url' => $room['image_url'] ?? null,
            'capacity' => $room['capacity'] ?? null,
            'rating' => $room['rating'] ?? null,
            'price_per_night' => $room['price_per_night'] ?? null,
        ];
    }
}
