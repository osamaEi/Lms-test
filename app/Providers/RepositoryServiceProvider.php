<?php

namespace App\Providers;

use App\Repositories\EloquentLedgerRepository;
use App\Repositories\EloquentPayoutRepository;
use App\Repositories\LedgerRepository;
use App\Repositories\PayoutRepository;
use App\Services\Allocation\AllocationStrategy;
use App\Services\Allocation\EqualSplitAllocation;
use App\Services\Payment\MockPaymentProvider;
use App\Services\Payment\PaymentProvider;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Bind domain interfaces to their concrete implementations so actions and
     * jobs depend only on the abstractions (repositories + allocation rule).
     */
    public function register(): void
    {
        $this->app->bind(LedgerRepository::class, EloquentLedgerRepository::class);
        $this->app->bind(PayoutRepository::class, EloquentPayoutRepository::class);
        $this->app->bind(AllocationStrategy::class, EqualSplitAllocation::class);
        $this->app->bind(PaymentProvider::class, MockPaymentProvider::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
