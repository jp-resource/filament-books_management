<?php

namespace App\Policies;

use App\Models\Loan;
use App\Models\User;

class LoanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isLibrarian();
    }

    public function view(User $user, Loan $loan): bool
    {
        return $user->isLibrarian();
    }

    /**
     * Loans should not be created directly via CRUD.
     * Use the BorrowBook action instead.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Loans should not be edited directly.
     * State changes happen through business operations (Return, Waive Fine).
     */
    public function update(User $user, Loan $loan): bool
    {
        return false;
    }

    public function delete(User $user, Loan $loan): bool
    {
        return $user->isAdmin();
    }

    public function return(User $user, Loan $loan): bool
    {
        return $user->isLibrarian();
    }
}
