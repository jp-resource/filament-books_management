<?php

namespace App\Actions;

use App\Enums\MemberStatus;
use App\Models\Member;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReactivateMember
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    public function handle(Member $member): Member
    {
        if ($member->status === MemberStatus::Active) {
            throw ValidationException::withMessages([
                'member' => 'Member is already active.',
            ]);
        }

        return DB::transaction(function () use ($member): Member {
            $member->update(['status' => MemberStatus::Active]);

            $this->audit->record(
                action: 'member_reactivated',
                target: $member,
                metadata: [
                    'member_id' => $member->id,
                    'member_code' => $member->member_code,
                ],
            );

            return $member->fresh();
        });
    }
}
