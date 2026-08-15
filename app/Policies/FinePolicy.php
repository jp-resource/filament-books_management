<?php

namespace App\Policies;

use App\Models\Fine;
use App\Models\User;

class FinePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isLibrarian();
    }

    public function view(User $user, Fine $fine): bool
    {
        return $user->isLibrarian();
    }

    /**
     * Fines are created by the ReturnBook action, not directly.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Fines should not be edited directly.
     * Use WaiveFine action.
     */
    public function update(User $user, Fine $fine): bool
    {
        return false;
    }

    public function delete(User $user, Fine $fine): bool
    {
        return $user->isAdmin();
    }

    public function waive(User $user, Fine $fine): bool
    {
        return $user->isLibrarian();
    }
}
