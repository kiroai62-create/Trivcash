<?php

declare(strict_types=1);

namespace App\Domain\Rewards;

use DateTimeImmutable;

final class OfferData
{
    public const KIND_INSTANT_DISCOUNT = 'instant_discount';

    public const KIND_CASHBACK = 'cashback';

    public const KIND_BONUS_POINTS = 'bonus_points';

    /**
     * @param  list<int>|null  $cardProductIds  null = any card from the issuer(s)/network(s) below
     * @param  list<int>|null  $issuerIds
     * @param  list<string>|null  $networks
     * @param  list<int>|null  $categoryIds
     * @param  list<string>|null  $paymentMethods
     * @param  bool|null  $stackableWithRewards  null = unknown
     */
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly string $benefitKind,
        public readonly int $discountBps = 0,
        public readonly int $flatBenefitPaise = 0,
        public readonly int $bonusPoints = 0,
        public readonly ?int $maxBenefitPaise = null,
        public readonly int $minSpendPaise = 0,
        public readonly ?DateTimeImmutable $startsAt = null,
        public readonly ?DateTimeImmutable $endsAt = null,
        public readonly string $status = 'active',
        public readonly ?array $cardProductIds = null,
        public readonly ?array $issuerIds = null,
        public readonly ?array $networks = null,
        public readonly ?int $merchantId = null,
        public readonly ?array $categoryIds = null,
        public readonly ?array $paymentMethods = null,
        public readonly ?bool $stackableWithRewards = null,
        public readonly bool $stackableWithOtherOffers = false,
        public readonly ?string $sourceUrl = null,
        public readonly ?DateTimeImmutable $lastVerifiedAt = null,
        public readonly bool $userEntered = false,
    ) {}
}
