<?php

namespace App\Actions;

use App\Models\LedgerEntry;
use App\Models\Subscription;
use App\Services\Earnings\AccrueEarnings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;


class RefundSubscription
{
    public function __construct(
        private readonly AccrueEarnings $accrue,
    ) {}

    public function handle(Subscription $subscription, ?Carbon $asOf = null): RefundResult
    {
        if ($subscription->status === Subscription::STATUS_REFUNDED) {
            throw new RuntimeException("Subscription {$subscription->id} is already refunded.");
        }

        $asOf = ($asOf ?? Carbon::today())->startOfDay();

        return DB::transaction(function () use ($subscription, $asOf) {

            $this->accrue->upTo($asOf);

            $earned = (int) LedgerEntry::query()
                ->where('subscription_id', $subscription->id)
                ->where('type', LedgerEntry::TYPE_EARNING)
                ->sum('amount_cents');

            $refund = $subscription->amount_cents - $earned;

            $subscription->update(['status' => Subscription::STATUS_REFUNDED]);

            return new RefundResult(refundCents: $refund, earnedCents: $earned);
        });
    }
}
