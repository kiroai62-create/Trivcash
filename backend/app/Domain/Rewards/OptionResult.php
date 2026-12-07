<?php

declare(strict_types=1);

namespace App\Domain\Rewards;

/**
 * Mutable accumulator for one card's evaluation. Serialised with toArray().
 */
final class OptionResult
{
    public const STATUS_ELIGIBLE = 'eligible';

    public const STATUS_NO_REWARD = 'no_reward';

    public const STATUS_CANNOT_DETERMINE = 'cannot_determine';

    public const COMPLETE = 'complete';

    public const PARTIAL = 'partial';

    public const INSUFFICIENT = 'insufficient';

    public string $status = self::STATUS_ELIGIBLE;

    public string $completeness = self::COMPLETE;

    public ?int $pointsEarned = 0;

    public ?int $pointsValuePaise = 0;

    public int $cashbackPaise = 0;

    public int $instantDiscountPaise = 0;

    public int $offerCashbackPaise = 0;

    public int $bonusPoints = 0;

    public int $feesPaise = 0;

    public ?int $effectiveBenefitPaise = null;

    public ?int $effectiveRateBps = null;

    /** @var list<array<string,mixed>> */
    public array $lines = [];

    /** @var list<string> */
    public array $assumptions = [];

    /** @var list<string> */
    public array $warnings = [];

    /** @var list<string> */
    public array $missingData = [];

    /** @var list<string> */
    public array $reasons = [];

    /** @var array<string,mixed>|null */
    public ?array $appliedRule = null;

    /** @var list<array<string,mixed>> */
    public array $appliedOffers = [];

    /** @var list<array<string,mixed>> */
    public array $rejectedOffers = [];

    /** @var array<string,array<string,mixed>> keyed by url to de-duplicate */
    public array $sources = [];

    public function __construct(public readonly CardCandidate $card) {}

    public function downgrade(string $level): void
    {
        $order = [self::COMPLETE => 0, self::PARTIAL => 1, self::INSUFFICIENT => 2];
        if ($order[$level] > $order[$this->completeness]) {
            $this->completeness = $level;
        }
    }

    public function line(string $kind, string $label, ?string $detail = null, ?int $amountPaise = null, ?int $points = null): void
    {
        $this->lines[] = array_filter([
            'kind' => $kind,
            'label' => $label,
            'detail' => $detail,
            'amount_paise' => $amountPaise,
            'points' => $points,
        ], fn ($v) => $v !== null);
    }

    public function source(string $label, ?string $url, ?\DateTimeImmutable $verifiedAt, bool $stale = false): void
    {
        $key = $label.'|'.($url ?? '');
        $this->sources[$key] = [
            'label' => $label,
            'url' => $url,
            'last_verified_at' => $verifiedAt?->format(DATE_ATOM),
            'stale' => $stale,
        ];
    }

    public function isRankable(): bool
    {
        return $this->status !== self::STATUS_CANNOT_DETERMINE && $this->effectiveBenefitPaise !== null;
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'card_product_id' => $this->card->cardProductId,
            'user_card_id' => $this->card->userCardId,
            'card_name' => $this->card->name,
            'issuer_name' => $this->card->issuerName,
            'network' => $this->card->network,
            'programme' => $this->card->programme?->name,
            'status' => $this->status,
            'completeness' => $this->completeness,
            'points_earned' => $this->pointsEarned,
            'bonus_points' => $this->bonusPoints,
            'points_value_paise' => $this->pointsValuePaise,
            'cashback_paise' => $this->cashbackPaise,
            'instant_discount_paise' => $this->instantDiscountPaise,
            'offer_cashback_paise' => $this->offerCashbackPaise,
            'fees_paise' => $this->feesPaise,
            'effective_benefit_paise' => $this->effectiveBenefitPaise,
            'effective_rate_bps' => $this->effectiveRateBps,
            'breakdown' => $this->lines,
            'assumptions' => array_values(array_unique($this->assumptions)),
            'warnings' => array_values(array_unique($this->warnings)),
            'missing_data' => array_values(array_unique($this->missingData)),
            'reasons' => array_values(array_unique($this->reasons)),
            'applied_rule' => $this->appliedRule,
            'applied_offers' => $this->appliedOffers,
            'rejected_offers' => $this->rejectedOffers,
            'sources' => array_values($this->sources),
        ];
    }
}
