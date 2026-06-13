<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One immutable line in the append-only ledger.
 *
 * Rows are inserted, never updated or deleted. The model disables updated_at
 * (the table has no such column) to reinforce that an entry, once written, is
 * a permanent fact.
 */
class LedgerEntry extends Model
{
    public const OWNER_INSTRUCTOR = 'instructor';

    public const OWNER_PLATFORM = 'platform';

    public const TYPE_EARNING = 'earning';

    public const TYPE_PAYOUT = 'payout';

    public const TYPE_PAYOUT_REVERSAL = 'payout_reversal';

    public const TYPE_ROUNDING = 'rounding';

    public const UPDATED_AT = null;

    protected $fillable = [
        'owner_type',
        'owner_id',
        'subscription_id',
        'type',
        'amount_cents',
        'idempotency_key',
        'earned_for_date',
        'description',
    ];

    protected $casts = [
        'amount_cents' => 'integer',
        'earned_for_date' => 'date',
    ];
}
