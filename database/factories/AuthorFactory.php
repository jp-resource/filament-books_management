<?php

namespace Database\Factories;

use App\Models\Author;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Author>
 */
class AuthorFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->name();

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'biography' => fake()->optional()->paragraph(),
            'birth_date' => fake()->optional()->date('Y-m-d', '-30 years'),
            'death_date' => null,
            'nationality' => fake()->optional()->country(),
        ];
    }
}
