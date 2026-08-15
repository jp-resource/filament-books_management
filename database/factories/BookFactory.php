<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Publisher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'subtitle' => fake()->optional()->sentence(6),
            'isbn' => fake()->boolean(70) ? fake()->unique()->isbn13() : null,
            'publisher_id' => Publisher::factory(),
            'edition' => fake()->optional()->randomElement(['1st', '2nd', '3rd', 'Revised']),
            'publication_date' => fake()->optional()->date('Y-m-d', '-10 years'),
            'language' => fake()->randomElement(['en', 'es', 'fr', 'de']),
            'page_count' => fake()->optional()->numberBetween(100, 800),
            'description' => fake()->optional()->paragraphs(3, true),
            'cover' => null,
        ];
    }
}
