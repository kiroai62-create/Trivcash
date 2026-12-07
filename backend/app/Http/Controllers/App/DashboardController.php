<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use App\Services\Travel\TravelService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, TravelService $travel): View
    {
        $user = $request->user();
        $cards = $user->cards()->with(['cardProduct.issuer', 'cardProduct.network', 'cardProduct.rules.publishedVersion'])->get();
        $accounts = $user->loyaltyAccounts()->with('programme')->orderBy('reward_programme_id')->get();
        $productIds = $cards->pluck('card_product_id')->unique();

        $offers = $productIds->isEmpty() ? collect() : Offer::live()
            ->where(fn ($q) => $q->whereHas('cardProducts', fn ($c) => $c->whereIn('card_products.id', $productIds))
                ->orWhereHas('issuers', fn ($i) => $i->whereIn('issuers.id', $cards->pluck('cardProduct.issuer_id')->unique())))
            ->with('merchant')->orderBy('ends_at')->limit(5)->get();

        $goals = $user->travelGoals()->where('status', 'active')->with('targetProgramme')->latest()->limit(3)->get()
            ->map(fn ($g) => ['goal' => $g, 'progress' => $travel->goalProgress($g)]);

        $expiring = $accounts->filter(fn ($a) => $a->expiry_date && $a->expiry_date->isFuture() && $a->expiry_date->diffInDays(now()) <= 45);
        $staleBalances = $accounts->filter(fn ($a) => $a->freshnessLabel() === 'stale');
        $cardsWithoutRules = $cards->filter(fn ($c) => $c->cardProduct->rules->every(fn ($r) => ! $r->publishedVersion || $r->publishedVersion->isTooStale()));

        return view('app.dashboard', [
            'user' => $user,
            'cards' => $cards,
            'accounts' => $accounts,
            'offers' => $offers,
            'goals' => $goals,
            'reminders' => $user->reminders()->whereNull('sent_at')->whereDate('remind_on', '<=', now()->addDays(60))->orderBy('remind_on')->limit(5)->get(),
            'recent' => $user->comparisons()->with('bestCard')->latest()->limit(5)->get(),
            'expiring' => $expiring,
            'staleBalances' => $staleBalances,
            'cardsWithoutRules' => $cardsWithoutRules,
        ]);
    }
}
