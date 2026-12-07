<?php

declare(strict_types=1);

namespace App\Domain\Rewards;

final class ComparisonResult
{
    public const DECISION_RECOMMENDED = 'recommended';

    public const DECISION_TENTATIVE = 'tentative';

    public const DECISION_CANNOT_DETERMINE = 'cannot_determine';

    /**
     * @param  list<OptionResult>  $ranked  Options that could be valued, best first
     * @param  list<OptionResult>  $unranked  Options that could not be valued or earn nothing
     * @param  list<string>  $warnings
     */
    public function __construct(
        public readonly string $decision,
        public readonly ?OptionResult $best,
        public readonly array $ranked,
        public readonly array $unranked,
        public readonly array $warnings,
        public readonly string $summary,
        public readonly string $engineVersion,
        public readonly \DateTimeImmutable $evaluatedAt,
        public readonly PurchaseContext $context,
    ) {}

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'engine_version' => $this->engineVersion,
            'evaluated_at' => $this->evaluatedAt->format(DATE_ATOM),
            'decision' => $this->decision,
            'summary' => $this->summary,
            'recommended_card_product_id' => $this->best?->card->cardProductId,
            'recommended_user_card_id' => $this->best?->card->userCardId,
            'input' => [
                'amount_paise' => $this->context->amountPaise,
                'category_id' => $this->context->categoryId,
                'category' => $this->context->categoryName,
                'merchant_id' => $this->context->merchantId,
                'merchant' => $this->context->merchantName,
                'payment_method' => $this->context->paymentMethod,
                'international' => $this->context->international,
                'date' => $this->context->date->format('Y-m-d'),
            ],
            'warnings' => $this->warnings,
            'options' => array_map(fn (OptionResult $o) => $o->toArray(), $this->ranked),
            'other_options' => array_map(fn (OptionResult $o) => $o->toArray(), $this->unranked),
        ];
    }
}
