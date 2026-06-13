<?php

namespace App\Repositories;

use App\Models\LedgerEntry;
use Illuminate\Support\Carbon;

class EloquentLedgerRepository implements LedgerRepository
{
    public function record(string $idempotencyKey, array $attributes): bool
    {

        $now = Carbon::now();

        $affected = LedgerEntry::query()->insertOrIgnore([
            'idempotency_key' => $idempotencyKey,
            'owner_type' => $attributes['owner_type'],
            'owner_id' => $attributes['owner_id'] ?? null,
            'subscription_id' => $attributes['subscription_id'] ?? null,
            'type' => $attributes['type'],
            'amount_cents' => $attributes['amount_cents'],
            'earned_for_date' => $attributes['earned_for_date'] ?? null,
            'description' => $attributes['description'] ?? null,
            'created_at' => $now,
        ]);

        return $affected === 1;
    }

    public function balanceForInstructor(int $instructorId, bool $lock = false): int
    {
        $query = LedgerEntry::query()
            ->where('owner_type', LedgerEntry::OWNER_INSTRUCTOR)
            ->where('owner_id', $instructorId);

        if ($lock) {
            $query->lockForUpdate();
        }

        return (int) $query->sum('amount_cents');
    }

    public function existsByKey(string $idempotencyKey): bool
    {
        return LedgerEntry::query()
            ->where('idempotency_key', $idempotencyKey)
            ->exists();
    }

    public function eachInstructorWithPositiveBalance(int $chunkSize, callable $callback): void
    {

        $lastId = 0;

        do {
            $ids = LedgerEntry::query()
                ->where('owner_type', LedgerEntry::OWNER_INSTRUCTOR)
                ->where('owner_id', '>', $lastId)
                ->groupBy('owner_id')
                ->havingRaw('SUM(amount_cents) > 0')
                ->orderBy('owner_id')
                ->limit($chunkSize)
                ->pluck('owner_id')
                ->all();

            if ($ids !== []) {
                $callback($ids);
                $lastId = end($ids);
            }
        } while (count($ids) === $chunkSize);
    }
}
