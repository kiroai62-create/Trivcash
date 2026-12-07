<?php

declare(strict_types=1);

namespace App\Domain\Rewards;

final class CardCandidate
{
    /**
     * @param  list<RuleData>  $rules  Published rule versions only
     */
    public function __construct(
        public readonly int $cardProductId,
        public readonly string $name,
        public readonly int $issuerId,
        public readonly string $issuerName,
        public readonly string $network,
        public readonly ?ProgrammeData $programme,
        public readonly array $rules,
        public readonly ?int $userCardId = null,
        public readonly ?CapUsage $capUsage = null,
        public readonly ?int $forexMarkupBps = null,
    ) {}
}
