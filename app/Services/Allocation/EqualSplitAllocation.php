<?php

namespace App\Services\Allocation;

use InvalidArgumentException;

class EqualSplitAllocation implements AllocationStrategy
{
    public function split(int $totalCents, array $instructorIds): array
    {
        if ($instructorIds === []) {
            throw new InvalidArgumentException('Cannot split between zero instructors.');
        }

        if ($totalCents < 0) {
            throw new InvalidArgumentException('Cannot split a negative amount.');
        }

        $ids = $instructorIds;
        sort($ids);

        $n = count($ids);
        $base = intdiv($totalCents, $n);
        $remainder = $totalCents % $n;

        $shares = [];
        foreach ($ids as $index => $id) {
            $shares[$id] = $base + ($index < $remainder ? 1 : 0);
        }

        return $shares;
    }
}
