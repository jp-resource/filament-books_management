<?php

namespace App\Policies;

use App\Models\BookCopy;
use App\Models\User;

class BookCopyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isLibrarian();
    }

    public function view(User $user, BookCopy $bookCopy): bool
    {
        return $user->isLibrarian();
    }

    public function create(User $user): bool
    {
        return $user->isLibrarian();
    }

    public function update(User $user, BookCopy $bookCopy): bool
    {
        return $user->isLibrarian();
    }

    public function delete(User $user, BookCopy $bookCopy): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, BookCopy $bookCopy): bool
    {
        return $user->isAdmin();
    }

    public function borrow(User $user, BookCopy $bookCopy): bool
    {
        return $user->isLibrarian();
    }

    public function markLost(User $user, BookCopy $bookCopy): bool
    {
        return $user->isLibrarian();
    }

    public function markDamaged(User $user, BookCopy $bookCopy): bool
    {
        return $user->isLibrarian();
    }
}
