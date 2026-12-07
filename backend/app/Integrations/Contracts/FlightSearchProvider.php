<?php

namespace App\Integrations\Contracts;

/**
 * Searches cash fares. Results must carry a fetched_at timestamp and source.
 *
 * Implementations must: apply timeouts, retry idempotent reads with backoff,
 * throw App\Integrations\IntegrationUnavailable when not configured, and never
 * log secrets or personal data.
 */
interface FlightSearchProvider
{
    /** query: origin, destination, depart_on, return_on, travellers, cabin. Returns list of fares with price_paise, carrier, fetched_at. */
    public function search(array $query): array;
}
