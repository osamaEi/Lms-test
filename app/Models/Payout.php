<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payout extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_PAID = 'paid';

    public const STATUS_FAILED = 'failed';

    public const STATUS_IN_DOUBT = 'in_doubt';

    protected $fillable = [
        'instructor_id',
        'amount_cents',
        'status',
        'idempotency_key',
        'provider_reference',
        'period',
        'attempts',
    ];

    protected $casts = [
        'amount_cents' => 'integer',
        'attempts' => 'integer',
    ];

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }

    /**
     * Deterministic key: one payout per instructor per period. This string is
     * what the unique DB index enforces, and what we hand the payment provider
     * so its side is idempotent too.
     */
    public static function keyFor(int $instructorId, string $period): string
    {
        return "payout:{$instructorId}:{$period}";
    }
}
