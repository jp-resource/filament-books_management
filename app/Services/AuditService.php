<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditService
{
    /**
     * @param  array<string, mixed>|null  $metadata
     */
    public function record(
        string $action,
        ?Model $target = null,
        ?array $metadata = null,
        ?User $actor = null,
    ): AuditLog {
        $actor = $actor ?? Auth::user();

        return AuditLog::create([
            'user_id' => $actor?->id,
            'actor_type' => $actor ? $actor::class : null,
            'actor_id' => $actor?->id,
            'action' => $action,
            'target_type' => $target ? $target::class : null,
            'target_id' => $target?->id,
            'metadata' => $metadata,
        ]);
    }
}
