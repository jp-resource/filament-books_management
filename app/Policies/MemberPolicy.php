<?php

namespace App\Policies;

use App\Models\Member;
use App\Models\User;

class MemberPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isLibrarian();
    }

    public function view(User $user, Member $member): bool
    {
        return $user->isLibrarian();
    }

    public function create(User $user): bool
    {
        return $user->isLibrarian();
    }

    public function update(User $user, Member $member): bool
    {
        return $user->isLibrarian();
    }

    public function delete(User $user, Member $member): bool
    {
        return $user->isAdmin();
    }

    public function suspend(User $user, Member $member): bool
    {
        return $user->isLibrarian();
    }

    public function reactivate(User $user, Member $member): bool
    {
        return $user->isLibrarian();
    }
}
