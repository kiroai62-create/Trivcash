<?php

namespace App\Integrations\Contracts;

/**
 * Mobile push notifications (for example Firebase Cloud Messaging / APNs).
 *
 * Implementations must: apply timeouts, retry idempotent reads with backoff,
 * throw App\Integrations\IntegrationUnavailable when not configured, and never
 * log secrets or personal data.
 */
interface PushProvider
{
    public function send(string $deviceToken, string $title, string $body, array $data = []): void;
}
