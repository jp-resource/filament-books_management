<?php

use App\Actions\BorrowBook;
use App\Actions\ReturnBook;
use App\Enums\BookCopyStatus;
use App\Enums\FineStatus;
use App\Enums\LoanStatus;
use App\Enums\MemberStatus;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create(['role' => 'admin']);
    $this->actingAs($this->user);

    $this->member = Member::factory()->create();
    $this->bookCopy = BookCopy::factory()->create(['status' => BookCopyStatus::Available]);
});

test('a member can borrow an available book copy', function () {
    $loan = app(BorrowBook::class)->handle($this->member, $this->bookCopy, 14);

    expect($loan)->toBeInstanceOf(Loan::class);
    expect($loan->status)->toBe(LoanStatus::Active);
    expect($loan->member_id)->toBe($this->member->id);
    expect($loan->book_copy_id)->toBe($this->bookCopy->id);

    expect($this->bookCopy->fresh()->status)->toBe(BookCopyStatus::Borrowed);
});

test('an unavailable book copy cannot be borrowed', function () {
    $this->bookCopy->update(['status' => BookCopyStatus::Borrowed]);

    app(BorrowBook::class)->handle($this->member, $this->bookCopy, 14);
})->throws(ValidationException::class);

test('a suspended member cannot borrow', function () {
    $this->member->update(['status' => MemberStatus::Suspended]);

    app(BorrowBook::class)->handle($this->member, $this->bookCopy, 14);
})->throws(ValidationException::class);

test('a member cannot exceed the borrowing limit', function () {
    $copies = BookCopy::factory()->count(BorrowBook::MAX_ACTIVE_LOANS)->create(['status' => BookCopyStatus::Available]);

    foreach ($copies as $copy) {
        app(BorrowBook::class)->handle($this->member, $copy, 14);
    }

    // This one should exceed the limit.
    $extraCopy = BookCopy::factory()->create(['status' => BookCopyStatus::Available]);

    app(BorrowBook::class)->handle($this->member, $extraCopy, 14);
})->throws(ValidationException::class);

test('a borrowed book can be returned', function () {
    $loan = app(BorrowBook::class)->handle($this->member, $this->bookCopy, 14);

    $returnedLoan = app(ReturnBook::class)->handle($this->bookCopy);

    expect($returnedLoan->status)->toBe(LoanStatus::Returned);
    expect($returnedLoan->returned_at)->not->toBeNull();
    expect($this->bookCopy->fresh()->status)->toBe(BookCopyStatus::Available);
});

test('returning an overdue book creates a fine', function () {
    $loan = app(BorrowBook::class)->handle($this->member, $this->bookCopy, 14);

    // Make the loan overdue.
    $loan->update(['due_date' => now()->subDays(5)]);

    $returnedLoan = app(ReturnBook::class)->handle($this->bookCopy);

    $fine = $returnedLoan->fines()->first();
    expect($fine)->not->toBeNull();
    expect($fine->amount)->toBeGreaterThan(0);
    expect($fine->status)->toBe(FineStatus::Outstanding);
    expect($fine->reason)->toBe('overdue');
});

test('a book copy cannot be returned if not borrowed', function () {
    app(ReturnBook::class)->handle($this->bookCopy);
})->throws(ValidationException::class);

test('concurrent borrow attempts only one succeeds', function () {
    $member2 = Member::factory()->create();

    // Borrow from member1 first.
    $loan = app(BorrowBook::class)->handle($this->member, $this->bookCopy, 14);

    // Second attempt should fail — copy is already borrowed.
    expect(fn () => app(BorrowBook::class)->handle($member2, $this->bookCopy, 14))
        ->toThrow(ValidationException::class);
});
