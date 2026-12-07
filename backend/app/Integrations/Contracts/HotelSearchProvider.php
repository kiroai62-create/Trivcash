<?php

namespace App\Integrations\Contracts;

/**
 * Searches cash hotel rates.
 *
 * Implementations must: apply timeouts, retry idempotent reads with backoff,
 * throw App\Integrations\IntegrationUnavailable when not configured, and never
 * log secrets or personal data.
 */
interface HotelSearchProvider
{
    /** query: city, check_in, check_out, guests. */
    public function search(array $query): array;
}
