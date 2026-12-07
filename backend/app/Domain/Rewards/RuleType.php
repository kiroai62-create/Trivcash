<?php

declare(strict_types=1);

namespace App\Domain\Rewards;

final class RuleType
{
    public const BASE_EARN = 'base_earn';

    public const ACCELERATED_EARN = 'accelerated_earn';

    public const CASHBACK = 'cashback';

    public const EXCLUSION = 'exclusion';

    public const ALL = [self::BASE_EARN, self::ACCELERATED_EARN, self::CASHBACK, self::EXCLUSION];
}
