<?php

namespace Database\Factories;

use App\Enums\BookCopyCondition;
use App\Enums\BookCopyStatus;
use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookCopy>
 */
class BookCopyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'barcode' => 'BC-'.fake()->unique()->numerify('####'),
            'acquisition_date' => fake()->optional()->date('Y-m-d', '-2 years'),
            'acquisition_cost' => fake()->optional()->randomFloat(2, 5, 100),
            'shelf' => fake()->optional()->bothify('??-##'),
            'location' => fake()->optional()->randomElement(['Main Floor', 'Second Floor', 'Basement']),
            'condition' => fake()->randomElement(BookCopyCondition::cases()),
            'status' => BookCopyStatus::Available,
        ];
    }
}
