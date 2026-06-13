<?php

namespace App\Repositories;

use App\Models\Payout;
use Illuminate\Support\Collection;

interface PayoutRepository
{
    /**
     * Get-or-create the single payout row for an instructor in a period,
     * keyed on the deterministic idempotency_key. Two concurrent callers can
     * race here; the unique index guarantees only one row is ever born.
     */
    public function firstOrCreateForPeriod(int $instructorId, string $period, int $amountCents): Payout;

    public function markProcessing(Payout $payout): void;

    public function markPaid(Payout $payout, string $providerReference): void;

    public function markFailed(Payout $payout): void;

    public function markInDoubt(Payout $payout): void;

    /** @return Collection<int,Payout> */
    public function needingReconciliation(int $stuckProcessingMinutes): Collection;
}
