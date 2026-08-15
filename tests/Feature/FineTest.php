<?php

use App\Actions\WaiveFine;
use App\Enums\FineStatus;
use App\Models\Fine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create(['role' => 'admin']);
    $this->actingAs($this->user);
});

test('an outstanding fine can be waived', function () {
    $fine = Fine::factory()->create(['status' => FineStatus::Outstanding]);

    $waived = app(WaiveFine::class)->handle($fine);

    expect($waived->status)->toBe(FineStatus::Waived);
    expect($waived->waived_at)->not->toBeNull();
});

test('a paid fine cannot be waived', function () {
    $fine = Fine::factory()->create(['status' => FineStatus::Paid]);

    app(WaiveFine::class)->handle($fine);
})->throws(ValidationException::class);

test('an already waived fine cannot be waived again', function () {
    $fine = Fine::factory()->create(['status' => FineStatus::Waived]);

    app(WaiveFine::class)->handle($fine);
})->throws(ValidationException::class);
