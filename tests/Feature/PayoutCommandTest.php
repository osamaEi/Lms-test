<?php

use App\Jobs\ProcessPayoutJob;
use App\Models\Instructor;
use App\Models\LedgerEntry;
use Illuminate\Support\Facades\Queue;

function earn(Instructor $instructor, int $cents): void
{
    LedgerEntry::create([
        'owner_type' => LedgerEntry::OWNER_INSTRUCTOR,
        'owner_id' => $instructor->id,
        'type' => LedgerEntry::TYPE_EARNING,
        'amount_cents' => $cents,
        'idempotency_key' => 'seed:'.$instructor->id.':'.uniqid(),
    ]);
}

it('dispatches a payout job for each instructor with a positive balance', function () {
    Queue::fake();

    $owed = Instructor::factory(3)->create();
    $owed->each(fn ($i) => earn($i, 1000));

    $this->artisan('payouts:run', ['--period' => '2026-06'])->assertSuccessful();

    Queue::assertPushed(ProcessPayoutJob::class, 3);
});

it('does not dispatch for instructors with a zero balance', function () {
    Queue::fake();

    $owed = Instructor::factory()->create();
    earn($owed, 1000);

    $flat = Instructor::factory()->create();
    earn($flat, 1000);
    earn($flat, -1000); // netted to zero

    Instructor::factory()->create(); // no ledger rows at all

    $this->artisan('payouts:run', ['--period' => '2026-06'])->assertSuccessful();

    Queue::assertPushed(ProcessPayoutJob::class, 1);
});

it('defaults the period to the current month when none is given', function () {
    Queue::fake();

    $owed = Instructor::factory()->create();
    earn($owed, 1000);

    $this->artisan('payouts:run')->assertSuccessful();

    Queue::assertPushed(ProcessPayoutJob::class, function (ProcessPayoutJob $job) {
        return $job->period === now()->format('Y-m');
    });
});
