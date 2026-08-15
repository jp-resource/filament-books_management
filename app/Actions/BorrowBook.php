<?php

namespace App\Actions;

use App\Enums\BookCopyStatus;
use App\Enums\LoanStatus;
use App\Events\BookBorrowed;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Member;
use App\Services\AuditService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BorrowBook
{
    public const MAX_ACTIVE_LOANS = 5;

    public function __construct(
        private readonly AuditService $audit,
    ) {}

    /**
     * Borrow a book copy for a member.
     *
     * @param  positive-int  $loanDays
     *
     * @throws ValidationException
     * @throws ModelNotFoundException
     */
    public function handle(Member $member, BookCopy $bookCopy, int $loanDays = 14): Loan
    {
        $this->validateMember($member);
        $this->validateBorrowingLimit($member);

        return DB::transaction(function () use ($member, $bookCopy, $loanDays): Loan {
            // Lock the book copy to prevent concurrent borrows.
            $lockedCopy = BookCopy::lockForUpdate()->find($bookCopy->id);

            if ($lockedCopy === null || ! $lockedCopy->isBorrowable()) {
                throw ValidationException::withMessages([
                    'book_copy' => 'The selected book copy is not available for borrowing.',
                ]);
            }

            $loan = Loan::create([
                'book_copy_id' => $lockedCopy->id,
                'member_id' => $member->id,
                'borrowed_at' => now(),
                'due_date' => now()->addDays($loanDays),
                'status' => LoanStatus::Active,
            ]);

            $lockedCopy->update(['status' => BookCopyStatus::Borrowed]);

            BookBorrowed::dispatch($loan);

            $this->audit->record(
                action: 'loan_created',
                target: $loan,
                metadata: [
                    'book_copy_id' => $lockedCopy->id,
                    'member_id' => $member->id,
                    'due_date' => $loan->due_date->toDateString(),
                ],
            );

            return $loan;
        });
    }

    private function validateMember(Member $member): void
    {
        if (! $member->canBorrow()) {
            throw ValidationException::withMessages([
                'member' => "Member {$member->fullName()} is not eligible to borrow (status: {$member->status->value}).",
            ]);
        }
    }

    private function validateBorrowingLimit(Member $member): void
    {
        $activeLoansCount = $member->activeLoans()->count();

        if ($activeLoansCount >= self::MAX_ACTIVE_LOANS) {
            throw ValidationException::withMessages([
                'member' => "Member {$member->fullName()} has reached the borrowing limit of ".self::MAX_ACTIVE_LOANS.' active loans.',
            ]);
        }
    }
}
