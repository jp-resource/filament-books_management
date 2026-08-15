<?php

use App\Actions\CancelReservation;
use App\Actions\ReserveBook;
use App\Actions\ReturnBook;
use App\Enums\BookCopyStatus;
use App\Enums\LoanStatus;
use App\Enums\MemberStatus;
use App\Enums\ReservationStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create(['role' => 'admin']);
    $this->actingAs($this->user);

    $this->book = Book::factory()->create();
    $this->member = Member::factory()->create();
});

test('a member can reserve a book', function () {
    $reservation = app(ReserveBook::class)->handle($this->member, $this->book);

    expect($reservation)->toBeInstanceOf(Reservation::class);
    expect($reservation->status)->toBe(ReservationStatus::Pending);
    expect($reservation->book_id)->toBe($this->book->id);
    expect($reservation->member_id)->toBe($this->member->id);
});

test('a suspended member cannot reserve', function () {
    $this->member->update(['status' => MemberStatus::Suspended]);

    app(ReserveBook::class)->handle($this->member, $this->book);
})->throws(ValidationException::class);

test('a member cannot reserve the same book twice', function () {
    app(ReserveBook::class)->handle($this->member, $this->book);

    app(ReserveBook::class)->handle($this->member, $this->book);
})->throws(ValidationException::class);

test('a pending reservation can be cancelled', function () {
    $reservation = app(ReserveBook::class)->handle($this->member, $this->book);

    $cancelled = app(CancelReservation::class)->handle($reservation);

    expect($cancelled->status)->toBe(ReservationStatus::Cancelled);
    expect($cancelled->cancelled_at)->not->toBeNull();
});

test('a fulfilled reservation cannot be cancelled', function () {
    $reservation = app(ReserveBook::class)->handle($this->member, $this->book);
    $reservation->update(['status' => ReservationStatus::Fulfilled]);

    app(CancelReservation::class)->handle($reservation);
})->throws(ValidationException::class);

test('returning a book allocates it to a pending reservation', function () {
    $bookCopy = BookCopy::factory()->create([
        'book_id' => $this->book->id,
        'status' => BookCopyStatus::Borrowed,
    ]);

    $reservation = app(ReserveBook::class)->handle($this->member, $this->book);

    // Create a loan for the borrowed copy, then return it.
    $member2 = Member::factory()->create();
    $loan = Loan::create([
        'book_copy_id' => $bookCopy->id,
        'member_id' => $member2->id,
        'borrowed_at' => now(),
        'due_date' => now()->addDays(14),
        'status' => LoanStatus::Active,
    ]);

    app(ReturnBook::class)->handle($bookCopy);

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Fulfilled);
    expect($reservation->fresh()->book_copy_id)->toBe($bookCopy->id);
    expect($bookCopy->fresh()->status)->toBe(BookCopyStatus::Reserved);
});
