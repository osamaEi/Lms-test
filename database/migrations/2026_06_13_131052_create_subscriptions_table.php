<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->enum('plan', ['monthly', 'quarterly', 'annual']);

            // All money is stored as integer cents. Never float.
            $table->unsignedBigInteger('amount_cents');          // total paid up front
            $table->unsignedBigInteger('platform_pool_cents');   // platform's total share (escrow)
            $table->unsignedBigInteger('instructor_pool_cents'); // instructors' total share (escrow)

            $table->unsignedInteger('total_days'); // denominator for daily pro-rata accrual

            $table->date('starts_at');
            $table->date('ends_at');

            $table->enum('status', ['active', 'refunded', 'expired'])->default('active');

            $table->timestamps();

            $table->index('student_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
