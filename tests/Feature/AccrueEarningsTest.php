<?php

use App\Actions\RecordSubscriptionPayment;
use App\Models\Instructor;
use App\Models\LedgerEntry;
use App\Models\Subscription;
use App\Services\Earnings\AccrueEarnings;
use Illuminate\Support\Carbon;

function makeSubscription(array $instructorIds, string $plan = 'monthly', int $amount = 3000, string $startsAt = '2026-01-01')
{
    return app(RecordSubscriptionPayment::class)->handle(
        studentId: 1,
        plan: $plan,
        amountCents: $amount,
        instructorIds: $instructorIds,
        startsAt: Carbon::parse($startsAt),
    );
}

beforeEach(function () {
    $this->accrue = app(AccrueEarnings::class);
    $this->instructors = Instructor::factory(2)->create();
    $this->ids = $this->instructors->pluck('id')->all();
});

it('accrues one day of the pool per elapsed day, split across instructors', function () {
    // monthly 3000c, 30% platform -> instructor pool 2100c over 30 days = 70c/day.
    // 70c / 2 instructors = 35c each per day.
    makeSubscription($this->ids);

    // Run "as of" day 1 of the term.
    $this->accrue->upTo(Carbon::parse('2026-01-01'));

    $rows = LedgerEntry::where('type', LedgerEntry::TYPE_EARNING)
        ->where('owner_type', LedgerEntry::OWNER_INSTRUCTOR)->get();

    expect($rows)->toHaveCount(2)
        ->and($rows->sum('amount_cents'))->toBe(70);
});

it('also accrues the platform share each day', function () {
    makeSubscription($this->ids);

    $this->accrue->upTo(Carbon::parse('2026-01-01'));

    $platform = LedgerEntry::where('owner_type', LedgerEntry::OWNER_PLATFORM)
        ->where('type', LedgerEntry::TYPE_EARNING)->sum('amount_cents');

    // platform pool 900c / 30 days = 30c on day one.
    expect((int) $platform)->toBe(30);
});

it('is idempotent — running twice for the same day never double-accrues', function () {
    makeSubscription($this->ids);

    $this->accrue->upTo(Carbon::parse('2026-01-01'));
    $this->accrue->upTo(Carbon::parse('2026-01-01'));

    $instructorTotal = LedgerEntry::where('owner_type', LedgerEntry::OWNER_INSTRUCTOR)
        ->where('type', LedgerEntry::TYPE_EARNING)->sum('amount_cents');

    expect((int) $instructorTotal)->toBe(70);
});

it('catches up missed days when run later', function () {
    makeSubscription($this->ids);

    // Nothing ran for the first two days; run on day 3 should fill 3 days.
    $this->accrue->upTo(Carbon::parse('2026-01-03'));

    $instructorTotal = LedgerEntry::where('owner_type', LedgerEntry::OWNER_INSTRUCTOR)
        ->where('type', LedgerEntry::TYPE_EARNING)->sum('amount_cents');

    // 70c/day * 3 days = 210c.
    expect((int) $instructorTotal)->toBe(210);
});

it('never accrues beyond the subscription end date', function () {
    makeSubscription($this->ids, plan: 'monthly', amount: 3000, startsAt: '2026-01-01');

    // Run far past the 30-day term.
    $this->accrue->upTo(Carbon::parse('2027-01-01'));

    $instructorTotal = LedgerEntry::where('owner_type', LedgerEntry::OWNER_INSTRUCTOR)
        ->where('type', LedgerEntry::TYPE_EARNING)->sum('amount_cents');

    // The whole instructor pool, never more: 2100c.
    expect((int) $instructorTotal)->toBe(2100);
});

it('fully distributes the pool by end of term — no cent left in escrow', function () {
    makeSubscription($this->ids, plan: 'monthly', amount: 3000, startsAt: '2026-01-01');

    $this->accrue->upTo(Carbon::parse('2026-01-30'));

    $instructor = (int) LedgerEntry::where('owner_type', LedgerEntry::OWNER_INSTRUCTOR)->sum('amount_cents');
    $platform = (int) LedgerEntry::where('owner_type', LedgerEntry::OWNER_PLATFORM)->sum('amount_cents');

    // Everything paid in (3000c) is fully recognised, nothing lost.
    expect($instructor)->toBe(2100)
        ->and($platform)->toBe(900)
        ->and($instructor + $platform)->toBe(3000);
});

it('does not accrue for refunded subscriptions', function () {
    $sub = makeSubscription($this->ids);
    $sub->update(['status' => Subscription::STATUS_REFUNDED]);

    $this->accrue->upTo(Carbon::parse('2026-01-05'));

    expect(LedgerEntry::count())->toBe(0);
});
