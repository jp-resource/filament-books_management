<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isLibrarian();
    }

    public function view(User $user, Reservation $reservation): bool
    {
        return $user->isLibrarian();
    }

    public function create(User $user): bool
    {
        return $user->isLibrarian();
    }

    /**
     * Reservations should not be edited directly.
     * Use CancelReservation / AllocateReservedCopy actions.
     */
    public function update(User $user, Reservation $reservation): bool
    {
        return false;
    }

    public function delete(User $user, Reservation $reservation): bool
    {
        return $user->isAdmin();
    }

    public function cancel(User $user, Reservation $reservation): bool
    {
        return $user->isLibrarian();
    }

    public function allocate(User $user, Reservation $reservation): bool
    {
        return $user->isLibrarian();
    }
}
