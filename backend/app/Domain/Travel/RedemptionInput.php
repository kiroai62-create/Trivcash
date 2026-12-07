<?php

declare(strict_types=1);

namespace App\Domain\Travel;

/**
 * Inputs for a cash-versus-points comparison. All amounts are totals for
 * all travellers, in paise. Points are in the target (airline/hotel)
 * programme's currency.
 */
final class RedemptionInput
{
    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_CACHED = 'cached';

    public const SOURCE_LIVE = 'live';

    /**
     * @param  string|null  $targetPointAltValuePaise  What one target point is worth to the user elsewhere (decimal string)
     * @param  string|null  $sourcePointAltValuePaise  What one source (card) point is worth elsewhere (decimal string)
     */
    public function __construct(
        public readonly int $cashPricePaise,
        public readonly int $pointsRequired,
        public readonly int $awardTaxesPaise,
        public readonly ?int $targetBalance = null,
        public readonly ?TransferRuleData $transfer = null,
        public readonly ?int $sourceBalance = null,
        public readonly ?int $cashBookingRewardsPaise = null,
        public readonly ?string $targetPointAltValuePaise = null,
        public readonly ?string $sourcePointAltValuePaise = null,
        public readonly int $travellers = 1,
        public readonly string $dataSource = self::SOURCE_MANUAL,
    ) {
        if ($cashPricePaise <= 0) {
            throw new \InvalidArgumentException('Cash price must be greater than zero.');
        }
        if ($pointsRequired <= 0) {
            throw new \InvalidArgumentException('Points required must be greater than zero.');
        }
        if ($awardTaxesPaise < 0) {
            throw new \InvalidArgumentException('Taxes and fees cannot be negative.');
        }
        if ($travellers < 1 || $travellers > 9) {
            throw new \InvalidArgumentException('Travellers must be between 1 and 9.');
        }
    }
}
