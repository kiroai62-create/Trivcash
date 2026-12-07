<?php

namespace Database\Seeders;

use App\Models\CardNetwork;
use App\Models\CardProduct;
use App\Models\Issuer;
use App\Models\Merchant;
use App\Models\Offer;
use App\Models\RewardProgramme;
use App\Models\RewardRule;
use App\Models\RewardRuleVersion;
use App\Models\SpendingCategory;
use App\Models\TransferRule;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * FICTIONAL demo catalogue for local development, testing and screenshots.
 * Every record is flagged is_demo and uses invented names and example.com sources.
 * Refuses to run in production.
 */
class DemoCatalogueSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction() || ! config('trivcash.demo_data_allowed')) {
            throw new RuntimeException('Demo data is not allowed in this environment.');
        }

        $cat = fn ($slug) => SpendingCategory::where('slug', $slug)->value('id');
        $net = fn ($key) => CardNetwork::where('key', $key)->value('id');
        $src = 'https://example.com/demo-terms';
        $verified = now()->subDays(10);

        $bank = Issuer::updateOrCreate(['slug' => 'demo-horizon-bank'], ['name' => 'Horizon Demo Bank', 'website_url' => 'https://example.com', 'is_active' => true, 'is_demo' => true]);
        $bank2 = Issuer::updateOrCreate(['slug' => 'demo-meridian-bank'], ['name' => 'Meridian Demo Bank', 'website_url' => 'https://example.com', 'is_active' => true, 'is_demo' => true]);

        $hzPoints = RewardProgramme::updateOrCreate(['slug' => 'demo-horizon-points'], ['name' => 'Horizon Points (demo)', 'type' => 'card', 'issuer_id' => $bank->id, 'reference_value_paise' => '25', 'value_basis' => 'demo statement credit rate', 'value_source_url' => $src, 'value_verified_at' => $verified, 'expiry_policy' => 'Demo: points expire 3 years after they are earned.', 'is_active' => true, 'is_demo' => true]);
        $mdPoints = RewardProgramme::updateOrCreate(['slug' => 'demo-meridian-coins'], ['name' => 'Meridian Coins (demo)', 'type' => 'card', 'issuer_id' => $bank2->id, 'reference_value_paise' => null, 'is_active' => true, 'is_demo' => true]);
        $air = RewardProgramme::updateOrCreate(['slug' => 'demo-skyway-miles'], ['name' => 'Skyway Miles (demo airline)', 'type' => 'airline', 'website_url' => 'https://example.com/skyway', 'is_active' => true, 'is_demo' => true]);
        $hotel = RewardProgramme::updateOrCreate(['slug' => 'demo-staywell-points'], ['name' => 'Staywell Points (demo hotel)', 'type' => 'hotel', 'website_url' => 'https://example.com/staywell', 'is_active' => true, 'is_demo' => true]);

        $m1 = Merchant::updateOrCreate(['slug' => 'demo-quickbite'], ['name' => 'QuickBite (demo)', 'spending_category_id' => $cat('food-delivery'), 'is_active' => true, 'is_demo' => true]);
        $m2 = Merchant::updateOrCreate(['slug' => 'demo-cartnest'], ['name' => 'CartNest (demo)', 'spending_category_id' => $cat('online-shopping'), 'is_active' => true, 'is_demo' => true]);
        Merchant::updateOrCreate(['slug' => 'demo-fuelway'], ['name' => 'FuelWay (demo)', 'spending_category_id' => $cat('fuel'), 'is_active' => true, 'is_demo' => true]);

        $voyager = CardProduct::updateOrCreate(['slug' => 'demo-horizon-voyager'], [
            'issuer_id' => $bank->id, 'card_network_id' => $net('visa'), 'reward_programme_id' => $hzPoints->id, 'name' => 'Voyager Card (demo)', 'tier' => 'Premium',
            'joining_fee_paise' => 250000, 'annual_fee_paise' => 250000, 'annual_fee_waiver' => 'Demo: waived on ₹3,00,000 annual spend', 'forex_markup_bps' => 200,
            'lounge_access' => 'Demo: 4 domestic lounge visits per quarter', 'benefits_summary' => "Demo card for testing.\n5x points on travel, 2 points per ₹150 elsewhere.",
            'official_url' => $src, 'last_verified_at' => $verified, 'status' => 'published', 'is_demo' => true,
        ]);
        $everyday = CardProduct::updateOrCreate(['slug' => 'demo-meridian-everyday'], [
            'issuer_id' => $bank2->id, 'card_network_id' => $net('rupay'), 'reward_programme_id' => $mdPoints->id, 'name' => 'Everyday Cashback (demo)',
            'joining_fee_paise' => 50000, 'annual_fee_paise' => 50000, 'forex_markup_bps' => 350, 'benefits_summary' => 'Demo card: 1.5% cashback, 5% on food delivery up to ₹500 a month.',
            'official_url' => $src, 'last_verified_at' => $verified, 'status' => 'published', 'is_demo' => true,
        ]);
        $nodata = CardProduct::updateOrCreate(['slug' => 'demo-horizon-basic'], [
            'issuer_id' => $bank->id, 'card_network_id' => $net('mastercard'), 'reward_programme_id' => $hzPoints->id, 'name' => 'Basic Card (demo, no rules)',
            'status' => 'published', 'is_demo' => true,
        ]);
        foreach ([[$voyager, ['travel', 'lounge', 'premium']], [$everyday, ['cashback', 'dining']], [$nodata, []]] as [$p, $tags]) {
            $p->tags()->delete();
            foreach ($tags as $t) {
                $p->tags()->create(['tag' => $t]);
            }
        }

        $rule = function (CardProduct $p, string $name, array $attrs) use ($src, $verified) {
            $r = RewardRule::firstOrCreate(['card_product_id' => $p->id, 'name' => $name]);
            if ($r->versions()->exists()) {
                return;
            }
            $v = new RewardRuleVersion($attrs + ['source_url' => $src, 'last_verified_at' => $verified, 'cap_period' => 'none', 'effective_from' => now()->subYear()->toDateString()]);
            $v->reward_rule_id = $r->id;
            $v->version = 1;
            $v->status = 'published';
            $v->published_at = now();
            $v->save();
        };
        $rule($voyager, 'Base rate', ['type' => 'base_earn', 'earn_points' => 2, 'per_spend_paise' => 15000, 'excluded_payment_methods' => ['wallet_load']]);
        $rule($voyager, 'Travel 5x', ['type' => 'accelerated_earn', 'spending_category_id' => $cat('travel'), 'earn_points' => 10, 'per_spend_paise' => 15000, 'cap_period' => 'calendar_month', 'cap_points' => 5000]);
        $rule($voyager, 'Fuel excluded', ['type' => 'exclusion', 'spending_category_id' => $cat('fuel')]);
        $rule($everyday, 'Base cashback', ['type' => 'cashback', 'cashback_bps' => 150]);
        $rule($everyday, 'Food delivery 5%', ['type' => 'cashback', 'spending_category_id' => $cat('food-delivery'), 'cashback_bps' => 500, 'cap_period' => 'statement_cycle', 'cap_cashback_paise' => 50000]);

        TransferRule::updateOrCreate(['from_programme_id' => $hzPoints->id, 'to_programme_id' => $air->id], ['ratio_from' => 2, 'ratio_to' => 1, 'minimum_source_points' => 2000, 'source_multiple' => 1000, 'fee_paise' => 29500, 'estimated_time' => 'Demo: 2–3 working days', 'irreversible' => true, 'status' => 'active', 'source_url' => $src, 'last_verified_at' => $verified, 'is_demo' => true]);
        TransferRule::updateOrCreate(['from_programme_id' => $hzPoints->id, 'to_programme_id' => $hotel->id], ['ratio_from' => 1, 'ratio_to' => 1, 'minimum_source_points' => 1000, 'source_multiple' => 500, 'fee_paise' => null, 'estimated_time' => null, 'irreversible' => true, 'status' => 'active', 'source_url' => $src, 'last_verified_at' => $verified, 'is_demo' => true]);

        $offer = Offer::updateOrCreate(['title' => '10% off on QuickBite (demo)'], [
            'type' => 'merchant', 'description' => 'Demo offer for testing.', 'merchant_id' => $m1->id, 'benefit_kind' => 'instant_discount', 'discount_bps' => 1000,
            'max_benefit_paise' => 15000, 'min_spend_paise' => 49900, 'starts_at' => now()->subWeek(), 'ends_at' => now()->addMonth(), 'status' => 'active',
            'stackable_with_rewards' => true, 'source_url' => $src, 'last_verified_at' => $verified, 'is_demo' => true, 'terms' => 'Demo terms. Once per user per week.',
        ]);
        $offer->issuers()->sync([$bank2->id]);
        $offer2 = Offer::updateOrCreate(['title' => '₹500 off on CartNest electronics (demo)'], [
            'type' => 'bank', 'merchant_id' => $m2->id, 'benefit_kind' => 'instant_discount', 'flat_benefit_paise' => 50000, 'min_spend_paise' => 500000,
            'starts_at' => now()->subDays(3), 'ends_at' => now()->addDays(20), 'status' => 'active', 'stackable_with_rewards' => null,
            'source_url' => $src, 'last_verified_at' => $verified, 'is_demo' => true,
        ]);
        $offer2->cardProducts()->sync([$voyager->id]);
        $offer2->conditions()->delete();
        $offer2->conditions()->create(['label' => 'EMI', 'description' => 'Demo: not valid on EMI transactions.', 'sort' => 0]);
        $offer2->forceFill(['payment_methods' => ['online']])->save();

        $gift = Offer::updateOrCreate(['title' => 'CartNest gift card 3% off (demo)'], ['type' => 'gift_card', 'merchant_id' => $m2->id, 'benefit_kind' => 'instant_discount', 'discount_bps' => 300, 'status' => 'active', 'source_url' => $src, 'last_verified_at' => $verified, 'ends_at' => now()->addMonths(2), 'is_demo' => true]);
        $gift->giftCard()->updateOrCreate([], ['brand' => 'CartNest (demo)', 'usable_at' => 'Demo: CartNest website and app only.', 'restrictions' => 'Demo: cannot be used for other gift cards.', 'validity' => '12 months from issue (demo)', 'refund_policy' => 'Demo: non-refundable once issued.', 'purchasable' => false]);
    }
}
