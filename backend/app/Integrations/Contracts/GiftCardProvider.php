<?php

namespace App\Integrations\Contracts;

/**
 * Gift card catalogue and fulfilment through a licensed issuer or distributor.
 *
 * Implementations must: apply timeouts, retry idempotent reads with backoff,
 * throw App\Integrations\IntegrationUnavailable when not configured, and never
 * log secrets or personal data.
 */
interface GiftCardProvider
{
    public function catalogue(): array;

    /** Payment must use the hosted payment flow, never raw card data. */
    public function createOrder(string $sku, int $amountPaise, string $idempotencyKey): array;
}
