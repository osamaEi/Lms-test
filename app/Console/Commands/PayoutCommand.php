<?php

namespace App\Console\Commands;

use App\Jobs\ProcessPayoutJob;
use App\Repositories\LedgerRepository;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;


class PayoutCommand extends Command
{
    protected $signature = 'payouts:run {--period= : Payout period as Y-m, defaults to the current month}';

    protected $description = 'Queue a payout job for every instructor with a positive balance. Safe to re-run.';

    public function handle(LedgerRepository $ledger): int
    {
        $period = $this->option('period') ?: Carbon::now()->format('Y-m');

        $this->info("Queueing payouts for {$period} ...");

        $count = 0;
        $ledger->eachInstructorWithPositiveBalance(1000, function (array $instructorIds) use ($period, &$count) {
            foreach ($instructorIds as $instructorId) {
                ProcessPayoutJob::dispatch($instructorId, $period);
                $count++;
            }
        });

        $this->info("Queued {$count} payout job(s).");

        return self::SUCCESS;
    }
}
