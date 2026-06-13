# Instructor Revenue Ledger — Career 180 Hiring Quest

The money core of an LMS: take subscription payments in, divide them between
the instructors a subscription gives access to, recognise that revenue
day-by-day, and pay instructors out through an unreliable external provider —
**accurately, and correctly even when things run twice, crash, or time out.**

> The brief values *correctness with money* and *failure handling* above feature
> count. This solution is deliberately small and focused on exactly those two
> things. See [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) for the reasoning
> behind every decision and [`docs/AI_USAGE.md`](docs/AI_USAGE.md) for how it
> was built.

---

## The one-paragraph mental model

This system is not a shop — it is a small **custodial ledger** (a bank). When a
student pays up front, that money is a **liability**, not yet anyone's revenue.
It sits in **escrow** and is **earned day-by-day** over the term. Every balance
is the **sum of an append-only ledger** — never a stored, mutable number.
Paying an instructor is **reserve-then-confirm**: the money leaves their balance
*before* we call the provider, so a crash or retry can never pay twice. All
amounts are **integer cents** — never floats.

---

## Requirements

- PHP 8.2+
- MySQL 5.7+ / MariaDB 10.4+
- Composer

## Setup

```bash
# 1. Install dependencies
composer install

# 2. Environment
cp .env.example .env
php artisan key:generate

# 3. Point .env at your MySQL database
#    DB_CONNECTION=mysql
#    DB_DATABASE=career180_lms
#    DB_USERNAME=root
#    DB_PASSWORD=

# 4. Create the databases (app + a separate one for tests)
#    CREATE DATABASE career180_lms;
#    CREATE DATABASE career180_lms_test;

# 5. Migrate + seed a realistic demo dataset
php artisan migrate:fresh --seed
```

Seeding creates a Filament admin (`admin@career180.test` / `password`), 8
instructors, 25 subscriptions (created through the real payment action and
back-dated so a portion of each term has elapsed), and accrues earnings up to
today.

## Running the money pipeline

```bash
# Recognise one day of revenue for every active subscription (idempotent).
# In production this runs nightly on a schedule.
php artisan earnings:accrue
php artisan earnings:accrue --date=2026-06-30   # catch up to a specific date

# Queue a payout job per instructor with a positive balance (safe to re-run).
php artisan payouts:run --period=2026-06

# Process the queued payout jobs.
php artisan queue:work --stop-when-empty

# Resolve provider timeouts (in_doubt) and crashed workers (stuck processing).
php artisan payouts:reconcile
```

Then explore the two surfaces:

- **`/admin`** — Filament admin (read-only). Log in with the seeded credentials
  to see each instructor's balance and payout history.
- **`/`** — a live dashboard of the ledger (instructors, active subscriptions,
  amount owed/paid, platform cut, payout statuses). Register or log in as a
  student to `/subscribe` and view `/my-subscriptions` with earned vs. escrow
  figures.

## Running the tests

```bash
php artisan test          # or: ./vendor/bin/pest
```

58 tests / 155 assertions. Test output evidence is saved at
[`docs/evidence/test-results.txt`](docs/evidence/test-results.txt).

The suite proves, among other things:

- **Running the payout process twice never double-pays.**
- **A retried job never double-pays.**
- **Unreliable provider responses (fail / timeout-after-success) never cause duplicate payments.**
- The largest-remainder split never loses or creates a cent.
- Daily accrual is idempotent and fully distributes the pool by end of term.
- A mid-term refund returns only unearned escrow — never claws back earned money.
- The DB unique constraint itself rejects a duplicate payout (last line of defence).
- The student-facing Livewire flow subscribes, shows earned vs. escrow figures, and refunds only unearned escrow.

---

## Key assumptions made (full reasoning in ARCHITECTURE.md)

| Question the brief left open | Decision |
|---|---|
| When is money *earned*? | **Daily pro-rata.** Each elapsed day moves one day's share from escrow to earned. |
| How is a payment split between instructors? | **Equally**, via largest-remainder, behind a swappable `AllocationStrategy`. |
| How are inexact splits handled? | **Largest remainder** — leftover cents handed out one-by-one by ascending id; nothing truncated. |
| Refund mid-term? | Refund **only the unearned escrow**. Earned money stays with instructors — no clawback, no negative balances. |
| Platform cut? | Recognised pro-rata too, as a first-class ledger owner. Floored, so a rounding cent favours instructors. |

## Project layout

```
app/
  Actions/           RecordSubscriptionPayment, RefundSubscription (+ RefundResult)
  Console/Commands/   earnings:accrue, payouts:run, payouts:reconcile
  Jobs/              ProcessPayoutJob  (reserve-then-confirm)
  Repositories/      LedgerRepository, PayoutRepository (+ Eloquent impls)
  Services/
    Allocation/      AllocationStrategy + EqualSplitAllocation
    Earnings/        AccrueEarnings
    Payment/         PaymentProvider + MockPaymentProvider + PaymentResult
    Payout/          ReconcilePayouts
  Livewire/          StudentSubscribe, StudentSubscriptions (student-facing flow)
  Filament/Resources/ InstructorResource (read-only admin: balances + payout history)
database/migrations/  subscriptions, ledger_entries, payouts, ...
tests/                Pest unit + feature suites
docs/                 ARCHITECTURE.md, AI_USAGE.md, evidence/
```

## Note on `composer.json`

Laravel 11's framework releases currently carry Composer security advisories
with no fixed line available, so `composer install` is blocked by the audit.
`config.audit.block-insecure = false` is set so the project installs. This is a
known limitation, documented in ARCHITECTURE.md, not an oversight.
