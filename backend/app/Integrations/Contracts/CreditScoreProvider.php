<?php

namespace App\Integrations\Contracts;

/**
 * Credit report retrieval through a licensed bureau partner with explicit user consent.
 *
 * Implementations must: apply timeouts, retry idempotent reads with backoff,
 * throw App\Integrations\IntegrationUnavailable when not configured, and never
 * log secrets or personal data.
 */
interface CreditScoreProvider
{
    public function fetchScore(string $consentReference): array;
}
