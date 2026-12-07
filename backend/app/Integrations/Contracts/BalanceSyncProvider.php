<?php

namespace App\Integrations\Contracts;

/**
 * Reads loyalty or card reward balances through an approved, consented partner API. Never by scraping or by collecting user credentials.
 *
 * Implementations must: apply timeouts, retry idempotent reads with backoff,
 * throw App\Integrations\IntegrationUnavailable when not configured, and never
 * log secrets or personal data.
 */
interface BalanceSyncProvider
{
    /** Returns balance_points, as_of, programme_ref. Requires a prior consented connection. */
    public function fetchBalance(string $connectionReference): array;
}
