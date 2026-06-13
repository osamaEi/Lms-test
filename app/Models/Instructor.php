<?php

namespace App\Models;

use Database\Factories\InstructorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Instructor extends Model
{
    /** @use HasFactory<InstructorFactory> */
    use HasFactory;

    protected $fillable = ['name', 'email'];

    public function subscriptions(): BelongsToMany
    {
        return $this->belongsToMany(Subscription::class, 'subscription_instructors');
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class);
    }

    public function ledgerEntries(): MorphMany
    {
        return $this->morphMany(LedgerEntry::class, 'owner', 'owner_type', 'owner_id', 'id')
            ->where('owner_type', LedgerEntry::OWNER_INSTRUCTOR);
    }

    /**
     * Current balance = SUM of every ledger row for this instructor.
     *
     * This is intentionally the only definition of "balance" in the system —
     * there is no stored balance column to drift out of sync. Earnings are
     * positive rows, payouts are negative rows, so the running total is what
     * the instructor is still owed.
     */
    public function balanceCents(): int
    {
        return (int) LedgerEntry::query()
            ->where('owner_type', LedgerEntry::OWNER_INSTRUCTOR)
            ->where('owner_id', $this->id)
            ->sum('amount_cents');
    }
}
