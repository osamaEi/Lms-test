<?php

namespace App\Repositories;

use App\Models\Payout;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class EloquentPayoutRepository implements PayoutRepository
{
    public function firstOrCreateForPeriod(int $instructorId, string $period, int $amountCents): Payout
    {
        return Payout::firstOrCreate(
            ['idempotency_key' => Payout::keyFor($instructorId, $period)],
            [
                'instructor_id' => $instructorId,
                'period' => $period,
                'amount_cents' => $amountCents,
                'status' => Payout::STATUS_PENDING,
            ],
        );
    }

    public function markProcessing(Payout $payout): void
    {
        $payout->update([
            'status' => Payout::STATUS_PROCESSING,
            'attempts' => $payout->attempts + 1,
        ]);
    }

    public function markPaid(Payout $payout, string $providerReference): void
    {
        $payout->update([
            'status' => Payout::STATUS_PAID,
            'provider_reference' => $providerReference,
        ]);
    }

    public function markFailed(Payout $payout): void
    {
        $payout->update(['status' => Payout::STATUS_FAILED]);
    }

    public function markInDoubt(Payout $payout): void
    {
        $payout->update(['status' => Payout::STATUS_IN_DOUBT]);
    }

    public function needingReconciliation(int $stuckProcessingMinutes): Collection
    {

        return Payout::query()
            ->where(function ($q) use ($stuckProcessingMinutes) {
                $q->where('status', Payout::STATUS_IN_DOUBT)
                    ->orWhere(function ($q2) use ($stuckProcessingMinutes) {
                        $q2->where('status', Payout::STATUS_PROCESSING)
                            ->where('updated_at', '<', Carbon::now()->subMinutes($stuckProcessingMinutes));
                    });
            })
            ->get();
    }
}
