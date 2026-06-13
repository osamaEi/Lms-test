<?php

use App\Models\Instructor;
use App\Models\LedgerEntry;
use App\Models\Payout;
use App\Services\Payment\PaymentProvider;
use App\Services\Payment\PaymentResult;
use App\Services\Payout\ReconcilePayouts;
use Illuminate\Support\Carbon;
use Tests\Support\FakePaymentProvider;

/**
 * Build a payout that is mid-flight: amount reserved (negative debit written),
 * status set to whatever we're testing. This is exactly the state the job
 * leaves behind on a timeout or a crash.
 */
function reservedPayout(Instructor $instructor, int $cents, string $status): Payout
{
    // The instructor first earned the money...
    LedgerEntry::create([
        'owner_type' => LedgerEntry::OWNER_INSTRUCTOR,
        'owner_id' => $instructor->id,
        'type' => LedgerEntry::TYPE_EARNING,
        'amount_cents' => $cents,
        'idempotency_key' => "earn:test:{$instructor->id}",
    ]);

    // ...then the payout job reserved (debited) it before the provider call.
    LedgerEntry::create([
        'owner_type' => LedgerEntry::OWNER_INSTRUCTOR,
        'owner_id' => $instructor->id,
        'type' => LedgerEntry::TYPE_PAYOUT,
        'amount_cents' => -$cents,
        'idempotency_key' => "payout-reserve:test:{$instructor->id}",
    ]);

    return Payout::create([
        'instructor_id' => $instructor->id,
        'amount_cents' => $cents,
        'status' => $status,
        'idempotency_key' => Payout::keyFor($instructor->id, '2026-06'),
        'period' => '2026-06',
        'attempts' => 1,
    ]);
}

function reconcile(FakePaymentProvider $fake): void
{
    app()->instance(PaymentProvider::class, $fake);
    app(ReconcilePayouts::class)->run();
}

beforeEach(function () {
    $this->instructor = Instructor::factory()->create();
});

it('confirms an in_doubt payout the provider actually settled', function () {
    $payout = reservedPayout($this->instructor, 3000, Payout::STATUS_IN_DOUBT);

    reconcile((new FakePaymentProvider)->statusIs(PaymentResult::SUCCESS));

    // The money really moved; balance stays debited, payout becomes paid.
    expect($payout->fresh()->status)->toBe(Payout::STATUS_PAID)
        ->and($this->instructor->balanceCents())->toBe(0);
});

it('reverses an in_doubt payout the provider never settled', function () {
    $payout = reservedPayout($this->instructor, 3000, Payout::STATUS_IN_DOUBT);

    reconcile((new FakePaymentProvider)->statusIs(PaymentResult::FAILED));

    // Money never moved; reservation is returned, instructor owed again.
    expect($payout->fresh()->status)->toBe(Payout::STATUS_FAILED)
        ->and($this->instructor->balanceCents())->toBe(3000)
        ->and(LedgerEntry::where('type', LedgerEntry::TYPE_PAYOUT_REVERSAL)->count())->toBe(1);
});

it('resolves a payout stuck in processing past the threshold (crashed worker)', function () {
    $payout = reservedPayout($this->instructor, 3000, Payout::STATUS_PROCESSING);
    // Make it look old enough to be considered crashed. A normal update() would
    // re-touch updated_at, so write it directly.
    Payout::query()->whereKey($payout->id)->update(['updated_at' => Carbon::now()->subHour()]);

    reconcile((new FakePaymentProvider)->statusIs(PaymentResult::SUCCESS));

    expect($payout->fresh()->status)->toBe(Payout::STATUS_PAID);
});

it('leaves a freshly processing payout alone (not yet past threshold)', function () {
    $payout = reservedPayout($this->instructor, 3000, Payout::STATUS_PROCESSING);
    // updated_at is "now" — a job is probably still working on it.

    reconcile((new FakePaymentProvider)->statusIs(PaymentResult::SUCCESS));

    expect($payout->fresh()->status)->toBe(Payout::STATUS_PROCESSING);
});

it('is idempotent — reconciling twice never reverses twice', function () {
    $payout = reservedPayout($this->instructor, 3000, Payout::STATUS_IN_DOUBT);

    $fake = (new FakePaymentProvider)->statusIs(PaymentResult::FAILED);
    reconcile($fake);
    reconcile($fake); // second pass: payout already failed, nothing to do

    expect(LedgerEntry::where('type', LedgerEntry::TYPE_PAYOUT_REVERSAL)->count())->toBe(1)
        ->and($this->instructor->balanceCents())->toBe(3000);
});
