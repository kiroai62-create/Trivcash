<?php

namespace App\Integrations\Contracts;

/**
 * Bill payment through a licensed partner (for example a BBPS-connected operator).
 *
 * Implementations must: apply timeouts, retry idempotent reads with backoff,
 * throw App\Integrations\IntegrationUnavailable when not configured, and never
 * log secrets or personal data.
 */
interface BillPaymentProvider
{
    /** Returns amount and fees; execution must use the partner hosted flow. */
    public function quote(array $bill): array;
}
