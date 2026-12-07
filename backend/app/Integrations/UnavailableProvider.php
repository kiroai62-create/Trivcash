<?php

namespace App\Integrations;

use App\Integrations\Contracts\AwardAvailabilityProvider;
use App\Integrations\Contracts\BalanceSyncProvider;
use App\Integrations\Contracts\BillPaymentProvider;
use App\Integrations\Contracts\CreditScoreProvider;
use App\Integrations\Contracts\FlightSearchProvider;
use App\Integrations\Contracts\GiftCardProvider;
use App\Integrations\Contracts\HotelSearchProvider;
use App\Integrations\Contracts\InsuranceProvider;
use App\Integrations\Contracts\LendingProvider;
use App\Integrations\Contracts\PushProvider;
use App\Integrations\Contracts\SmsProvider;

/**
 * Bound for every partner integration that has no live, approved provider.
 * It never returns sample data: every call fails with IntegrationUnavailable.
 */
class UnavailableProvider implements AwardAvailabilityProvider, BalanceSyncProvider, BillPaymentProvider, CreditScoreProvider,
    FlightSearchProvider, GiftCardProvider, HotelSearchProvider, InsuranceProvider, LendingProvider, PushProvider, SmsProvider
{
    public function __construct(private readonly string $key) {}

    private function fail(): never
    {
        throw new IntegrationUnavailable($this->key);
    }

    public function search(array $query): array
    {
        $this->fail();
    }

    public function availability(array $query): array
    {
        $this->fail();
    }

    public function fetchBalance(string $connectionReference): array
    {
        $this->fail();
    }

    public function quote(array $bill): array
    {
        $this->fail();
    }

    public function fetchScore(string $consentReference): array
    {
        $this->fail();
    }

    public function offers(array $profile): array
    {
        $this->fail();
    }

    public function catalogue(): array
    {
        $this->fail();
    }

    public function createOrder(string $sku, int $amountPaise, string $idempotencyKey): array
    {
        $this->fail();
    }

    public function send(string $a, string $b, string|array $c = [], array $d = []): void
    {
        $this->fail();
    }
}
