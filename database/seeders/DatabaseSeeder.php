<?php

namespace Database\Seeders;

use App\Actions\RecordSubscriptionPayment;
use App\Models\Instructor;
use App\Models\User;
use App\Services\Earnings\AccrueEarnings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    /**
     * Builds a realistic, fully-wired demo:
     *   - a Filament admin to log in with,
     *   - instructors and subscriptions created through the real payment action,
     *   - subscriptions backdated by varying amounts so accrual produces a
     *     spread of balances,
     *   - earnings accrued up to today.
     *
     * Payouts are intentionally NOT seeded — run `php artisan payouts:run`
     * (and a queue worker) to see the payout pipeline populate them live.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@career180.test',
            'password' => bcrypt('password'),
        ]);

        // A ready-to-use demo student. Log in with these to see the flow.
        $student = User::factory()->create([
            'name' => 'Demo Student',
            'email' => 'student@career180.test',
            'password' => bcrypt('password'),
        ]);

        $instructors = Instructor::factory(8)->create();
        $record = app(RecordSubscriptionPayment::class);

        $plans = [
            ['monthly', 2000],
            ['quarterly', 5400],
            ['annual', 20000],
        ];

        for ($i = 0; $i < 25; $i++) {
            [$plan, $amount] = $plans[array_rand($plans)];

            // Give the demo student a few of the subscriptions; the rest are
            // anonymous student ids, just to populate instructor balances.
            $studentId = $i < 3 ? $student->id : 1000 + $i;

            $record->handle(
                studentId: $studentId,
                plan: $plan,
                amountCents: $amount,
                instructorIds: $instructors->random(rand(1, 3))->pluck('id')->all(),
                // Backdate up to 60 days so a chunk of each term has elapsed.
                startsAt: Carbon::today()->subDays(rand(0, 60)),
            );
        }

        // Recognise everything earned up to today.
        app(AccrueEarnings::class)->upTo(Carbon::today());
    }
}
