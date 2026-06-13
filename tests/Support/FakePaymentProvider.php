<?php

namespace Tests\Support;

use App\Services\Payment\PaymentProvider;
use App\Services\Payment\PaymentResult;

/**
 * A scriptable PaymentProvider for tests. Instead of random outcomes it
 * returns whatever you queue, and records every call so a test can assert the
 * provider was hit exactly once. checkStatus() is likewise scriptable to model
 * "the money really did move" vs "it never did" when resolving a timeout.
 */
class FakePaymentProvider implements PaymentProvider
{
    /** @var array<int,PaymentResult> */
    private array $queue = [];

    private string $statusToReturn = PaymentResult::FAILED;

    /** @var array<int,array{key:string,amount:int}> */
    public array $payCalls = [];

    public function willReturn(PaymentResult ...$results): self
    {
        $this->queue = array_values($results);

        return $this;
    }

    public function statusIs(string $status): self
    {
        $this->statusToReturn = $status;

        return $this;
    }

    public function pay(string $idempotencyKey, int $amountCents): PaymentResult
    {
        $this->payCalls[] = ['key' => $idempotencyKey, 'amount' => $amountCents];

        return array_shift($this->queue) ?? PaymentResult::failed();
    }

    public function checkStatus(string $idempotencyKey): string
    {
        return $this->statusToReturn;
    }

    public function payCallCount(): int
    {
        return count($this->payCalls);
    }
}
