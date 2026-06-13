<?php

use App\Actions\RecordSubscriptionPayment;
use App\Actions\RefundSubscription;
use App\Models\Instructor;
use App\Models\LedgerEntry;
use App\Models\Subscription;
use App\Services\Earnings\AccrueEarnings;
use Illuminate\Support\Carbon;

function subscribe(array $ids, string $startsAt = '2026-01-01'): Subscription
{
    return app(RecordSubscriptionPayment::class)->handle(
        studentId: 1,
        plan: 'monthly',
        amountCents: 3000, // 30% platform => 900 platform / 2100 instructor pool
        instructorIds: $ids,
        startsAt: Carbon::parse($startsAt),
    );
}

beforeEach(function () {
    $this->refund = app(RefundSubscription::class);
    $this->accrue = app(AccrueEarnings::class);
    $this->instructors = Instructor::factory(2)->create();
    $this->ids = $this->instructors->pluck('id')->all();
});

it('refunds only the unearned escrow, leaving earned money with instructors', function () {
    $sub = subscribe($this->ids);

    // 10 days elapse and accrue. 70c/day instructor pool => 700c earned,
    // 1400c still in escrow. Platform: 30c/day => 300c earned, 600c escrow.
    $this->accrue->upTo(Carbon::parse('2026-01-10'));

    $result = $this->refund->handle($sub, asOf: Carbon::parse('2026-01-10'));

    // Refund = everything not yet earned by anyone.
    expect($result->refundCents)->toBe(1400 + 600)
        ->and($sub->fresh()->status)->toBe(Subscription::STATUS_REFUNDED);
});

it('never claws back money instructors already earned (no negative balances)', function () {
    $sub = subscribe($this->ids);
    $this->accrue->upTo(Carbon::parse('2026-01-10'));

    $balancesBefore = $this->instructors->map->balanceCents();

    $this->refund->handle($sub, asOf: Carbon::parse('2026-01-10'));

    foreach ($this->instructors as $i => $instructor) {
        expect($instructor->balanceCents())
            ->toBe($balancesBefore[$i])
            ->toBeGreaterThan(0);
    }
});

it('accrues up to the refund moment so the cut-off is exact', function () {
    $sub = subscribe($this->ids);
    // Nothing accrued yet; refund on day 5 should still recognise 5 days first.

    $this->refund->handle($sub, asOf: Carbon::parse('2026-01-05'));

    $instructorEarned = (int) LedgerEntry::where('owner_type', LedgerEntry::OWNER_INSTRUCTOR)
        ->where('type', LedgerEntry::TYPE_EARNING)->sum('amount_cents');

    // 5 days * 70c = 350c recognised before cutting off.
    expect($instructorEarned)->toBe(350);
});

it('refunds the whole amount when cancelled on day one before any accrual', function () {
    $sub = subscribe($this->ids);

    $result = $this->refund->handle($sub, asOf: Carbon::parse('2025-12-31')); // before start

    expect($result->refundCents)->toBe(3000);
});

it('conserves money: earned + refunded always equals what was paid', function () {
    $sub = subscribe($this->ids);
    $this->accrue->upTo(Carbon::parse('2026-01-14'));

    $result = $this->refund->handle($sub, asOf: Carbon::parse('2026-01-14'));

    $earned = (int) LedgerEntry::where('subscription_id', $sub->id)
        ->where('type', LedgerEntry::TYPE_EARNING)->sum('amount_cents');

    expect($earned + $result->refundCents)->toBe(3000);
});

it('refuses to refund an already-refunded subscription', function () {
    $sub = subscribe($this->ids);
    $this->refund->handle($sub, asOf: Carbon::parse('2026-01-05'));

    $this->refund->handle($sub->fresh(), asOf: Carbon::parse('2026-01-06'));
})->throws(RuntimeException::class);
