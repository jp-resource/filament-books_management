<?php

namespace Database\Factories;

use App\Enums\FineStatus;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fine>
 */
class FineFactory extends Factory
{
    public function definition(): array
    {
        return [
            'loan_id' => Loan::factory(),
            'member_id' => Member::factory(),
            'amount' => fake()->randomFloat(2, 1, 50),
            'reason' => 'overdue',
            'status' => FineStatus::Outstanding,
        ];
    }
}
