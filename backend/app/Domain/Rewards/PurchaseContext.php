<?php

declare(strict_types=1);

namespace App\Domain\Rewards;

use DateTimeImmutable;

final class PurchaseContext
{
    /**
     * @param  int  $amountPaise  Purchase amount in paise (> 0)
     * @param  string  $paymentMethod  One of PaymentMethod::ALL
     */
    public function __construct(
        public readonly int $amountPaise,
        public readonly ?int $categoryId,
        public readonly ?int $merchantId,
        public readonly string $paymentMethod,
        public readonly DateTimeImmutable $date,
        public readonly bool $international = false,
        public readonly ?string $categoryName = null,
        public readonly ?string $merchantName = null,
    ) {}
}
