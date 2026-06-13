<?php

namespace App\Services\Payout;

use App\Models\LedgerEntry;
use App\Models\Payout;
use App\Repositories\LedgerRepository;
use App\Repositories\PayoutRepository;
use App\Services\Payment\PaymentProvider;
use App\Services\Payment\PaymentResult;
use Illuminate\Support\Facades\DB;

/**
 * Resolves payouts whose true outcome we don't yet know:
 *
 *   - in_doubt:  the provider timed out. The money may or may not have moved;
 *                only a status check tells us.
 *   - processing past the threshold: a worker almost certainly crashed after
 *                reserving the balance but before recording the provider's
 *                answer. Same resolution path.
 *
 * For each, we ask the provider for the settled truth. If it paid, the
 * reservation already in the ledger stands and we just mark the payout paid.
 * If it never paid, we reverse the reservation (returning the money to the
 * instructor) and mark it failed. Both the reversal write and the status
 * transitions are idempotent, so reconcile can run as often as we like.
 */
class ReconcilePayouts
{
    public function __construct(
        private readonly LedgerRepository $ledger,
        private readonly PayoutRepository $payouts,
        private readonly PaymentProvider $provider,
    ) {}

    public function run(): void
    {
        $threshold = (int) config('revenue.stuck_processing_minutes');

        $this->payouts->needingReconciliation($threshold)->each(function (Payout $payout) {
            $truth = $this->provider->checkStatus($payout->idempotency_key);

            if ($truth === PaymentResult::SUCCESS) {
           
                $this->payouts->markPaid($payout, $payout->provider_reference ?? 'reconciled');

                return;
            }

            DB::transaction(function () use ($payout) {
                $this->ledger->record("payout-reverse:{$payout->id}", [
                    'owner_type' => LedgerEntry::OWNER_INSTRUCTOR,
                    'owner_id' => $payout->instructor_id,
                    'type' => LedgerEntry::TYPE_PAYOUT_REVERSAL,
                    'amount_cents' => $payout->amount_cents,
                    'description' => "Reversal of unconfirmed payout for {$payout->period}",
                ]);

                $this->payouts->markFailed($payout);
            });
        });
    }
}
