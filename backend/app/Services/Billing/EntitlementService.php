<?php

namespace App\Services\Billing;

use App\Models\Plan;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Server-side plan entitlements. Clients only display what this returns.
 */
class EntitlementService
{
    /** Feature keys and the fallback used if no default plan has been configured. */
    public const FEATURES = [
        'cards.max' => ['label' => 'Saved cards', 'fallback' => 5],
        'comparisons.daily' => ['label' => 'Purchase comparisons per day', 'fallback' => 10],
        'travel.calculations.daily' => ['label' => 'Travel calculations per day', 'fallback' => 10],
        'goals.max' => ['label' => 'Active travel goals', 'fallback' => 2],
        'reminders' => ['label' => 'Expiry and goal reminders', 'fallback' => true],
        'assistant.daily' => ['label' => 'Assistant questions per day', 'fallback' => 0],
        'user_offers' => ['label' => 'Add your own offers to comparisons', 'fallback' => true],
    ];

    public function planFor(User $user): ?Plan
    {
        return once(fn () => $user->activeSubscription()?->plan ?? Plan::where('is_default', true)->with('entitlements')->first());
    }

    public function enabled(User $user, string $feature): bool
    {
        $e = $this->entitlement($user, $feature);

        return $e['enabled'] && ($e['limit'] === null || $e['limit'] > 0);
    }

    /** null = unlimited. */
    public function limit(User $user, string $feature): ?int
    {
        $e = $this->entitlement($user, $feature);

        return $e['enabled'] ? $e['limit'] : 0;
    }

    /** Throws 403 with an explanation if the user has reached the limit. */
    public function ensureWithinLimit(User $user, string $feature, int $currentUsage): void
    {
        $limit = $this->limit($user, $feature);
        if ($limit !== null && $currentUsage >= $limit) {
            $label = self::FEATURES[$feature]['label'] ?? $feature;
            throw new HttpException(403, $limit === 0
                ? "{$label} are not included in your plan."
                : "You have reached your plan limit for {$label} ({$limit}).");
        }
    }

    /** @return array<string, array{label:string, enabled:bool, limit:?int}> */
    public function summary(User $user): array
    {
        $out = [];
        foreach (self::FEATURES as $key => $meta) {
            $out[$key] = ['label' => $meta['label']] + $this->entitlement($user, $key);
        }

        return $out;
    }

    /** @return array{enabled:bool, limit:?int} */
    private function entitlement(User $user, string $feature): array
    {
        $plan = $this->planFor($user);
        $row = $plan?->entitlements->firstWhere('feature_key', $feature);
        if ($row) {
            return ['enabled' => (bool) $row->enabled, 'limit' => $row->limit_value];
        }
        $fallback = self::FEATURES[$feature]['fallback'] ?? false;

        return is_bool($fallback)
            ? ['enabled' => $fallback, 'limit' => null]
            : ['enabled' => $fallback > 0, 'limit' => $fallback];
    }
}
