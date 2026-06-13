<?php

use App\Services\Allocation\EqualSplitAllocation;

beforeEach(function () {
    $this->strategy = new EqualSplitAllocation;
});

it('splits an evenly divisible amount equally', function () {
    $shares = $this->strategy->split(900, [10, 20, 30]);

    expect($shares)->toBe([10 => 300, 20 => 300, 30 => 300]);
});

it('never loses a cent — shares always sum to the input', function (int $total, array $ids) {
    $shares = $this->strategy->split($total, $ids);

    expect(array_sum($shares))->toBe($total);
})->with([
    'remainder of 1' => [1000, [1, 2, 3]],
    'remainder of 2' => [1001, [1, 2, 3]],
    'single owner' => [777, [42]],
    'tiny amount, many owners' => [2, [1, 2, 3, 4, 5]],
    'zero' => [0, [1, 2, 3]],
    'large prime-ish' => [9999991, [1, 2, 3, 4, 5, 6, 7]],
]);

it('distributes leftover cents one-by-one, deterministically by id', function () {
    // 1000 / 3 = 333 each, remainder 1 -> the lowest id gets the extra cent.
    $shares = $this->strategy->split(1000, [30, 10, 20]);

    expect($shares)->toBe([10 => 334, 20 => 333, 30 => 333]);
});

it('gives a stable, repeatable result for the same input', function () {
    $a = $this->strategy->split(1001, [5, 3, 9, 1]);
    $b = $this->strategy->split(1001, [5, 3, 9, 1]);

    expect($a)->toBe($b);
});

it('rejects an empty set of owners', function () {
    $this->strategy->split(100, []);
})->throws(InvalidArgumentException::class);

it('rejects a negative amount', function () {
    $this->strategy->split(-1, [1, 2]);
})->throws(InvalidArgumentException::class);
