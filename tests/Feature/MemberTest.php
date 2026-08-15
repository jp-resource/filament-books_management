<?php

use App\Actions\ReactivateMember;
use App\Actions\SuspendMember;
use App\Enums\MemberStatus;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create(['role' => 'admin']);
    $this->actingAs($this->user);
});

test('an active member can be suspended', function () {
    $member = Member::factory()->create(['status' => MemberStatus::Active]);

    $suspended = app(SuspendMember::class)->handle($member);

    expect($suspended->status)->toBe(MemberStatus::Suspended);
});

test('a suspended member cannot be suspended again', function () {
    $member = Member::factory()->create(['status' => MemberStatus::Suspended]);

    app(SuspendMember::class)->handle($member);
})->throws(ValidationException::class);

test('a suspended member can be reactivated', function () {
    $member = Member::factory()->create(['status' => MemberStatus::Suspended]);

    $reactivated = app(ReactivateMember::class)->handle($member);

    expect($reactivated->status)->toBe(MemberStatus::Active);
});

test('an active member cannot be reactivated', function () {
    $member = Member::factory()->create(['status' => MemberStatus::Active]);

    app(ReactivateMember::class)->handle($member);
})->throws(ValidationException::class);
