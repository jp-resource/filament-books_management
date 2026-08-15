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
        Schema::create('book_copies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('barcode')->unique();
            $table->date('acquisition_date')->nullable();
            $table->decimal('acquisition_cost', 10, 2)->nullable();
            $table->string('shelf')->nullable();
            $table->string('location')->nullable();
            $table->string('condition')->default('good');
            $table->string('status')->default('available');
            $table->timestamps();

            $table->index('book_id');
            $table->index('status');
            // Partial unique index: a book copy may be retired, allow barcode reuse only via soft handling.
            $table->index(['location', 'shelf']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('book_copies');
    }
};
