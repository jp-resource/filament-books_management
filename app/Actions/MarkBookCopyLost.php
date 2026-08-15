<?php

namespace App\Actions;

use App\Enums\BookCopyStatus;
use App\Models\BookCopy;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarkBookCopyLost
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    public function handle(BookCopy $bookCopy): BookCopy
    {
        if ($bookCopy->status === BookCopyStatus::Lost || $bookCopy->status === BookCopyStatus::Retired) {
            throw ValidationException::withMessages([
                'book_copy' => 'This book copy is already lost or retired.',
            ]);
        }

        return DB::transaction(function () use ($bookCopy): BookCopy {
            $lockedCopy = BookCopy::lockForUpdate()->find($bookCopy->id);

            $lockedCopy->update(['status' => BookCopyStatus::Lost]);

            $this->audit->record(
                action: 'book_copy_lost',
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
