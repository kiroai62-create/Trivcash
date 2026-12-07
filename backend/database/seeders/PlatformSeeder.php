<?php

namespace Database\Seeders;

use App\Integrations\IntegrationRegistry;
use App\Models\CardNetwork;
use App\Models\Faq;
use App\Models\FeatureFlag;
use App\Models\IntegrationSetting;
use App\Models\Plan;
use App\Models\SpendingCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Production-safe reference data: networks, categories, default plan structure,
 * feature flags and help content. Contains no prices and no card data.
 */
class PlatformSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['visa' => 'Visa', 'mastercard' => 'Mastercard', 'rupay' => 'RuPay', 'amex' => 'American Express', 'diners' => 'Diners Club'] as $key => $name) {
            CardNetwork::firstOrCreate(['key' => $key], ['name' => $name]);
        }

        $categories = ['Dining', 'Food delivery', 'Groceries', 'Online shopping', 'Electronics', 'Fashion', 'Travel', 'Flights', 'Hotels', 'Fuel',
            'Utilities and bills', 'Rent', 'Insurance', 'Education', 'Government payments', 'Entertainment', 'Health', 'Other'];
        foreach ($categories as $i => $name) {
            SpendingCategory::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'sort' => $i * 10, 'is_active' => true]);
        }

        // Plan structure only. Prices are intentionally left empty: an admin must set
        // approved prices and GST before any paid plan can be opened for purchase.
        $free = Plan::firstOrCreate(['code' => 'free'], ['name' => 'Free', 'description' => 'Track your cards and balances and compare everyday purchases.', 'interval' => 'none', 'is_default' => true, 'is_public' => true, 'sort' => 0]);
        $monthly = Plan::firstOrCreate(['code' => 'plus_monthly'], ['name' => 'Plus (monthly)', 'description' => 'Higher limits and the rewards assistant.', 'interval' => 'month', 'is_public' => false, 'sort' => 10]);
        $annual = Plan::firstOrCreate(['code' => 'plus_annual'], ['name' => 'Plus (annual)', 'description' => 'Plus, billed yearly.', 'interval' => 'year', 'is_public' => false, 'sort' => 20]);

        $set = function (Plan $plan, array $features) {
            foreach ($features as $key => [$enabled, $limit]) {
                $plan->entitlements()->firstOrCreate(['feature_key' => $key], ['enabled' => $enabled, 'limit_value' => $limit]);
            }
        };
        $set($free, ['cards.max' => [true, 5], 'comparisons.daily' => [true, 10], 'travel.calculations.daily' => [true, 10], 'goals.max' => [true, 2], 'reminders' => [true, null], 'assistant.daily' => [false, 0], 'user_offers' => [true, null]]);
        foreach ([$monthly, $annual] as $plan) {
            $set($plan, ['cards.max' => [true, 30], 'comparisons.daily' => [true, 200], 'travel.calculations.daily' => [true, 200], 'goals.max' => [true, 20], 'reminders' => [true, null], 'assistant.daily' => [true, 30], 'user_offers' => [true, null]]);
        }

        foreach ([
            'mobile_purchases' => 'Allow in-app subscription purchase in the mobile app (requires store billing integration).',
            'gift_card_purchase' => 'Allow gift card purchase (requires a licensed provider).',
            'balance_sync' => 'Allow connecting balances through an approved partner.',
            'public_calculator' => 'Show the public rewards calculator.',
        ] as $key => $description) {
            FeatureFlag::firstOrCreate(['key' => $key], ['enabled' => $key === 'public_calculator', 'description' => $description]);
        }

        foreach (array_keys(app(IntegrationRegistry::class)->definitions()) as $key) {
            IntegrationSetting::firstOrCreate(['key' => $key], ['enabled' => false]);
        }

        if (Faq::count() === 0) {
            $faqs = [
                ['Getting started', 'Do I need to enter my card number?', 'No. TrivCash only needs to know which card product you hold. Never enter your card number, CVV, OTP, PIN or banking password anywhere in TrivCash.'],
                ['Getting started', 'Where do my balances come from?', 'You enter them. Automatic balance sync is not connected, so each balance is labelled "entered by you" with the date you gave. Check your bank or programme for the official figure.'],
                ['Comparisons', 'How accurate are the recommendations?', 'They are estimates based on card rules our team has verified against official terms, with the verification date shown. Issuers change terms, merchants can be categorised differently, and caps may already be used. When data is incomplete we say the result is tentative or that we cannot determine it.'],
                ['Comparisons', 'Why does a card say "cannot determine"?', 'TrivCash has no current, verified rule for that card or purchase type, or a point value is unknown. We prefer to say so rather than guess.'],
                ['Comparisons', 'Do sponsors affect rankings?', 'No. Sponsored or affiliate listings are labelled and never change the order of results.'],
                ['Travel', 'Can TrivCash find award seats?', 'Not yet. Live fare and award availability need licensed data partners. You enter the prices you see on the airline or hotel website and TrivCash does the maths.'],
                ['Travel', 'Should I transfer points before booking?', 'Only after confirming the award is available. Transfers are usually irreversible and can take time.'],
                ['Privacy', 'How do I delete my account?', 'Go to Settings → Privacy & data → Delete account. Deletion happens after a short grace period during which you can cancel.'],
            ];
            foreach ($faqs as $i => [$cat, $q, $a]) {
                Faq::create(['category' => $cat, 'question' => $q, 'answer' => $a, 'sort' => $i, 'is_published' => true]);
            }
        }
    }
}
