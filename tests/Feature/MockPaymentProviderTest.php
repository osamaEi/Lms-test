<?php

use App\Models\FakeProviderLedger;
use App\Services\Payment\MockPaymentProvider;
use App\Services\Payment\PaymentResult;

beforeEach(function () {
    $this->provider = new MockPaymentProvider;
});

it('only ever returns one of the three defined outcomes', function () {
    for ($i = 0; $i < 50; $i++) {
        $result = $this->provider->pay("k:{$i}", 1000);
        expect($result->status)->toBeIn([
            PaymentResult::SUCCESS,
            PaymentResult::FAILED,
            PaymentResult::TIMEOUT,
        ]);
    }
});

it('is idempotent: a second pay() with the same key never moves money twice', function () {
    // Force a settled key by paying until we get a non-failed outcome recorded.
    // Easiest deterministic path: settle one manually via the success branch
    // by retrying until the provider records it.
    $key = 'dup-key';
    do {
        $first = $this->provider->pay($key, 5000);
    } while ($first->isFailed()); // failed leaves nothing recorded; retry

    $ledgerCountAfterFirst = FakeProviderLedger::where('idempotency_key', $key)->count();

    $second = $this->provider->pay($key, 5000);

    expect($ledgerCountAfterFirst)->toBe(1)
        ->and(FakeProviderLedger::where('idempotency_key', $key)->count())->toBe(1)
        ->and($second->isSuccess())->toBeTrue();
});

it('reveals a timed-out-but-settled payment as success via checkStatus', function () {
    // A timeout means the money moved but we did not hear back — the row exists.
    FakeProviderLedger::create([
        'idempotency_key' => 'timed-out',
        'amount_cents' => 1000,
        'status' => 'paid',
        'reference' => 'ref-1',
    ]);

    expect($this->provider->checkStatus('timed-out'))->toBe(PaymentResult::SUCCESS);
});

it('reports an unknown key as failed via checkStatus', function () {
    expect($this->provider->checkStatus('never-seen'))->toBe(PaymentResult::FAILED);
});
