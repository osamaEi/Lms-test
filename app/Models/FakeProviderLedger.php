<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The external provider's *own* record of money it has moved. Our domain code
 * must never query this directly — only MockPaymentProvider touches it, the
 * same way a real provider's books are only reachable through its API.
 */
class FakeProviderLedger extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'fake_provider_ledger';

    protected $fillable = ['idempotency_key', 'amount_cents', 'status', 'reference'];

    protected $casts = ['amount_cents' => 'integer'];
}
