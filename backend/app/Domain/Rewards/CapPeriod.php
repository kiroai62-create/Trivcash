<?php

declare(strict_types=1);

namespace App\Domain\Rewards;

final class CapPeriod
{
    public const NONE = 'none';

    public const TRANSACTION = 'transaction';

    public const STATEMENT_CYCLE = 'statement_cycle';

    public const CALENDAR_MONTH = 'calendar_month';

    public const QUARTER = 'quarter';

    public const YEAR = 'year';

    public const ALL = [self::NONE, self::TRANSACTION, self::STATEMENT_CYCLE, self::CALENDAR_MONTH, self::QUARTER, self::YEAR];
}
