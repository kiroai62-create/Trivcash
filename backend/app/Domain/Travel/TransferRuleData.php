<?php

declare(strict_types=1);

namespace App\Domain\Travel;

use DateTimeImmutable;

/**
 * A points transfer from a source programme to a target programme:
 * every $ratioFrom source points become $ratioTo target points.
 */
final class TransferRuleData
{
    public function __construct(
        public readonly int $id,
        public readonly string $fromProgramme,
        public readonly string $toProgramme,
        public readonly int $ratioFrom,
        public readonly int $ratioTo,
        public readonly int $minimumSourcePoints = 0,
        public readonly int $sourceMultiple = 1,
        public readonly ?int $feePaise = null,
        public readonly ?string $estimatedTime = null,
        public readonly bool $irreversible = true,
        public readonly ?string $sourceUrl = null,
        public readonly ?DateTimeImmutable $lastVerifiedAt = null,
        public readonly ?int $maxSourcePointsPerPeriod = null,
        public readonly ?string $limitPeriod = null,
    ) {
        if ($ratioFrom <= 0 || $ratioTo <= 0) {
            throw new \InvalidArgumentException('Transfer ratios must be positive.');
        }
        if ($sourceMultiple <= 0) {
            throw new \InvalidArgumentException('Transfer multiple must be positive.');
        }
    }

    /** Target points produced by transferring $source points (respecting multiples). */
    public function targetFor(int $source): int
    {
        $usable = intdiv($source, $this->sourceMultiple) * $this->sourceMultiple;
        if ($usable < $this->minimumSourcePoints) {
            return 0;
        }

        return intdiv($usable * $this->ratioTo, $this->ratioFrom);
    }

    /** Smallest valid source amount that yields at least $target points. */
    public function sourceNeededFor(int $target): int
    {
        if ($target <= 0) {
            return 0;
        }
        $raw = intdiv($target * $this->ratioFrom + $this->ratioTo - 1, $this->ratioTo);
        $raw = max($raw, $this->minimumSourcePoints);
        $multiple = $this->sourceMultiple;
        $source = intdiv($raw + $multiple - 1, $multiple) * $multiple;
        while ($this->targetFor($source) < $target) {
            $source += $multiple;
        }

        return $source;
    }

    public function ratioLabel(): string
    {
        return "{$this->ratioFrom} : {$this->ratioTo}";
    }
}
