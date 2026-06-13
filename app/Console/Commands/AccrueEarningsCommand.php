<?php

namespace App\Console\Commands;

use App\Services\Earnings\AccrueEarnings;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class AccrueEarningsCommand extends Command
{
    protected $signature = 'earnings:accrue {--date= : Accrue up to this date (Y-m-d), defaults to today}';

    protected $description = 'Recognise one day of revenue for every active subscription (escrow -> earned). Safe to re-run.';

    public function handle(AccrueEarnings $accrue): int
    {
        $asOf = $this->option('date')
            ? Carbon::parse($this->option('date'))
            : Carbon::today();

        $this->info("Accruing earnings up to {$asOf->toDateString()} ...");

        $accrue->upTo($asOf);

        $this->info('Done. Re-running for the same date is a no-op.');

        return self::SUCCESS;
    }
}
