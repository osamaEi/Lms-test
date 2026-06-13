<?php

namespace App\Jobs;

use App\Models\LedgerEntry;
use App\Models\Payout;
use App\Repositories\LedgerRepository;
use App\Repositories\PayoutRepository;
use App\Services\Payment\PaymentProvider;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class ProcessPayoutJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public function __construct(
        public readonly int $instructorId,
        public readonly string $period,
    ) {}

    public function handle(
        LedgerRepository $ledger,
        PayoutRepository $payouts,
        PaymentProvider $provider,
    ): void {
        $payout = $this->reserve($ledger, $payouts);

        if ($payout === null) {
            return;
        }

        $result = $provider->pay($payout->idempotency_key, $payout->amount_cents);

        match (true) {
            $result->isSuccess() => $payouts->markPaid($payout, $result->reference),
            $result->isFailed() => $this->reverse($ledger, $payouts, $payout),
            $result->isTimeout() => $payouts->markInDoubt($payout),
        };
    }

    private function reserve(LedgerRepository $ledger, PayoutRepository $payouts): ?Payout
    {
        return DB::transaction(function () use ($ledger, $payouts) {

            $balance = $ledger->balanceForInstructor($this->instructorId, lock: true);

            $payout = $payouts->firstOrCreateForPeriod($this->instructorId, $this->period, max($balance, 0));

            if (in_array($payout->status, [Payout::STATUS_PAID, Payout::STATUS_FAILED], true)) {
                return null;
            }

            if (in_array($payout->status, [Payout::STATUS_PROCESSING, Payout::STATUS_IN_DOUBT], true)) {
                return $payout;
            }

            if ($balance <= 0) {
                $payout->delete();

                return null;
            }

            $ledger->record("payout-reserve:{$payout->id}", [
                'owner_type' => LedgerEntry::OWNER_INSTRUCTOR,
                'owner_id' => $this->instructorId,
                'type' => LedgerEntry::TYPE_PAYOUT,
                'amount_cents' => -$payout->amount_cents,
                'description' => "Payout reservation for {$this->period}",
            ]);

            $payouts->markProcessing($payout);

            return $payout;
        });
    }

    private function reverse(LedgerRepository $ledger, PayoutRepository $payouts, Payout $payout): void
    {
        DB::transaction(function () use ($ledger, $payouts, $payout) {
            $ledger->record("payout-reverse:{$payout->id}", [
                'owner_type' => LedgerEntry::OWNER_INSTRUCTOR,
                'owner_id' => $this->instructorId,
                'type' => LedgerEntry::TYPE_PAYOUT_REVERSAL,
                'amount_cents' => $payout->amount_cents,
                'description' => "Reversal of failed payout for {$this->period}",
            ]);

            $payouts->markFailed($payout);
        });
    }
}
