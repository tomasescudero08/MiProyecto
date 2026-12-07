<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Historial de la regla de negocio: intentos de reservar o reprogramar una habitación
 * en fechas que ya estaban ocupadas.
 */
class ReservationConflict extends Model
{
    protected $fillable = [
        'user_id',
        'room_id',
        'conflicting_reservation_id',
        'check_in',
        'check_out',
        'action',
    ];

    protected $casts = [
        'check_in' => 'date',
        'check_out' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function conflictingReservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'conflicting_reservation_id');
    }
}