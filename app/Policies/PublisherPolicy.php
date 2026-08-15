<?php

namespace App\Policies;

use App\Models\Publisher;
use App\Models\User;

class PublisherPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isLibrarian();
    }

    public function view(User $user, Publisher $publisher): bool
    {
        return $user->isLibrarian();
    }

    public function create(User $user): bool
    {
        return $user->isLibrarian();
    }

    public function update(User $user, Publisher $publisher): bool
    {
        return $user->isLibrarian();
    }

    public function delete(User $user, Publisher $publisher): bool
    {
        return $user->isAdmin();
    }
}
