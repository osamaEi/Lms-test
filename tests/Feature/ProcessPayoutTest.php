<?php

use App\Jobs\ProcessPayoutJob;
use App\Models\Instructor;
use App\Models\LedgerEntry;
use App\Models\Payout;
use App\Repositories\LedgerRepository;
use App\Repositories\PayoutRepository;
use App\Services\Payment\PaymentProvider;
use App\Services\Payment\PaymentResult;
use Tests\Support\FakePaymentProvider;

/** Give an instructor a positive balance by writing earning rows directly. */
function giveBalance(Instructor $instructor, int $cents): void
{
    LedgerEntry::create([
        'owner_type' => LedgerEntry::OWNER_INSTRUCTOR,
        'owner_id' => $instructor->id,
        'type' => LedgerEntry::TYPE_EARNING,
        'amount_cents' => $cents,
        'idempotency_key' => 'seed:'.$instructor->id.':'.uniqid(),
    ]);
}

function runPayout(Instructor $instructor, string $period = '2026-06'): void
{
    (new ProcessPayoutJob($instructor->id, $period))->handle(
        app(LedgerRepository::class),
        app(PayoutRepository::class),
        app(PaymentProvider::class),
    );
}

function useFakeProvider(FakePaymentProvider $fake): void
{
    app()->instance(PaymentProvider::class, $fake);
}

beforeEach(function () {
    $this->instructor = Instructor::factory()->create();
});

it('pays an instructor with a positive balance and zeroes their balance', function () {
    giveBalance($this->instructor, 5000);
    useFakeProvider((new FakePaymentProvider)->willReturn(PaymentResult::success('ref-1')));

    runPayout($this->instructor);

    $payout = Payout::first();
    expect($payout->status)->toBe(Payout::STATUS_PAID)
        ->and($payout->amount_cents)->toBe(5000)
        ->and($payout->provider_reference)->toBe('ref-1')
        ->and($this->instructor->balanceCents())->toBe(0);
});

it('skips an instructor with a zero or negative balance', function () {
    useFakeProvider((new FakePaymentProvider)->willReturn(PaymentResult::success('x')));

    runPayout($this->instructor);

    expect(Payout::count())->toBe(0);
});

it('reserves the balance BEFORE calling the provider (debit recorded on success)', function () {
    giveBalance($this->instructor, 3000);
    $fake = (new FakePaymentProvider)->willReturn(PaymentResult::success('ref-1'));
    useFakeProvider($fake);

    runPayout($this->instructor);

    $debit = LedgerEntry::where('type', LedgerEntry::TYPE_PAYOUT)->first();
    expect($debit->amount_cents)->toBe(-3000)
        ->and($fake->payCallCount())->toBe(1);
});

it('NEVER double-pays when the payout process runs twice', function () {
    giveBalance($this->instructor, 4000);
    useFakeProvider((new FakePaymentProvider)->willReturn(
        PaymentResult::success('ref-1'),
        PaymentResult::success('ref-2'), // would be used only if a 2nd pay happened
    ));

    runPayout($this->instructor);
    runPayout($this->instructor); // second run, same period

    expect(Payout::count())->toBe(1)
        ->and(LedgerEntry::where('type', LedgerEntry::TYPE_PAYOUT)->count())->toBe(1)
        ->and($this->instructor->balanceCents())->toBe(0);
});

it('NEVER double-pays when the same job is retried', function () {
    giveBalance($this->instructor, 4000);
    $fake = (new FakePaymentProvider)->willReturn(
        PaymentResult::success('ref-1'),
        PaymentResult::success('ref-2'),
    );
    useFakeProvider($fake);

    $job = new ProcessPayoutJob($this->instructor->id, '2026-06');
    $resolve = fn () => $job->handle(
        app(LedgerRepository::class),
        app(PayoutRepository::class),
        app(PaymentProvider::class),
    );

    $resolve();
    $resolve(); // retry of the very same job instance

    expect(Payout::count())->toBe(1)
        ->and(LedgerEntry::where('type', LedgerEntry::TYPE_PAYOUT)->count())->toBe(1);
});

it('restores the balance when the provider permanently fails', function () {
    giveBalance($this->instructor, 2500);
    useFakeProvider((new FakePaymentProvider)->willReturn(PaymentResult::failed()));

    runPayout($this->instructor);

    $payout = Payout::first();
    expect($payout->status)->toBe(Payout::STATUS_FAILED)
        // reservation reversed -> instructor is owed their money again
        ->and($this->instructor->balanceCents())->toBe(2500)
        ->and(LedgerEntry::where('type', LedgerEntry::TYPE_PAYOUT_REVERSAL)->count())->toBe(1);
});

it('leaves the balance reserved and the payout in_doubt on a timeout', function () {
    giveBalance($this->instructor, 2500);
    useFakeProvider((new FakePaymentProvider)->willReturn(PaymentResult::timeout()));

    runPayout($this->instructor);

    $payout = Payout::first();
    expect($payout->status)->toBe(Payout::STATUS_IN_DOUBT)
        // money stays reserved (deducted) until reconcile resolves the truth
        ->and($this->instructor->balanceCents())->toBe(0)
        ->and(LedgerEntry::where('type', LedgerEntry::TYPE_PAYOUT)->count())->toBe(1);
});

it('does not call the provider again when re-processing an already-paid payout', function () {
    giveBalance($this->instructor, 1000);
    $fake = (new FakePaymentProvider)->willReturn(
        PaymentResult::success('ref-1'),
        PaymentResult::success('ref-2'),
    );
    useFakeProvider($fake);

    runPayout($this->instructor);
    runPayout($this->instructor);

    expect($fake->payCallCount())->toBe(1);
});
