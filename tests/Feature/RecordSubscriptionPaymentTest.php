<?php

use App\Actions\RecordSubscriptionPayment;
use App\Models\Instructor;
use App\Models\LedgerEntry;
use App\Models\Subscription;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->action = app(RecordSubscriptionPayment::class);
    $this->instructors = Instructor::factory(3)->create();
});

it('creates an active subscription with the right term length', function () {
    $sub = $this->action->handle(
        studentId: 1,
        plan: 'annual',
        amountCents: 20000,
        instructorIds: $this->instructors->pluck('id')->all(),
        startsAt: Carbon::parse('2026-01-01'),
    );

    expect($sub->status)->toBe(Subscription::STATUS_ACTIVE)
        ->and($sub->total_days)->toBe(365)
        ->and($sub->starts_at->toDateString())->toBe('2026-01-01')
        ->and($sub->ends_at->toDateString())->toBe('2026-12-31');
});

it('splits the payment into platform cut and instructor pool, losing nothing', function () {
    $sub = $this->action->handle(
        studentId: 1,
        plan: 'monthly',
        amountCents: 2000,
        instructorIds: $this->instructors->pluck('id')->all(),
    );

    // 30% platform cut, floored; the rest is the instructor pool.
    expect($sub->platform_pool_cents)->toBe(600)
        ->and($sub->instructor_pool_cents)->toBe(1400)
        ->and($sub->platform_pool_cents + $sub->instructor_pool_cents)->toBe(2000);
});

it('floors the platform cut so a rounding cent favours the instructors', function () {
    // 30% of 999 = 299.7 -> platform floored to 299, instructors keep 700.
    $sub = $this->action->handle(
        studentId: 1,
        plan: 'monthly',
        amountCents: 999,
        instructorIds: $this->instructors->pluck('id')->all(),
    );

    expect($sub->platform_pool_cents)->toBe(299)
        ->and($sub->instructor_pool_cents)->toBe(700);
});

it('links every instructor to the subscription', function () {
    $sub = $this->action->handle(
        studentId: 1,
        plan: 'monthly',
        amountCents: 2000,
        instructorIds: $this->instructors->pluck('id')->all(),
    );

    expect($sub->instructors()->count())->toBe(3);
});

it('writes no ledger rows at payment time — everything starts in escrow', function () {
    $this->action->handle(
        studentId: 1,
        plan: 'monthly',
        amountCents: 2000,
        instructorIds: $this->instructors->pluck('id')->all(),
    );

    expect(LedgerEntry::count())->toBe(0);
});

it('rejects a subscription with no instructors', function () {
    $this->action->handle(
        studentId: 1,
        plan: 'monthly',
        amountCents: 2000,
        instructorIds: [],
    );
})->throws(InvalidArgumentException::class);
