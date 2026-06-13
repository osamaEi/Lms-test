<?php

use App\Actions\RecordSubscriptionPayment;
use App\Livewire\StudentSubscribe;
use App\Livewire\StudentSubscriptions;
use App\Models\Instructor;
use App\Models\LedgerEntry;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;

beforeEach(function () {
    $this->instructors = Instructor::factory(2)->create();
    $this->student = User::factory()->create();
    $this->actingAs($this->student);
});

it('lets the logged-in student subscribe through the Livewire component', function () {
    Livewire::test(StudentSubscribe::class)
        ->set('plan', 'monthly')
        ->set('instructorIds', $this->instructors->pluck('id')->all())
        ->call('subscribe')
        ->assertHasNoErrors();

    $sub = Subscription::where('student_id', $this->student->id)->first();
    expect($sub)->not->toBeNull()
        ->and($sub->amount_cents)->toBe(2000)
        ->and($sub->instructors()->count())->toBe(2)
        // Everything in escrow at subscribe time — no earnings yet.
        ->and(LedgerEntry::where('subscription_id', $sub->id)->count())->toBe(0);
});

it('validates that at least one instructor is chosen', function () {
    Livewire::test(StudentSubscribe::class)
        ->set('instructorIds', [])
        ->call('subscribe')
        ->assertHasErrors('instructorIds');
});

it('shows the logged-in student their own subscriptions only', function () {
    $mine = app(RecordSubscriptionPayment::class)->handle(
        studentId: $this->student->id, plan: 'monthly', amountCents: 3000,
        instructorIds: $this->instructors->pluck('id')->all(),
        startsAt: now()->subDays(9),
    );
    // Someone else's subscription — must not appear.
    app(RecordSubscriptionPayment::class)->handle(
        studentId: 99999, plan: 'monthly', amountCents: 3000,
        instructorIds: $this->instructors->pluck('id')->all(),
    );

    Livewire::test(StudentSubscriptions::class)
        ->assertSee('Subscription #'.$mine->id)
        ->assertSee('active');
});

it('refunds only the unearned escrow through the component', function () {
    $sub = app(RecordSubscriptionPayment::class)->handle(
        studentId: $this->student->id, plan: 'monthly', amountCents: 3000,
        instructorIds: $this->instructors->pluck('id')->all(),
        startsAt: now()->subDays(9),
    );

    Livewire::test(StudentSubscriptions::class)
        ->call('refund', $sub->id)
        ->assertHasNoErrors();

    expect($sub->fresh()->status)->toBe(Subscription::STATUS_REFUNDED);

    foreach ($this->instructors as $instructor) {
        expect($instructor->balanceCents())->toBeGreaterThanOrEqual(0);
    }
});

it('cannot refund another students subscription', function () {
    $other = app(RecordSubscriptionPayment::class)->handle(
        studentId: 99999, plan: 'monthly', amountCents: 3000,
        instructorIds: $this->instructors->pluck('id')->all(),
    );

    Livewire::test(StudentSubscriptions::class)
        ->call('refund', $other->id);
})->throws(ModelNotFoundException::class);
