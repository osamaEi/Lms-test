<?php

namespace App\Console\Commands;

use App\Services\Payout\ReconcilePayouts;
use Illuminate\Console\Command;

/**
 * Periodically resolves payouts left in limbo — provider timeouts (in_doubt)
 * and payouts stuck in processing from a crashed worker — by checking their
 * true status with the provider. Safe to run on a tight schedule.
 */
class ReconcilePayoutsCommand extends Command
{
    protected $signature = 'payouts:reconcile';

    protected $description = 'Resolve in-doubt and stuck payouts against the provider. Safe to re-run.';

    public function handle(ReconcilePayouts $reconcile): int
    {
        $this->info('Reconciling unresolved payouts ...');

        $reconcile->run();

        $this->info('Done.');

        return self::SUCCESS;
    }
}
