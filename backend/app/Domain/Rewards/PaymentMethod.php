<?php

declare(strict_types=1);

namespace App\Domain\Rewards;

final class PaymentMethod
{
    public const ONLINE = 'online';

    public const IN_STORE = 'in_store';

    public const UPI_CREDIT = 'upi_credit';

    public const WALLET_LOAD = 'wallet_load';

    public const EMI = 'emi';

    public const ALL = [self::ONLINE, self::IN_STORE, self::UPI_CREDIT, self::WALLET_LOAD, self::EMI];

    public static function label(string $method): string
    {
        return match ($method) {
            self::ONLINE => 'Online card payment',
            self::IN_STORE => 'In-store card payment',
            self::UPI_CREDIT => 'UPI on credit card',
            self::WALLET_LOAD => 'Wallet load',
            self::EMI => 'EMI conversion',
            default => $method,
        };
    }
}
