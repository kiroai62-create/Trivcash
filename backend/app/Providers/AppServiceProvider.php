<?php

namespace App\Providers;

use App\Integrations\Ai\AiProvider;
use App\Integrations\Ai\OpenAiCompatibleProvider;
use App\Integrations\Contracts;
use App\Integrations\IntegrationRegistry;
use App\Integrations\Payments\PaymentProvider;
use App\Integrations\Payments\RazorpayProvider;
use App\Integrations\Payments\UnavailablePaymentProvider;
use App\Integrations\UnavailableProvider;
use App\Models;
use App\Policies\OwnedResourcePolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(IntegrationRegistry::class);

        $this->app->bind(PaymentProvider::class, fn () => filled(config('services.razorpay.key_id')) && filled(config('services.razorpay.key_secret'))
            ? new RazorpayProvider
            : new UnavailablePaymentProvider);

        $this->app->bind(AiProvider::class, OpenAiCompatibleProvider::class);

        // Partner integrations without an approved provider are bound to an implementation that always reports unavailability.
        foreach ([
            Contracts\FlightSearchProvider::class => 'flight_search',
            Contracts\HotelSearchProvider::class => 'hotel_search',
            Contracts\AwardAvailabilityProvider::class => 'award_availability',
            Contracts\BalanceSyncProvider::class => 'balance_sync',
            Contracts\BillPaymentProvider::class => 'bill_payment',
            Contracts\CreditScoreProvider::class => 'credit_score',
            Contracts\InsuranceProvider::class => 'insurance',
            Contracts\LendingProvider::class => 'lending',
            Contracts\GiftCardProvider::class => 'gift_cards',
            Contracts\SmsProvider::class => 'sms',
            Contracts\PushProvider::class => 'push',
        ] as $contract => $key) {
            $this->app->bind($contract, fn () => new UnavailableProvider($key));
        }
    }

    public function boot(): void
    {
        // Strict models outside production: unknown attributes and silently discarded
        // mass-assignment throw. Lazy loading is logged (not thrown) so N+1 issues surface in logs.
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::handleLazyLoadingViolationUsing(function (Model $model, string $relation) {
            Log::debug('lazy_load', ['model' => $model::class, 'relation' => $relation]);
        });

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(10)->max(128)->letters()->mixedCase()->numbers()->uncompromised()
            : Password::min(10)->max(128)->letters()->mixedCase()->numbers());

        foreach ([
            Models\UserCard::class, Models\LoyaltyAccount::class, Models\PurchaseComparison::class,
            Models\TravelCalculation::class, Models\TravelGoal::class, Models\UserOffer::class,
            Models\SupportTicket::class, Models\DataExportRequest::class, Models\Subscription::class,
            Models\Payment::class, Models\RefundRequest::class, Models\UserReminder::class,
            Models\AccountDeletionRequest::class,
        ] as $model) {
            Gate::policy($model, OwnedResourcePolicy::class);
        }

        $this->configureRateLimits();
    }

    private function configureRateLimits(): void
    {
        $rl = new class implements \ArrayAccess
        {
            public function offsetGet(mixed $k): int
            {
                return (int) config('trivcash.rate_limits.'.$k);
            }

            public function offsetExists(mixed $k): bool
            {
                return true;
            }

            public function offsetSet(mixed $k, mixed $v): void {}

            public function offsetUnset(mixed $k): void {}
        };
        $byUser = fn (Request $r) => $r->user()?->getAuthIdentifier() ? 'u:'.$r->user()->getAuthIdentifier() : 'ip:'.$r->ip();
        $email = fn (Request $r) => mb_strtolower(trim((string) $r->input('email')));

        RateLimiter::for('login', fn (Request $r) => [
            Limit::perMinute($rl['login_per_minute'])->by('login:'.$email($r).'|'.$r->ip()),
            Limit::perMinute($rl['login_per_minute'] * 4)->by('login-ip:'.$r->ip()),
        ]);
        RateLimiter::for('admin-login', fn (Request $r) => [
            Limit::perMinute($rl['admin_login_per_minute'])->by('admin-login:'.$email($r).'|'.$r->ip()),
            Limit::perMinute($rl['admin_login_per_minute'] * 2)->by('admin-login-ip:'.$r->ip()),
        ]);
        RateLimiter::for('register', fn (Request $r) => Limit::perHour($rl['register_per_hour'])->by('register:'.$r->ip()));
        RateLimiter::for('password-reset', fn (Request $r) => [
            Limit::perHour($rl['password_reset_per_hour'])->by('pwreset:'.$email($r)),
            Limit::perHour($rl['password_reset_per_hour'] * 4)->by('pwreset-ip:'.$r->ip()),
        ]);
        RateLimiter::for('verification', fn (Request $r) => Limit::perHour($rl['verification_per_hour'])->by($byUser($r)));
        RateLimiter::for('mfa', fn (Request $r) => Limit::perMinute($rl['mfa_per_minute'])->by('mfa:'.($r->session()?->getId() ?? $r->ip()).'|'.$byUser($r)));
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute($rl['api_per_minute'])->by($byUser($r)));
        RateLimiter::for('search', fn (Request $r) => Limit::perMinute($rl['search_per_minute'])->by($byUser($r)));
        RateLimiter::for('compare', fn (Request $r) => Limit::perMinute($rl['compare_per_minute'])->by($byUser($r)));
        RateLimiter::for('assistant', fn (Request $r) => Limit::perHour($rl['assistant_per_hour'])->by($byUser($r)));
        RateLimiter::for('tickets', fn (Request $r) => Limit::perHour($rl['tickets_per_hour'])->by($byUser($r)));
        RateLimiter::for('exports', fn (Request $r) => Limit::perDay($rl['exports_per_day'])->by($byUser($r)));
        RateLimiter::for('contact', fn (Request $r) => Limit::perHour($rl['contact_per_hour'])->by('contact:'.$r->ip()));
        RateLimiter::for('webhooks', fn (Request $r) => Limit::perMinute($rl['webhooks_per_minute'])->by('webhook:'.$r->ip()));
    }
}
