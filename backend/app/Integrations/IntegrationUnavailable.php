<?php

namespace App\Integrations;

use RuntimeException;

/** Thrown when a feature depends on an integration that is not configured, enabled or reachable. */
class IntegrationUnavailable extends RuntimeException
{
    public function __construct(public readonly string $integrationKey, string $message = '')
    {
        parent::__construct($message ?: "The {$integrationKey} integration is not available.");
    }
}
