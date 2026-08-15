<?php

namespace App\Actions;

use App\Enums\FineStatus;
use App\Models\Fine;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WaiveFine
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    public function handle(Fine $fine): Fine
    {
        if ($fine->status !== FineStatus::Outstanding) {
            throw ValidationException::withMessages([
                'fine' => 'Only outstanding fines can be waived.',
            ]);
        }

        return DB::transaction(function () use ($fine): Fine {
            $fine->update([
                'status' => FineStatus::Waived,
                'waived_at' => now(),
            ]);

            $this->audit->record(
                action: 'fine_waived',
                target: $fine,
                metadata: [
                    'loan_id' => $fine->loan_id,
                    'member_id' => $fine->member_id,
                    'amount' => $fine->amount,
                ],
            );

            return $fine->fresh();
        });
    }
}
