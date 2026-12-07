<?php

namespace App\Services\Audit;

use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Security\SensitiveDataDetector;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Writes audit entries. Metadata is passed through a redactor so that
 * passwords, tokens, secrets, OTPs and card data never reach the log.
 */
class AuditLogger
{
    private const SENSITIVE_KEYS = '/pass(word)?|secret|token|otp|cvv|cvc|pin|pan|card_number|api[_-]?key|authorization|cookie|recovery/i';

    public function __construct(private readonly Request $request) {}

    public function log(string $action, ?Model $subject = null, array $metadata = [], Admin|User|null $actor = null): AuditLog
    {
        $actor ??= auth('admin')->user() ?? auth('web')->user() ?? auth('sanctum')->user();

        return AuditLog::create([
            'actor_type' => match (true) {
                $actor instanceof Admin => 'admin',
                $actor instanceof User => 'user',
                default => 'system',
            },
            'actor_id' => $actor?->getKey(),
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'metadata' => $metadata === [] ? null : self::redact($metadata),
            'ip_address' => app()->runningInConsole() ? null : $this->request->ip(),
            'user_agent' => app()->runningInConsole() ? null : mb_substr((string) $this->request->userAgent(), 0, 255),
        ]);
    }

    /** Recursively replace sensitive values and truncate long strings. */
    public static function redact(array $data, int $depth = 0): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            if (is_string($key) && preg_match(self::SENSITIVE_KEYS, $key)) {
                $out[$key] = '[redacted]';

                continue;
            }
            if (is_array($value)) {
                $out[$key] = $depth > 4 ? '[truncated]' : self::redact($value, $depth + 1);
            } elseif (is_string($value)) {
                $value = SensitiveDataDetector::mask($value);
                $out[$key] = mb_strlen($value) > 500 ? mb_substr($value, 0, 500).'…' : $value;
            } else {
                $out[$key] = $value;
            }
        }

        return $out;
    }
}
