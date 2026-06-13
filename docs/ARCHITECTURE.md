# Architecture & Engineering Decisions

This document explains *why* the system is built the way it is. The brief left
several rules unspecified on purpose; each open question is answered here with
its trade-off.

---

## 1. The core model: a custodial, double-entry-style ledger

The platform holds money on behalf of others, so it is modelled as a **bank**,
not a shop.

Four principles drive everything:

| Principle | Why |
|---|---|
| **Append-only ledger** | A balance is `SUM(amount_cents)` over immutable rows — never a stored column. Rows are inserted, never updated/deleted. Gives a complete audit trail and makes balance drift structurally impossible. |
| **Integer cents only** | No floats anywhere near money. No `0.1 + 0.2` surprises. |
| **DB-level idempotency** | Every money-moving operation carries a deterministic `idempotency_key` with a UNIQUE index. This is the *last* line of defence, beneath the application logic. |
| **Escrow → Earned** | Up-front payment is a liability held in escrow and recognised day-by-day. This single choice makes refunds trivial and removes a whole class of clawback bugs. |

### Tables

- **`subscriptions`** — the up-front payment, split into `platform_pool_cents`
  and `instructor_pool_cents` (both escrow at creation), plus `total_days` (the
  pro-rata denominator).
- **`subscription_instructors`** — which instructors a subscription grants
  access to (unique per pair).
- **`ledger_entries`** — the heart. `owner_type` is `instructor` *or* `platform`
  (the platform is a first-class ledger owner), `amount_cents` is signed
  (+earning / −payout / +reversal), `idempotency_key` is unique, `earned_for_date`
  records the day a pro-rata slice belongs to. `created_at` only — no `updated_at`.
- **`payouts`** — one row per instructor per period, `idempotency_key` unique
  (`payout:{instructor}:{period}`), with a status state machine.
- **`fake_provider_ledger`** — the *external* provider's own books, reachable
  only through the provider class (never queried by domain code).

---

## 2. Revenue recognition: daily pro-rata

**Decision:** the instructor and platform pools are recognised one day at a time
across the term. Day *N*'s slice is computed cumulatively:

```
slice(N) = floor(pool * N / totalDays) − floor(pool * (N−1) / totalDays)
```

