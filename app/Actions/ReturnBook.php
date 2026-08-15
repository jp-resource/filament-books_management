<?php

namespace App\Actions;

use App\Enums\BookCopyStatus;
use App\Enums\FineStatus;
use App\Enums\LoanStatus;
use App\Enums\ReservationStatus;
use App\Events\BookReturned;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Reservation;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturnBook
{
    public const DAILY_FINE_RATE = 0.50;

    public function __construct(
        private readonly AuditService $audit,
    ) {}

    public function handle(BookCopy $bookCopy, ?float $overrideFineAmount = null): Loan
    {
        return DB::transaction(function () use ($bookCopy, $overrideFineAmount): Loan {
            $loan = Loan::where('book_copy_id', $bookCopy->id)
                ->where('status', LoanStatus::Active->value)
                ->lockForUpdate()
                ->first();

            if ($loan === null) {
                throw ValidationException::withMessages([
                    'book_copy' => 'No active loan found for this book copy.',
                ]);
            }

            $lockedCopy = BookCopy::lockForUpdate()->find($bookCopy->id);

            $isOverdue = $loan->due_date < now()->toDateString();
            $fineAmount = $overrideFineAmount;

            if ($isOverdue && $fineAmount === null) {
                $fineAmount = $this->calculateFine($loan);
            }

            $loan->update([
                'returned_at' => now(),
                'status' => LoanStatus::Returned,
            ]);

            $lockedCopy->update(['status' => BookCopyStatus::Available]);

            if ($fineAmount !== null && $fineAmount > 0) {
                $loan->fines()->create([
                    'member_id' => $loan->member_id,
                    'amount' => $fineAmount,
                    'reason' => 'overdue',
                    'status' => FineStatus::Outstanding,
                ]);
            }

            $this->allocateReservationIfPending($lockedCopy);

            BookReturned::dispatch($loan);

            $this->audit->record(
                action: 'loan_returned',
                target: $loan,
                metadata: [
                    'book_copy_id' => $lockedCopy->id,
                    'overdue' => $isOverdue,
                    'fine_amount' => $fineAmount,
                ],
            );

            return $loan->fresh();
        });
    }

    private function calculateFine(Loan $loan): float
    {
        $overdueDays = $loan->due_date->startOfDay()->diffInDays(now()->startOfDay());

        return round(max(0, $overdueDays) * self::DAILY_FINE_RATE, 2);
    }

    private function allocateReservationIfPending(BookCopy $bookCopy): void
    {
        $reservation = Reservation::where('book_id', $bookCopy->book_id)
            ->where('status', ReservationStatus::Pending->value)
            ->orderBy('reserved_at')
            ->lockForUpdate()
            ->first();

        if ($reservation === null) {
            return;
        }

        $reservation->update([
            'book_copy_id' => $bookCopy->id,
            'status' => ReservationStatus::Fulfilled,
            'fulfilled_at' => now(),
        ]);

        $bookCopy->update(['status' => BookCopyStatus::Reserved]);
    }
}
