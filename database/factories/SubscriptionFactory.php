<?php

namespace Database\Factories;

use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Subscription>
 */
class SubscriptionFactory extends Factory
{
    /** Default plan prices in cents. */
    private const PRICES = [
        'monthly' => 2000,
        'quarterly' => 5400,
        'annual' => 20000,
    ];

    public function definition(): array
    {
        $plan = fake()->randomElement(['monthly', 'quarterly', 'annual']);
        $amount = self::PRICES[$plan];

        // Mirror the platform's 30% cut used by RecordSubscriptionPayment so
        // factory-built subscriptions are internally consistent with the
        // action path. floor() to the platform; the remainder funds creators.
        $platformPool = intdiv($amount * 30, 100);
        $instructorPool = $amount - $platformPool;

        $days = Subscription::PLAN_DAYS[$plan];
        $startsAt = Carbon::today();

        return [
            'student_id' => fake()->numberBetween(1, 500_000),
            'plan' => $plan,
            'amount_cents' => $amount,
            'platform_pool_cents' => $platformPool,
            'instructor_pool_cents' => $instructorPool,
            'total_days' => $days,
            'starts_at' => $startsAt->toDateString(),
            'ends_at' => $startsAt->copy()->addDays($days - 1)->toDateString(),
            'status' => Subscription::STATUS_ACTIVE,
        ];
    }
}
