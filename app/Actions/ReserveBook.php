<?php

namespace App\Actions;

use App\Enums\ReservationStatus;
use App\Events\ReservationCreated;
use App\Models\Book;
use App\Models\Member;
use App\Models\Reservation;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReserveBook
{
    public const RESERVATION_HOLD_DAYS = 7;

    public function __construct(
        private readonly AuditService $audit,
    ) {}

    public function handle(Member $member, Book $book): Reservation
    {
        $this->validateMember($member);
        $this->validateDuplicate($member, $book);

        return DB::transaction(function () use ($member, $book): Reservation {
            $reservation = Reservation::create([
                'book_id' => $book->id,
                'member_id' => $member->id,
                'reserved_at' => now(),
                'expiry_date' => now()->addDays(self::RESERVATION_HOLD_DAYS),
                'status' => ReservationStatus::Pending,
            ]);

            ReservationCreated::dispatch($reservation);

            $this->audit->record(
                action: 'reservation_created',
                target: $reservation,
                metadata: [
                    'book_id' => $book->id,
                    'member_id' => $member->id,
                ],
            );

            return $reservation;
        });
    }

    private function validateMember(Member $member): void
    {
        if (! $member->canBorrow()) {
            throw ValidationException::withMessages([
                'member' => "Member {$member->fullName()} is not eligible to reserve books.",
            ]);
        }
    }

    private function validateDuplicate(Member $member, Book $book): void
    {
        $exists = Reservation::where('member_id', $member->id)
            ->where('book_id', $book->id)
            ->where('status', ReservationStatus::Pending->value)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'book' => "Member {$member->fullName()} already has a pending reservation for this book.",
            ]);
        }
    }
}
