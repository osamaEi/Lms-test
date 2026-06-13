<?php

namespace App\Livewire;

use App\Actions\RecordSubscriptionPayment;
use App\Models\Instructor;
use App\Models\Subscription;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * Student-facing "subscribe" screen. It is a thin shell over the
 * RecordSubscriptionPayment action — the component validates input and hands
 * off; all money logic lives in the action. After paying it shows exactly what
 * happened (pools split, everything in escrow) so the flow is visible in a demo.
 */
class StudentSubscribe extends Component
{
    /** Plan prices in cents, shown to the student. */
    public const PRICES = [
        'monthly' => 2000,
        'quarterly' => 5400,
        'annual' => 20000,
    ];

    #[Validate('required|in:monthly,quarterly,annual')]
    public string $plan = 'monthly';

    /** @var array<int> */
    #[Validate('required|array|min:1')]
    public array $instructorIds = [];

    /** Result of the last successful subscription, for the confirmation panel. */
    public ?array $lastResult = null;

    public function priceCents(): int
    {
        return self::PRICES[$this->plan];
    }

    public function subscribe(RecordSubscriptionPayment $action): void
    {
        $this->validate();

        try {
            $subscription = $action->handle(
                studentId: auth()->id(),
                plan: $this->plan,
                amountCents: $this->priceCents(),
                instructorIds: $this->instructorIds,
            );
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['plan' => $e->getMessage()]);
        }

        $this->lastResult = [
            'id' => $subscription->id,
            'plan' => $subscription->plan,
            'amount' => $subscription->amount_cents,
            'platform' => $subscription->platform_pool_cents,
            'instructorPool' => $subscription->instructor_pool_cents,
            'days' => $subscription->total_days,
            'instructors' => Instructor::whereIn('id', $this->instructorIds)->pluck('name')->all(),
        ];

        $this->instructorIds = [];

        session()->flash('subscribed', "Subscription #{$subscription->id} created — all funds in escrow.");
    }

    public function render()
    {
        return view('livewire.student-subscribe', [
            'instructors' => Instructor::orderBy('name')->get(),
            'plans' => self::PRICES,
            'planDays' => Subscription::PLAN_DAYS,
        ]);
    }
}
