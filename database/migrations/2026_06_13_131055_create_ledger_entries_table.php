<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The immutable, append-only ledger. This is the heart of the system.
     *
     * A balance is never stored as a column — it is always SUM(amount_cents)
     * over the rows for an owner. Rows are never updated or deleted; a
     * correction is a new row. This gives a complete, tamper-evident audit
     * trail and makes every money-moving operation naturally idempotent via
     * the unique idempotency_key.
     */
    public function up(): void
    {
        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();

            // Who the entry belongs to. The platform is a first-class ledger
            // owner too (owner_id is null for the platform).
            $table->enum('owner_type', ['instructor', 'platform']);
            $table->unsignedBigInteger('owner_id')->nullable();

            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();

            // earning      => money the owner accrued (positive)
            // payout       => money paid out to an instructor (negative)
            // payout_reversal => a failed/never-confirmed payout returned (positive)
            // rounding     => leftover-cent assignment (positive/negative)
            $table->enum('type', ['earning', 'payout', 'payout_reversal', 'rounding']);

            // Positive = owed to the owner, negative = deducted from the owner.
            $table->bigInteger('amount_cents');

            // The single last line of defence against double entries. Any
            // operation that must happen exactly once carries a deterministic
            // key; a duplicate insert fails on this unique index.
            $table->string('idempotency_key')->unique();

            // The day this entry was earned for (pro-rata accrual). Null for
            // non-accrual entries (payouts, reversals).
            $table->date('earned_for_date')->nullable();

            $table->string('description')->nullable();

            // Append-only: created_at only, no updated_at.
            $table->timestamp('created_at')->useCurrent();

            // Balance lookups are SUM over (owner_type, owner_id).
            $table->index(['owner_type', 'owner_id']);
            $table->index('subscription_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
    }
};
