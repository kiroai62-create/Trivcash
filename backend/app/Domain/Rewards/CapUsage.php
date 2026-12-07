<?php

declare(strict_types=1);

namespace App\Domain\Rewards;

final class CapUsage
{
    /** Values are what the user says they have already earned in the current cap period. null = unknown. */
    public function __construct(
        public readonly ?int $pointsUsed = null,
        public readonly ?int $cashbackUsedPaise = null,
    ) {}
}
