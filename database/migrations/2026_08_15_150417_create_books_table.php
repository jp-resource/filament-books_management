<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('isbn', 20)->unique()->nullable();
            $table->foreignId('publisher_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            $table->string('edition')->nullable();
            $table->date('publication_date')->nullable();
            $table->string('language')->default('en');
            $table->unsignedSmallInteger('page_count')->nullable();
            $table->text('description')->nullable();
            $table->string('cover')->nullable();
            $table->timestamps();

            $table->index('publisher_id');
            $table->index('publication_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
