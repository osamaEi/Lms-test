<?php

namespace App\Services\Allocation;

interface AllocationStrategy
{
    public function split(int $totalCents, array $instructorIds): array;
}
