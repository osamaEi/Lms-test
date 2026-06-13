<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Stands in for the *external* payment provider's own records — the money
     * that has actually moved on their side. Our application can only learn
     * the truth here through pay() / checkStatus(); it never reads it directly
     * in business logic. The unique key models a provider that is itself
     * idempotent: calling pay() twice with the same key moves money once.
     */
    public function up(): void
    {
        Schema::create('fake_provider_ledger', function (Blueprint $table) {
            $table->id();
            $table->string('idempotency_key')->unique();
            $table->unsignedBigInteger('amount_cents');
            $table->string('status'); // 'paid'
            $table->string('reference')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fake_provider_ledger');
    }
};
