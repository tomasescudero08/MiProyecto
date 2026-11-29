<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // el listado se filtra por dueño en el controlador
    }

    public function view(User $user, Reservation $reservation): bool
    {
        return $this->esAdminODueno($user, $reservation);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Reservation $reservation): bool
    {
        return $this->esAdminODueno($user, $reservation);
    }

    public function delete(User $user, Reservation $reservation): bool
    {
        return $this->esAdminODueno($user, $reservation);
    }

    // Solo el admin puede poner cualquier estado; el dueño solo puede cancelar
    public function changeStatus(User $user, Reservation $reservation, string $status): bool
    {
        return (bool) $user->is_admin
            || ($this->esDueno($user, $reservation) && $status === 'cancelled');
    }

    private function esDueno(User $user, Reservation $reservation): bool
    {
        return (int) $reservation->user_id === (int) $user->id;
    }

    private function esAdminODueno(User $user, Reservation $reservation): bool
    {
        return (bool) $user->is_admin || $this->esDueno($user, $reservation);
    }
}