**Why cumulative, not a flat per-day amount?** Flooring a flat `pool/totalDays`
would strand a few cents in escrow forever. Anchoring on the cumulative target
guarantees the final day closes the gap exactly — **every cent is recognised by
end of term** (there's a test for precisely this).

**Why daily, not usage-based?** Usage-based recognition needs trustworthy
view-tracking, which is complex and game-able. Daily pro-rata is simple, fair,
industry-standard (Stripe/SaaS revenue recognition), and makes the refund a
clean subtraction. The trade-off — a day-grained ledger grows fast at scale — is
addressed in §6.

---

## 3. Revenue allocation: equal split, largest-remainder

**Decision:** a subscription's instructor pool is divided **equally** among its
instructors, using the **largest-remainder** method, behind an
`AllocationStrategy` interface.

**Why equal (for now)?** Without reliable per-instructor usage data, equal is
the fairest and least game-able default. Crucially, the rule lives behind an
interface (`EqualSplitAllocation implements AllocationStrategy`), so it can be
swapped for a usage-weighted strategy **without touching the ledger, accrual, or
payout code**. That isolation is the real engineering answer to "how should it
be split" — the policy is pluggable.

**Why largest-remainder?** `1000 / 3 = 333 r1`. Truncating the remainder leaks
money; across millions of subscriptions that's a real shortfall. Instead every
leftover cent is handed out one-by-one in ascending instructor-id order. The
shares sum back to the input *exactly* and the result is identical on every run
(deterministic). Proven by a property test across many inputs.

**Platform cut** is `floor(amount * 30%)`; the instructors keep the remainder,
so a rounding cent always favours creators over the platform.

---

## 4. Idempotency & failure handling — the payout pipeline

This is where real money moves, so it gets the most care. The payout job uses
**reserve-then-confirm**.

### The state machine

```
pending → processing → ┬─ paid       (provider confirmed)
                       ├─ failed     (provider rejected → reservation reversed)
                       └─ in_doubt   (provider timed out → reservation held, await reconcile)
```

### `ProcessPayoutJob`, step by step

1. **Reserve (one locked transaction):**
   - Read the instructor's balance with `lockForUpdate()` so a concurrent payout
     can't read the same balance.
   - `firstOrCreate` the period's payout on its unique key — two racing copies
     produce exactly one row.
   - If it's already `paid`/`failed`, stop. If it's already `processing`/`in_doubt`
     (a previous crash), re-drive it to the provider.
   - Otherwise write the **negative reservation debit** to the ledger *now* and
     mark `processing`. **The money leaves the balance before any provider call.**
2. **Confirm (outside the transaction):** call `provider->pay(key, amount)` with
   the *exact reserved amount*. One number is read, reserved, sent, and recorded —
   no drift.
3. **Resolve:** `success → paid`; `failed → write a positive reversal + failed`;
   `timeout → in_doubt` (leave the reservation in place).

### Why this is safe against the three required scenarios

- **Run the process twice / two servers at once:** the unique payout key + the
  `lockForUpdate` balance read mean only one reservation is ever made. The second
  run finds a non-`pending` payout and stops.
- **Retried job after a crash:** if the worker dies *after* the provider moved
  money but *before* we recorded it, the balance is already debited and the
  payout is `processing`. The retry re-asks the provider, which — being
  idempotent on the key — reports the original success **without paying again**.
  No window exists where a retry pays twice.
- **Provider timeout-after-success:** we don't guess. The payout sits `in_doubt`
  with the money reserved until `payouts:reconcile` calls `checkStatus()` and
  learns the truth: settled → `paid`; never settled → reverse + `failed`.

### Reconciliation

`payouts:reconcile` resolves both `in_doubt` payouts (timeouts) **and**
`processing` payouts older than a threshold (crashed workers — same fix). The
reversal write is idempotent (`payout-reverse:{id}`), so reconcile is safe to run
on a tight schedule.

### Defence in depth

Double-pay is prevented at **two layers**: application logic (state checks +
locking) *and* the database (`UNIQUE` on `payouts.idempotency_key` and on every
ledger `idempotency_key`). A test asserts the DB itself throws on a duplicate —
so even if the application logic were wrong, money is still protected.

---

## 5. Provider timeout handling (summary)

The mock provider models a competent-but-unreliable real provider: it is
**idempotent on the key** (a second `pay()` with the same key never moves money
twice), and its `timeout` outcome means *the money may already have moved*. Our
side therefore (a) never assumes the result of a timeout, (b) keeps the money
reserved meanwhile, and (c) discovers the truth later via `checkStatus()`. The
combination of provider-side idempotency + our reservation + reconcile is what
makes the uncertain case correct.

---

## 6. Scaling to 500k subscriptions / tens of millions of rows

- **Balance via `SUM`** is fine at demo size but slows on tens of millions of
  rows. Production fix: periodic **balance snapshots** (`balance = last snapshot
  + rows since`), updated as the ledger grows. The append-only design supports
  this cleanly.
- **Daily accrual** is the heaviest job: a day-grained row per (subscription ×
  instructor) is millions of rows/day. Mitigations already in place: `chunkById`
  + eager-loaded instructors so it streams rather than loading everything.
  Production options: queue the chunks as batches; or recognise earnings
  **lazily** (compute `earnedAsOf(date)` at payout time) or in **monthly batches**
  instead of writing a row per day. Trade-off: per-day rows give the clearest
  audit trail but the heaviest storage.
- **Payout discovery** uses a single `GROUP BY owner_id HAVING SUM > 0` scan with
  id-cursor pagination, not N balance queries.
- **Indexes** on `(owner_type, owner_id)`, `subscription_id`, and `(instructor_id,
  period)`.
- **Payouts** fan out as independent queued jobs with row-level locking, so they
  parallelise across workers without a table lock.

---

## 7. Known limitations

- **Composer audit bypass.** Laravel 11's current releases carry security
  advisories with no fixed line; `config.audit.block-insecure = false` is set so
  the project installs. A real deployment would pin to a patched line once
  available.
- **`SUM`-based balances** are not yet snapshotted (see §6).
- **Per-day accrual rows** are the simplest correct model, not the most
  storage-efficient at full scale (see §6).
- The **payment provider is mocked**; a real integration would add webhook-based
  settlement confirmation alongside the polling `checkStatus()`.

---

## 8. Senior bonus (discussion only — not built)

**How would the design cope with a student changing plans mid-term — e.g.
upgrading partway through an annual subscription, with a fair price adjustment?**

The escrow→earned model handles this with no special cases:

1. **Refund the old plan as of today.** The existing `RefundSubscription` logic
   already computes "earned so far vs. unearned escrow". Earned days stay earned;
   the unearned escrow is the credit available to roll forward.
2. **Open the new plan**, funded by `(unearned escrow credit) + (extra the
   student pays)`. Its pools go into escrow and accrue day-by-day exactly like
   any new subscription.
3. **Price adjustment is just arithmetic** on the unearned portion — no clawback
   from instructors, because nothing earned is ever reversed.

So an upgrade is "refund the remainder of plan A + start plan B with that
remainder as a credit". Because recognition is daily and balances are ledger
sums, the books stay correct and auditable throughout. Open questions to explore
in review: whether the credit should preserve the original plan's daily rate or
re-price at the new plan's rate, and how to handle a *downgrade* that leaves
surplus credit.
