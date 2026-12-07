<?php

namespace App\Integrations\Contracts;

/**
 * Insurance quotes from a registered insurer or intermediary.
 *
 * Implementations must: apply timeouts, retry idempotent reads with backoff,
 * throw App\Integrations\IntegrationUnavailable when not configured, and never
 * log secrets or personal data.
 */
interface InsuranceProvider
{
    public function quote(array $request): array;
}
