<?php

namespace App\Actions;

use App\Enums\BookCopyStatus;
use App\Enums\ReservationStatus;
use App\Models\BookCopy;
use App\Models\Reservation;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AllocateReservedCopy
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    public function handle(Reservation $reservation, BookCopy $bookCopy): Reservation
    {
        return DB::transaction(function () use ($reservation, $bookCopy): Reservation {
            $lockedReservation = Reservation::lockForUpdate()->find($reservation->id);

            if ($lockedReservation === null || $lockedReservation->status !== ReservationStatus::Pending) {
                throw ValidationException::withMessages([
                    'reservation' => 'Only pending reservations can be allocated a copy.',
                ]);
            }

            $lockedCopy = BookCopy::lockForUpdate()->find($bookCopy->id);

            if ($lockedCopy === null || ! $lockedCopy->isBorrowable()) {
                throw ValidationException::withMessages([
                    'book_copy' => 'The selected book copy is not available.',
                ]);
            }

            if ($lockedCopy->book_id !== $lockedReservation->book_id) {
                throw ValidationException::withMessages([
                    'book_copy' => 'The book copy does not belong to the reserved book.',
                ]);
            }

            $lockedCopy->update(['status' => BookCopyStatus::Reserved]);

            $lockedReservation->update([
                'book_copy_id' => $lockedCopy->id,
                'status' => ReservationStatus::Fulfilled,
                'fulfilled_at' => now(),
            ]);

            $this->audit->record(
                action: 'reservation_allocated',
                target: $lockedReservation,
                metadata: [
                    'book_copy_id' => $lockedCopy->id,
                    'member_id' => $lockedReservation->member_id,
                ],
            );

            return $lockedReservation->fresh();
        });
    }
}
