<?php

namespace Database\Factories;

use App\Enums\LoanStatus;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Loan>
 */
class LoanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'book_copy_id' => BookCopy::factory(),
            'member_id' => Member::factory(),
            'borrowed_at' => now(),
            'due_date' => now()->addDays(14),
            'status' => LoanStatus::Active,
        ];
    }
}
