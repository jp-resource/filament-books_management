<?php

namespace App\Actions;

use App\Enums\BookCopyStatus;
use App\Models\BookCopy;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarkBookCopyDamaged
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    public function handle(BookCopy $bookCopy): BookCopy
    {
        if ($bookCopy->status === BookCopyStatus::Lost || $bookCopy->status === BookCopyStatus::Retired) {
            throw ValidationException::withMessages([
                'book_copy' => 'Cannot mark a lost or retired copy as damaged.',
            ]);
        }

        return DB::transaction(function () use ($bookCopy): BookCopy {
            $lockedCopy = BookCopy::lockForUpdate()->find($bookCopy->id);

            $lockedCopy->update(['status' => BookCopyStatus::Damaged]);

            $this->audit->record(
                action: 'book_copy_damaged',
                target: $lockedCopy,
                metadata: [
                    'book_id' => $lockedCopy->book_id,
                    'barcode' => $lockedCopy->barcode,
                ],
            );

            return $lockedCopy->fresh();
        });
    }
}
