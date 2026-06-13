<?php

namespace App\Actions;

final class RefundResult
{
    public function __construct(
        public readonly int $refundCents,
        public readonly int $earnedCents,
    ) {}
}
