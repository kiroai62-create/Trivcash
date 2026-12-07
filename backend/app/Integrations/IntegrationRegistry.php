<?php

namespace App\Integrations;

use App\Models\IntegrationSetting;
use Illuminate\Support\Collection;

/**
 * Describes every external integration, what it needs, and its real status.
 *
 * Status values:
 *  - not_implemented: only an interface exists; a provider must be built after a partner agreement.
 *  - not_configured:  an implementation exists but required environment variables are missing.
 *  - disabled:        configured, but switched off by an admin.
 *  - enabled_untested: configured and switched on, but no successful health check recorded yet.
 *  - healthy / failing: result of the last health check.
 */
class IntegrationRegistry
{
    /** @return array<string, array<string,mixed>> */
    public function definitions(): array
    {
        return [
            'payments' => [
                'name' => 'Subscription payments (Razorpay)',
                'category' => 'Billing',
                'implemented' => true,
                'env' => ['RAZORPAY_KEY_ID', 'RAZORPAY_KEY_SECRET', 'RAZORPAY_WEBHOOK_SECRET'],
                'config' => ['services.razorpay.key_id', 'services.razorpay.key_secret', 'services.razorpay.webhook_secret'],
                'requires' => 'A Razorpay merchant account with KYC completed and Subscriptions enabled; plans created in the Razorpay dashboard. Test mode keys are available for sandbox testing.',
                'sandbox' => 'Razorpay test mode',
            ],
            'ai' => [
                'name' => 'AI assistant (OpenAI-compatible API)',
                'category' => 'Assistant',
                'implemented' => true,
                'env' => ['AI_PROVIDER', 'AI_BASE_URL', 'AI_API_KEY', 'AI_MODEL'],
                'config' => ['services.ai.api_key', 'services.ai.base_url', 'services.ai.model'],
                'requires' => 'An API account with a provider offering an OpenAI-compatible chat completions endpoint, and a reviewed data-processing agreement.',
                'sandbox' => 'Use a separate low-limit API key',
            ],
            'mail' => [
                'name' => 'Transactional email',
                'category' => 'Notifications',
                'implemented' => true,
                'env' => ['MAIL_MAILER', 'MAIL_HOST', 'MAIL_USERNAME', 'MAIL_PASSWORD', 'MAIL_FROM_ADDRESS'],
                'config' => [],
                'requires' => 'An SMTP or API mail provider with SPF, DKIM and DMARC configured for trivcash.com.',
                'sandbox' => 'Mailpit locally (MAIL_MAILER=smtp, port 1025) or the log mailer',
            ],
            'push' => ['name' => 'Push notifications', 'category' => 'Notifications', 'implemented' => false, 'env' => ['FCM_PROJECT_ID', 'FCM_CREDENTIALS_PATH'], 'config' => [],
                'requires' => 'A Firebase project and APNs key; add google-services.json / GoogleService-Info.plist to the mobile app.', 'sandbox' => 'Firebase test devices'],
            'sms' => ['name' => 'SMS', 'category' => 'Notifications', 'implemented' => false, 'env' => ['SMS_PROVIDER', 'SMS_API_KEY', 'SMS_SENDER_ID'], 'config' => [],
                'requires' => 'A DLT-registered sender ID and templates (TRAI) and an SMS provider account.', 'sandbox' => 'Provider-dependent'],
            'flight_search' => ['name' => 'Flight fare search', 'category' => 'Travel', 'implemented' => false, 'env' => ['FLIGHT_SEARCH_PROVIDER', 'FLIGHT_SEARCH_API_KEY'], 'config' => [],
                'requires' => 'A commercial agreement with a GDS, NDC aggregator or OTA API. Fare data licensing terms apply.', 'sandbox' => 'Provider-dependent'],
            'hotel_search' => ['name' => 'Hotel rate search', 'category' => 'Travel', 'implemented' => false, 'env' => ['HOTEL_SEARCH_PROVIDER', 'HOTEL_SEARCH_API_KEY'], 'config' => [],
                'requires' => 'A commercial agreement with a hotel content/rates API provider.', 'sandbox' => 'Provider-dependent'],
            'award_availability' => ['name' => 'Airline and hotel award availability', 'category' => 'Travel', 'implemented' => false, 'env' => ['AWARD_PROVIDER', 'AWARD_API_KEY'], 'config' => [],
                'requires' => 'A licensed award-availability data source. Scraping loyalty programme websites is not permitted.', 'sandbox' => 'Provider-dependent'],
            'balance_sync' => ['name' => 'Card and loyalty balance sync', 'category' => 'Rewards', 'implemented' => false, 'env' => ['BALANCE_SYNC_PROVIDER', 'BALANCE_SYNC_CLIENT_ID', 'BALANCE_SYNC_CLIENT_SECRET'], 'config' => [],
                'requires' => 'An approved partner API (for example via a bank or programme partnership, or an RBI-regulated Account Aggregator where applicable) with explicit user consent. TrivCash never collects bank or programme passwords.', 'sandbox' => 'Partner-dependent'],
            'bill_payment' => ['name' => 'Bill payments', 'category' => 'Financial partners', 'implemented' => false, 'env' => ['BILLPAY_PROVIDER', 'BILLPAY_API_KEY'], 'config' => [],
                'requires' => 'An agreement with a BBPS-authorised operating unit and legal review.', 'sandbox' => 'Partner-dependent'],
            'credit_score' => ['name' => 'Credit score', 'category' => 'Financial partners', 'implemented' => false, 'env' => ['CREDIT_BUREAU_PROVIDER', 'CREDIT_BUREAU_API_KEY'], 'config' => [],
                'requires' => 'A credit-information company partnership, explicit consent design and legal review.', 'sandbox' => 'Partner-dependent'],
            'insurance' => ['name' => 'Insurance', 'category' => 'Financial partners', 'implemented' => false, 'env' => ['INSURANCE_PROVIDER', 'INSURANCE_API_KEY'], 'config' => [],
                'requires' => 'An IRDAI-registered insurer or intermediary partnership and legal review.', 'sandbox' => 'Partner-dependent'],
            'lending' => ['name' => 'Lending partners', 'category' => 'Financial partners', 'implemented' => false, 'env' => ['LENDING_PROVIDER', 'LENDING_API_KEY'], 'config' => [],
                'requires' => 'Agreements with RBI-regulated lenders and review against digital lending guidelines.', 'sandbox' => 'Partner-dependent'],
            'gift_cards' => ['name' => 'Gift card fulfilment', 'category' => 'Offers', 'implemented' => false, 'env' => ['GIFTCARD_PROVIDER', 'GIFTCARD_API_KEY'], 'config' => [],
                'requires' => 'An agreement with an authorised prepaid payment instrument issuer or distributor, and a hosted payment flow.', 'sandbox' => 'Partner-dependent'],
        ];
    }

