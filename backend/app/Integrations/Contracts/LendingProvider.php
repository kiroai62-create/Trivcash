<?php

namespace App\Integrations\Contracts;

/**
 * Lending products through a regulated lender. Display only partner-approved content.
 *
 * Implementations must: apply timeouts, retry idempotent reads with backoff,
 * throw App\Integrations\IntegrationUnavailable when not configured, and never
 * log secrets or personal data.
 */
interface LendingProvider
{
    public function offers(array $profile): array;
}
