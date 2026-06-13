<?php

namespace App\Services\Earnings;

use App\Models\LedgerEntry;
use App\Models\Subscription;
use App\Repositories\LedgerRepository;
use App\Services\Allocation\AllocationStrategy;
use Illuminate\Support\Carbon;

class AccrueEarnings
{
    public function __construct(
        private readonly LedgerRepository $ledger,
        private readonly AllocationStrategy $allocation,
    ) {}

    public function upTo(?Carbon $asOf = null): void
    {
        $asOf = ($asOf ?? Carbon::today())->startOfDay();

        Subscription::query()
            ->where('status', Subscription::STATUS_ACTIVE)
            ->where('starts_at', '<=', $asOf->toDateString())
            ->with('instructors:id')
            ->chunkById(1000, function ($subscriptions) use ($asOf) {
                foreach ($subscriptions as $subscription) {
                    $this->accrueSubscription($subscription, $asOf);
                }
            });
    }

    private function accrueSubscription(Subscription $subscription, Carbon $asOf): void
    {
        $instructorIds = $subscription->instructors->pluck('id')->all();
        if ($instructorIds === []) {
            return;
        }

        $start = $subscription->starts_at->copy()->startOfDay();
        $end = $subscription->ends_at->copy()->startOfDay();
        $through = $asOf->lessThan($end) ? $asOf : $end;

        $totalDays = $subscription->total_days;

        for ($day = $start->copy(), $n = 1; $day->lessThanOrEqualTo($through); $day->addDay(), $n++) {
            $this->accrueDay($subscription, $instructorIds, $day, $n, $totalDays);
        }
    }

    private function accrueDay(
        Subscription $subscription,
        array $instructorIds,
        Carbon $day,
        int $dayNumber,
        int $totalDays,
    ): void {
        $dateKey = $day->toDateString();

        $instructorDaily = $this->dailySlice($subscription->instructor_pool_cents, $dayNumber, $totalDays);
        $platformDaily = $this->dailySlice($subscription->platform_pool_cents, $dayNumber, $totalDays);

        if ($instructorDaily > 0) {
            $shares = $this->allocation->split($instructorDaily, $instructorIds);
            foreach ($shares as $instructorId => $cents) {
                if ($cents === 0) {
                    continue;
                }
                $this->ledger->record(
                    "earn:instructor:{$subscription->id}:{$instructorId}:{$dateKey}",
                    [
                        'owner_type' => LedgerEntry::OWNER_INSTRUCTOR,
                        'owner_id' => $instructorId,
                        'subscription_id' => $subscription->id,
                        'type' => LedgerEntry::TYPE_EARNING,
                        'amount_cents' => $cents,
                        'earned_for_date' => $dateKey,
                    ],
                );
            }
        }

        if ($platformDaily > 0) {
            $this->ledger->record(
                "earn:platform:{$subscription->id}:{$dateKey}",
                [
                    'owner_type' => LedgerEntry::OWNER_PLATFORM,
                    'owner_id' => null,
                    'subscription_id' => $subscription->id,
                    'type' => LedgerEntry::TYPE_EARNING,
                    'amount_cents' => $platformDaily,
                    'earned_for_date' => $dateKey,
                ],
            );
        }
    }

    private function dailySlice(int $pool, int $dayNumber, int $totalDays): int
    {
        $throughToday = intdiv($pool * $dayNumber, $totalDays);
        $throughYesterday = intdiv($pool * ($dayNumber - 1), $totalDays);

        return $throughToday - $throughYesterday;
    }
}
