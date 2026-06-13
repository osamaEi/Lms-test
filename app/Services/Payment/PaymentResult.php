<?php

namespace App\Services\Payment;

/**
 * The outcome of a single attempt to move money, as the caller perceives it.
 *
 *   SUCCESS  — the provider confirmed the money moved.
 *   FAILED   — the provider rejected it; nothing moved; safe to reverse.
 *   TIMEOUT  — we got no answer. The money MAY have moved. This is the
 *              dangerous case: the caller must not assume either way, and must
 *              resolve it later via checkStatus().
 */
final class PaymentResult
{
    public const SUCCESS = 'success';

    public const FAILED = 'failed';

    public const TIMEOUT = 'timeout';

    private function __construct(
        public readonly string $status,
        public readonly ?string $reference = null,
    ) {}

    public static function success(string $reference): self
    {
        return new self(self::SUCCESS, $reference);
    }

    public static function failed(): self
    {
        return new self(self::FAILED);
    }

    public static function timeout(): self
    {
        return new self(self::TIMEOUT);
    }

    public function isSuccess(): bool
    {
        return $this->status === self::SUCCESS;
    }

    public function isFailed(): bool
    {
        return $this->status === self::FAILED;
    }

    public function isTimeout(): bool
    {
        return $this->status === self::TIMEOUT;
    }
}
