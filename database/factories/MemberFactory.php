<?php

namespace Database\Factories;

use App\Enums\MemberStatus;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    public function definition(): array
    {
        $firstName = fake()->firstName();
        $lastName = fake()->lastName();

        return [
            'member_code' => 'MBR-'.fake()->unique()->numerify('####'),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => fake()->boolean(70) ? fake()->unique()->safeEmail() : null,
            'phone' => fake()->optional()->phoneNumber(),
            'address' => fake()->optional()->address(),
            'membership_start_date' => fake()->date('Y-m-d', '-1 year'),
            'membership_expiry_date' => fake()->optional()->date('Y-m-d', '+1 year'),
            'status' => MemberStatus::Active,
        ];
    }
}
