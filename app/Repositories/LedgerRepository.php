<?php

namespace App\Repositories;

use App\Models\LedgerEntry;

/**
 * The only doorway to the ledger. Business logic (actions, jobs) never touches
 * LedgerEntry directly — it goes through here. That keeps the append-only and
 * idempotency rules in one place and makes the persistence layer swappable.
 */
interface LedgerRepository
{
    /**
     * Append one immutable entry. Returns true if written, false if an entry
     * with the same idempotency_key already existed (the operation having
     * already happened). Never throws on a duplicate key — a replay is a
     * no-op, by design.
     *
     * @param  array<string,mixed>  $attributes
     */
    public function record(string $idempotencyKey, array $attributes): bool;

    /**
     * Sum of all entries for an instructor. When $lock is true the rows are
     * locked FOR UPDATE so a concurrent payout cannot read the same balance.
     * Must be called inside a transaction when locking.
     */
    public function balanceForInstructor(int $instructorId, bool $lock = false): int;

    public function existsByKey(string $idempotencyKey): bool;

    /**
     * Stream the ids of instructors whose summed ledger balance is positive,
     * in chunks, so a payout run scales to hundreds of thousands of owners
     * without materialising them all. $callback receives an array of ids.
     *
     * @param  callable(array<int>):void  $callback
     */
    public function eachInstructorWithPositiveBalance(int $chunkSize, callable $callback): void;
}
