<?php

declare(strict_types=1);

namespace App\Domain\Rewards;

final class ProgrammeData
{
    /**
     * @param  string|null  $referenceValuePaise  Admin-configured reference value of one point in paise (decimal string),
     *                                            or null when no defensible value is known.
     */
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ?string $referenceValuePaise,
        public readonly ?string $valueBasis = null,
        public readonly ?string $valueSourceUrl = null,
    ) {}
}
