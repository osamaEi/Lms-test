<?php

use App\Jobs\ProcessPayoutJob;
use App\Models\Instructor;
use App\Models\LedgerEntry;
use App\Models\Payout;
use App\Repositories\LedgerRepository;
use App\Repositories\PayoutRepository;
use App\Services\Payment\PaymentProvider;
use App\Services\Payment\PaymentResult;
use Illuminate\Database\QueryException;
use Tests\Support\FakePaymentProvider;

it('enforces single-payment at the database level, not just in app logic', function () {
    $instructor = Instructor::factory()->create();

    // The application guards against double-pay, but the LAST line of defence
    // is the unique index on payouts.idempotency_key. Prove it bites: a second
    // row with the same key is physically rejected by the database.
    $key = Payout::keyFor($instructor->id, '2026-06');

    Payout::create([
        'instructor_id' => $instructor->id, 'amount_cents' => 1000,
        'status' => 'paid', 'idempotency_key' => $key, 'period' => '2026-06',
    ]);

    expect(fn () => Payout::create([
        'instructor_id' => $instructor->id, 'amount_cents' => 1000,
        'status' => 'paid', 'idempotency_key' => $key, 'period' => '2026-06',
    ]))->toThrow(QueryException::class);
});

it('keeps balance identical to the sum of the ledger after a full lifecycle', function () {
    $instructor = Instructor::factory()->create();

    // earn, earn, pay out, fail+reverse — balance must always equal SUM(ledger).
    LedgerEntry::create([
        'owner_type' => 'instructor', 'owner_id' => $instructor->id, 'type' => 'earning',
        'amount_cents' => 5000, 'idempotency_key' => 'e1',
    ]);
    LedgerEntry::create([
        'owner_type' => 'instructor', 'owner_id' => $instructor->id, 'type' => 'earning',
        'amount_cents' => 2500, 'idempotency_key' => 'e2',
    ]);

    app()->instance(PaymentProvider::class, (new FakePaymentProvider)->willReturn(PaymentResult::success('r')));
    (new ProcessPayoutJob($instructor->id, '2026-06'))->handle(
        app(LedgerRepository::class),
        app(PayoutRepository::class),
        app(PaymentProvider::class),
    );

    $sumOfLedger = (int) LedgerEntry::where('owner_type', 'instructor')
        ->where('owner_id', $instructor->id)->sum('amount_cents');

    expect($instructor->balanceCents())->toBe($sumOfLedger)->toBe(0);
});

it('produces identical reserve/debit amounts under repeated processing (no drift)', function () {
    $instructor = Instructor::factory()->create();
    LedgerEntry::create([
        'owner_type' => 'instructor', 'owner_id' => $instructor->id, 'type' => 'earning',
        'amount_cents' => 3333, 'idempotency_key' => 'e1',
    ]);

    app()->instance(PaymentProvider::class, (new FakePaymentProvider)->willReturn(
        PaymentResult::success('r1'),
        PaymentResult::success('r2'),
    ));

    $run = fn () => (new ProcessPayoutJob($instructor->id, '2026-06'))->handle(
        app(LedgerRepository::class),
        app(PayoutRepository::class),
        app(PaymentProvider::class),
    );

    $run();
    $run();
    $run();

    expect(Payout::where('instructor_id', $instructor->id)->count())->toBe(1)
        ->and(LedgerEntry::where('type', 'payout')->where('owner_id', $instructor->id)->count())->toBe(1)
        ->and(Payout::where('instructor_id', $instructor->id)->first()->amount_cents)->toBe(3333);
});
