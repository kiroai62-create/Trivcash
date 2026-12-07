<?php

namespace App\Integrations\Contracts;

/**
 * Airline or hotel award (points) availability.
 *
 * Implementations must: apply timeouts, retry idempotent reads with backoff,
 * throw App\Integrations\IntegrationUnavailable when not configured, and never
 * log secrets or personal data.
 */
interface AwardAvailabilityProvider
{
    /** Returns award prices in programme points with taxes_paise and fetched_at. */
    public function availability(array $query): array;
}
