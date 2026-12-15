<?php

declare(strict_types=1);

namespace Flute\Modules\RenaCases\Domain;

use InvalidArgumentException;

/** Pure domain logic: selects a reward from positive integer weights only. */
final class WeightedRewardSelector
{
    /** @param list<array{id: int|string, weight: int, stock?: int|null, enabled?: bool}> $rewards */
    public function select(array $rewards): array
    {
        $eligible = [];
        $total = 0;
        foreach ($rewards as $reward) {
            if (($reward['enabled'] ?? true) !== true) continue;
            if (array_key_exists('stock', $reward) && $reward['stock'] !== null && $reward['stock'] < 1) continue;
            $weight = $reward['weight'] ?? 0;
            if (!is_int($weight) || $weight < 1) {
                throw new InvalidArgumentException('Reward weights must be positive integers.');
            }
            if ($total > PHP_INT_MAX - $weight) {
                throw new InvalidArgumentException('The total reward weight is too large.');
            }
            $total += $weight;
            $eligible[] = [$reward, $total];
        }
        if ($total === 0) throw new InvalidArgumentException('There are no eligible rewards.');

        $roll = random_int(1, $total);
        foreach ($eligible as [$reward, $upperBound]) {
            if ($roll <= $upperBound) return $reward;
        }
        throw new \LogicException('Reward selection reached an invalid state.');
    }

    /** @param list<array{weight:int, stock?:int|null, enabled?:bool}> $rewards */
    public function chances(array $rewards): array
    {
        $total = 0;
        foreach ($rewards as $reward) {
            if (($reward['enabled'] ?? true) && (!isset($reward['stock']) || $reward['stock'] === null || $reward['stock'] > 0)) {
                $weight = $reward['weight'] ?? 0;
                if (!is_int($weight) || $weight < 1 || $total > PHP_INT_MAX - $weight) {
                    throw new InvalidArgumentException('Eligible rewards need positive integer weights.');
                }
                $total += $weight;
            }
        }
        if ($total < 1) throw new InvalidArgumentException('There are no eligible rewards.');

        $result = [];
        foreach ($rewards as $index => $reward) {
            $eligible = ($reward['enabled'] ?? true) && (!isset($reward['stock']) || $reward['stock'] === null || $reward['stock'] > 0);
            $result[$index] = $eligible ? ($reward['weight'] / $total) : 0.0;
        }
        return $result;
    }
}
