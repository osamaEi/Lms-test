<?php

use App\Http\Controllers\Auth\StudentAuthController;
use App\Livewire\StudentSubscribe;
use App\Livewire\StudentSubscriptions;
use App\Models\Instructor;
use App\Models\LedgerEntry;
use App\Models\Payout;
use App\Models\Subscription;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome', [
        'instructors' => Instructor::count(),
        'subscriptions' => Subscription::where('status', Subscription::STATUS_ACTIVE)->count(),
        'ledgerRows' => LedgerEntry::count(),
        'owedCents' => (int) LedgerEntry::where('owner_type', LedgerEntry::OWNER_INSTRUCTOR)->sum('amount_cents'),
        'paidCents' => abs((int) LedgerEntry::where('type', LedgerEntry::TYPE_PAYOUT)->sum('amount_cents')),
        'platformCents' => (int) LedgerEntry::where('owner_type', LedgerEntry::OWNER_PLATFORM)->sum('amount_cents'),
        'payouts' => Payout::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status')->all(),
    ]);
});

// Simple student auth.
Route::middleware('guest')->group(function () {
    Route::get('/login', [StudentAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [StudentAuthController::class, 'login']);
    Route::get('/register', [StudentAuthController::class, 'showRegister']);
    Route::post('/register', [StudentAuthController::class, 'register']);
});
Route::post('/logout', [StudentAuthController::class, 'logout']);

// Student-facing flow — requires login. The logged-in user IS the student.
Route::middleware('auth')->group(function () {
    Route::get('/subscribe', StudentSubscribe::class);
    Route::get('/my-subscriptions', StudentSubscriptions::class);
});
