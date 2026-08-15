<?php

namespace Database\Seeders;

use App\Enums\MemberStatus;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Member;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@books.test',
            'role' => 'admin',
        ]);

        User::factory()->create([
            'name' => 'Librarian',
            'email' => 'librarian@books.test',
            'role' => 'librarian',
        ]);

        $publishers = Publisher::factory(5)->create();
        $categories = Category::factory(8)->create();
        $authors = Author::factory(10)->create();

        $books = Book::factory(20)->recycle($publishers)->create();

        $books->each(function (Book $book) use ($authors, $categories): void {
            $book->authors()->attach($authors->random(rand(1, 3)));
            $book->categories()->attach($categories->random(rand(1, 3)));

            BookCopy::factory(rand(1, 4))->create([
                'book_id' => $book->id,
            ]);
        });

        Member::factory(15)->create();

        // Create some members with varied statuses.
        Member::factory(3)->create(['status' => MemberStatus::Suspended]);
        Member::factory(2)->create(['status' => MemberStatus::Expired]);
    }
}
