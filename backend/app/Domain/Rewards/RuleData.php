<?php

declare(strict_types=1);

namespace App\Domain\Rewards;

use DateTimeImmutable;

final class RuleData
{
    /**
     * @param  list<string>|null  $paymentMethods  null = no restriction
     * @param  list<string>|null  $excludedPaymentMethods
     */
    public function __construct(
        public readonly int $id,
        public readonly int $versionId,
        public readonly int $versionNumber,
        public readonly string $type,
        public readonly string $name,
        public readonly ?int $categoryId = null,
        public readonly ?int $merchantId = null,
        public readonly int $earnPoints = 0,
        public readonly int $perSpendPaise = 0,
        public readonly int $cashbackBps = 0,
        public readonly int $minTransactionPaise = 0,
        public readonly string $capPeriod = CapPeriod::NONE,
        public readonly ?int $capPoints = null,
        public readonly ?int $capCashbackPaise = null,
        public readonly ?array $paymentMethods = null,
        public readonly ?array $excludedPaymentMethods = null,
        public readonly bool $stacksWithBase = false,
        public readonly bool $appliesInternationalOnly = false,
        public readonly ?DateTimeImmutable $effectiveFrom = null,
        public readonly ?DateTimeImmutable $effectiveTo = null,
        public readonly ?string $sourceUrl = null,
        public readonly ?DateTimeImmutable $lastVerifiedAt = null,
        public readonly ?string $notes = null,
    ) {}

    public function capKey(): string
    {
        return $this->type === RuleType::CASHBACK ? 'cashback_paise' : 'points';
    }
}
