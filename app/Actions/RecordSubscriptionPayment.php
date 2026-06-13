<?php

namespace App\Actions;

use App\Models\Subscription;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Takes a student's up-front payment and records the subscription it bought.
 *
 * Crucially, this writes NO ledger entries. At payment time the whole amount
 * is "in escrow" — a liability the platform owes, not yet earned by anyone.
 * Revenue is recognised day-by-day afterwards by the AccrueEarnings command.
 * That split (money in now, earned later) is what makes mid-term refunds a
 * simple subtraction instead of a clawback.
 */
class RecordSubscriptionPayment
{
    public function handle(
        int $studentId,
        string $plan,
        int $amountCents,
        array $instructorIds,
        ?Carbon $startsAt = null,
    ): Subscription {
        if ($instructorIds === []) {
            throw new InvalidArgumentException('A subscription must have at least one instructor.');
        }

        if (! isset(Subscription::PLAN_DAYS[$plan])) {
            throw new InvalidArgumentException("Unknown plan [{$plan}].");
        }

        if ($amountCents <= 0) {
            throw new InvalidArgumentException('Amount must be positive.');
        }

        $days = Subscription::PLAN_DAYS[$plan];
        $startsAt = ($startsAt ?? Carbon::today())->startOfDay();

        $platformPool = intdiv($amountCents * config('revenue.platform_cut_percent'), 100);
        $instructorPool = $amountCents - $platformPool;

        return DB::transaction(function () use (
            $studentId, $plan, $amountCents, $platformPool, $instructorPool, $days, $startsAt, $instructorIds
        ) {
            $subscription = Subscription::create([
                'student_id' => $studentId,
                'plan' => $plan,
                'amount_cents' => $amountCents,
                'platform_pool_cents' => $platformPool,
                'instructor_pool_cents' => $instructorPool,
                'total_days' => $days,
                'starts_at' => $startsAt->toDateString(),
                'ends_at' => $startsAt->copy()->addDays($days - 1)->toDateString(),
                'status' => Subscription::STATUS_ACTIVE,
            ]);

            $subscription->instructors()->attach(array_unique($instructorIds));

            return $subscription;
        });
    }
}
