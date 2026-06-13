# AI Usage

AI tools were used during this task. This document is an honest account of how,
what was generated vs. designed, and which decisions were mine.

## How AI was used

AI was used as a **fast pair-programmer and typist**, working phase-by-phase
against a plan I owned. The workflow was strictly:

1. I decided the architecture and the answer to each ambiguous business rule
   *first* (see ARCHITECTURE.md).
2. For each phase I wrote the test expectations (TDD), then used AI to draft the
   implementation to satisfy them.
3. I reviewed every file, corrected the design where the AI's first instinct was
   wrong, and ran the suite against **real MySQL** after each phase.

## Main prompts / workflow

- "Plan the build as discrete phases; each phase is test-first, then
  implementation, then run the suite before moving on."
- For each phase: "Here is the behaviour and the failing tests — implement the
  service/job to pass them, integer-cents only, append-only ledger."
- I repeatedly pushed back on correctness: e.g. challenging the first payout
  design until it became reserve-then-confirm.

## Fully generated vs. designed/modified by me

| Area | Ownership |
|---|---|
| Phase plan, sequencing, TDD discipline | **Mine** |
| All business-rule decisions (recognition, allocation, refund, platform cut) | **Mine** |
| Reserve-then-confirm payout design + state machine | **Mine** (AI's first draft debited *after* the provider call; I rejected it) |
| Largest-remainder split, accrual cumulative-slice math | Designed by me, drafted with AI, verified by property tests |
| Repository layer + interface boundaries | **Mine** (added to keep persistence swappable) |
| Boilerplate (migrations scaffolding, Filament resource skeleton, test plumbing) | AI-drafted, reviewed by me |
| Test *cases* (what to prove) | **Mine**; test *code* drafted with AI |

## Engineering decisions I personally made

- **Escrow → earned, day-by-day.** The single decision that makes refunds a
  subtraction instead of a clawback and removes negative-balance bugs.
- **Reserve-then-confirm**, with the debit written *inside the locked
  transaction, before* the provider call — so a crash mid-flight is safe.
- **Two-layer double-pay defence:** application logic *and* DB unique indexes,
  with a test that asserts the database itself rejects duplicates.
- **`in_doubt` state + reconcile that also sweeps stuck `processing`** — handling
  the crashed-worker case, not just the timeout case.
- **Platform as a first-class ledger owner**, recognised pro-rata, so the books
  balance and refunds are consistent across both pools.
- **AllocationStrategy interface** so the split rule is pluggable without
  touching money-recording code.

## AI suggestions I rejected

- Storing money as floats / decimals → replaced with integer cents throughout.
- A mutable `balance` column on instructors → replaced with `SUM(ledger)` so it
  can never drift, plus a snapshot plan for scale.
- Recording the payout debit *after* a successful provider call → moved it
  *before* (reservation), closing the crash-between-pay-and-record window.
- Relying on application checks alone for idempotency → backed by DB unique
  constraints as the last line of defence.

## What differentiates this from a typical AI-generated solution

A generic implementation tends to: store balances as a column, pay then record,
guard against double-pay only in code, and treat a timeout as either success or
failure. This solution instead treats the problem as a **custodial ledger** —
append-only, integer-cents, reserve-then-confirm, with idempotency enforced at
the database and an explicit `in_doubt` path for the "money may have moved"
case. The reasoning for each choice is written down (ARCHITECTURE.md) and backed
by tests that assert the failure behaviour, not just the happy path.