    public function isConfigured(string $key): bool
    {
        $def = $this->definitions()[$key] ?? null;
        if (! $def || ! $def['implemented']) {
            return false;
        }
        if ($key === 'mail') {
            return ! in_array(config('mail.default'), ['log', 'array', null], true);
        }
        foreach ($def['config'] as $configKey) {
            if (blank(config($configKey))) {
                return false;
            }
        }

        return true;
    }

    public function setting(string $key): ?IntegrationSetting
    {
        return once(fn () => IntegrationSetting::all()->keyBy('key'))->get($key);
    }

    /** True only when implemented, configured and switched on by an admin. */
    public function isAvailable(string $key): bool
    {
        return $this->isConfigured($key) && (bool) $this->setting($key)?->enabled;
    }

    public function status(string $key): string
    {
        $def = $this->definitions()[$key];
        if (! $def['implemented']) {
            return 'not_implemented';
        }
        if (! $this->isConfigured($key)) {
            return 'not_configured';
        }
        $setting = $this->setting($key);
        if (! $setting?->enabled) {
            return 'disabled';
        }

        return $setting->last_status === 'healthy' || $setting->last_status === 'failing'
            ? $setting->last_status
            : 'enabled_untested';
    }

    /** Admin-safe view: never includes secret values, only whether each variable is set. */
    public function overview(): Collection
    {
        return collect($this->definitions())->map(function ($def, $key) {
            $setting = $this->setting($key);

            return [
                'key' => $key,
                'name' => $def['name'],
                'category' => $def['category'],
                'implemented' => $def['implemented'],
                'status' => $this->status($key),
                'env' => collect($def['env'])->map(fn ($var) => ['name' => $var, 'set' => (bool) config('integrations.env_present.'.$var)])->all(),
                'requires' => $def['requires'],
                'sandbox' => $def['sandbox'],
                'enabled' => (bool) $setting?->enabled,
                'last_checked_at' => $setting?->last_checked_at,
                'last_error' => $setting?->last_error,
            ];
        });
    }

    public static function mask(?string $secret): string
    {
        if ($secret === null || $secret === '') {
            return 'not set';
        }

        return str_repeat('•', 8).substr($secret, -4);
    }
}
