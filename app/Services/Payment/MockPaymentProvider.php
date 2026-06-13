<?php

namespace App\Services\Payment;

use App\Models\FakeProviderLedger;
use Illuminate\Support\Str;

class MockPaymentProvider implements PaymentProvider
{
    public function pay(string $idempotencyKey, int $amountCents): PaymentResult
    {

        $existing = FakeProviderLedger::where('idempotency_key', $idempotencyKey)->first();
        if ($existing !== null) {
            return PaymentResult::success($existing->reference);
        }

        return match (random_int(1, 3)) {
            1 => $this->settle($idempotencyKey, $amountCents),       // clean success
            2 => PaymentResult::failed(),                            // permanent failure
            3 => $this->settleButTimeout($idempotencyKey, $amountCents), // moved, but timed out
        };
    }

    public function checkStatus(string $idempotencyKey): string
    {

        return FakeProviderLedger::where('idempotency_key', $idempotencyKey)->exists()
            ? PaymentResult::SUCCESS
            : PaymentResult::FAILED;
    }

    private function settle(string $key, int $amount): PaymentResult
    {
        $reference = (string) Str::uuid();

        FakeProviderLedger::create([
            'idempotency_key' => $key,
            'amount_cents' => $amount,
            'status' => 'paid',
            'reference' => $reference,
        ]);

        return PaymentResult::success($reference);
    }

    private function settleButTimeout(string $key, int $amount): PaymentResult
    {
        FakeProviderLedger::create([
            'idempotency_key' => $key,
            'amount_cents' => $amount,
            'status' => 'paid',
            'reference' => (string) Str::uuid(),
        ]);

        return PaymentResult::timeout();
    }
}
