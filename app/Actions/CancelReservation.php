<?php

namespace App\Actions;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelReservation
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    public function handle(Reservation $reservation): Reservation
    {
        if ($reservation->status !== ReservationStatus::Pending) {
            throw ValidationException::withMessages([
                'reservation' => 'Only pending reservations can be cancelled.',
            ]);
        }

        return DB::transaction(function () use ($reservation): Reservation {
            $reservation->update([
                'status' => ReservationStatus::Cancelled,
                'cancelled_at' => now(),
            ]);

            $this->audit->record(
                action: 'reservation_cancelled',
                target: $reservation,
                metadata: [
                    'book_id' => $reservation->book_id,
                    'member_id' => $reservation->member_id,
                ],
            );

            return $reservation->fresh();
        });
    }
}
