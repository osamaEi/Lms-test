<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instructor_id')->constrained()->cascadeOnDelete();

            // Locked in at reservation time and never recomputed: the exact same
            // number is reserved, sent to the provider, and confirmed.
            $table->unsignedBigInteger('amount_cents');

            // pending    -> created, nothing reserved yet
            // processing -> balance reserved, provider call in flight
            // paid       -> provider confirmed success
            // failed     -> provider rejected; reservation reversed; safe to retry
            // in_doubt   -> provider timed out; reservation stays; await reconcile
            $table->enum('status', ['pending', 'processing', 'paid', 'failed', 'in_doubt'])
                ->default('pending');

            // "payout:{instructor}:{period}" — one payout per instructor per
            // period. The unique index is the DB-level guarantee against
            // double-pay, independent of any application logic.
            $table->string('idempotency_key')->unique();

            $table->string('provider_reference')->nullable();
            $table->string('period'); // e.g. "2026-06"
            $table->unsignedInteger('attempts')->default(0);

            $table->timestamps();

            $table->index(['instructor_id', 'period']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payouts');
    }
};
