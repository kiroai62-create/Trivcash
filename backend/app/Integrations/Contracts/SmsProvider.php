<?php

namespace App\Integrations\Contracts;

/**
 * Transactional SMS (DLT-registered templates are required in India).
 *
 * Implementations must: apply timeouts, retry idempotent reads with backoff,
 * throw App\Integrations\IntegrationUnavailable when not configured, and never
 * log secrets or personal data.
 */
interface SmsProvider
{
    public function send(string $e164Phone, string $templateId, array $variables): void;
}
