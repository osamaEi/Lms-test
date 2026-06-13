<?php

namespace App\Models;

use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_REFUNDED = 'refunded';

    public const STATUS_EXPIRED = 'expired';

    public const PLAN_DAYS = [
        'monthly' => 30,
        'quarterly' => 90,
        'annual' => 365,
    ];

    protected $fillable = [
        'student_id',
        'plan',
        'amount_cents',
        'platform_pool_cents',
        'instructor_pool_cents',
        'total_days',
        'starts_at',
        'ends_at',
        'status',
    ];

    protected $casts = [
        'amount_cents' => 'integer',
        'platform_pool_cents' => 'integer',
        'instructor_pool_cents' => 'integer',
        'total_days' => 'integer',
        'starts_at' => 'date',
        'ends_at' => 'date',
    ];

    public function instructors(): BelongsToMany
    {
        return $this->belongsToMany(Instructor::class, 'subscription_instructors');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }
}
