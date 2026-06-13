<?php

namespace App\Livewire;

use App\Actions\RefundSubscription;
use App\Models\LedgerEntry;
use App\Models\Subscription;
use App\Services\Earnings\AccrueEarnings;
use Illuminate\Support\Carbon;
use Livewire\Component;

/**
 * Lets a student look up their subscriptions and refund one mid-term. Before
 * rendering it accrues earnings up to today, so the "earned vs. still in
 * escrow" figures shown are current — which also makes the escrow->earned
 * model visible live in a demo. Refunding delegates entirely to
 * RefundSubscription (only the unearned escrow is returned).
 */
class StudentSubscriptions extends Component
{
    public ?array $lastRefund = null;

    public function refund(int $subscriptionId, RefundSubscription $action): void
    {
        // Scope to the logged-in student so nobody can refund someone else's sub.
        $subscription = Subscription::where('id', $subscriptionId)
            ->where('student_id', auth()->id())
            ->firstOrFail();

        $result = $action->handle($subscription);

        $this->lastRefund = [
            'id' => $subscription->id,
            'refund' => $result->refundCents,
            'earned' => $result->earnedCents,
        ];

        session()->flash('refunded',
            'Refunded $'.$this->dollars($result->refundCents)." of unearned escrow on subscription #{$subscription->id}. "
            .'$'.$this->dollars($result->earnedCents).' was already earned and stays with the creators.');
    }

    private function dollars(int $cents): string
    {
        return number_format($cents / 100, 2);
    }

    public function render(AccrueEarnings $accrue)
    {
        // Keep the displayed earned/escrow figures up to the minute.
        $accrue->upTo(Carbon::today());

        $rows = Subscription::with('instructors:id,name')
            ->where('student_id', auth()->id())
            ->latest('id')
            ->get()
            ->map(function (Subscription $sub) {
                $earned = (int) LedgerEntry::where('subscription_id', $sub->id)
                    ->where('type', LedgerEntry::TYPE_EARNING)
                    ->sum('amount_cents');

                $daysElapsed = min(
                    $sub->total_days,
                    max(0, Carbon::parse($sub->starts_at)->diffInDays(Carbon::today()) + 1)
                );

                return [
                    'model' => $sub,
                    'earned' => $earned,
                    'escrow' => $sub->amount_cents - $earned,
                    'daysElapsed' => $daysElapsed,
                ];
            });

        return view('livewire.student-subscriptions', [
            'rows' => $rows,
        ]);
    }
}
