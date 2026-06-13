<?php

namespace App\Services\Payment;

interface PaymentProvider
{
    /**
     * Attempt to pay out $amountCents under an idempotency key. A well-behaved
     * provider treats the key as the unit of money movement: calling pay()
     * again with the same key must never move money twice — it returns the
     * original outcome instead.
     */
    public function pay(string $idempotencyKey, int $amountCents): PaymentResult;

    /**
     * Discover the true, settled status of a key after the fact — used to
     * resolve a timeout, where the caller can't tell from pay() alone whether
     * the money actually moved.
     *
     * @return string one of PaymentResult::SUCCESS / FAILED
     */
    public function checkStatus(string $idempotencyKey): string;
}
