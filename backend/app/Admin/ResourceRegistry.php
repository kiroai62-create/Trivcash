<?php

namespace App\Admin;

use App\Domain\Rewards\PaymentMethod;
use App\Models;
use App\Services\Billing\EntitlementService;

/**
 * Declarative admin resources. Each entry defines the model, permissions,
 * list columns and form fields. Field types:
 *   text, textarea, markdown, url, email, number, money (₹ → paise), bps (% → basis points),
 *   decimal, checkbox, date, datetime, select, belongs_to, many (belongsToMany ids),
 *   multi_enum (JSON array of fixed options), tags (card product tags), bool_nullable.
 */
class ResourceRegistry
{
    public static function all(): array
    {
        $yesNoUnknown = ['' => 'Terms do not say', '1' => 'Yes', '0' => 'No'];
        $methods = array_combine(PaymentMethod::ALL, array_map([PaymentMethod::class, 'label'], PaymentMethod::ALL));

        return [
            'issuers' => [
                'model' => Models\Issuer::class, 'label' => 'Card issuers', 'singular' => 'issuer',
                'view' => 'catalogue.view', 'manage' => 'catalogue.manage', 'order' => 'name', 'search' => ['name'],
                'columns' => ['name' => 'Name', 'slug' => 'Slug', 'is_active' => 'Active', 'is_demo' => 'Demo'],
                'fields' => [
                    'name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|string|max:120'],
                    'slug' => ['type' => 'text', 'label' => 'Slug', 'rules' => 'required|alpha_dash|max:140|unique:issuers,slug,{id}'],
                    'website_url' => ['type' => 'url', 'label' => 'Website', 'rules' => 'nullable|url:https|max:500'],
                    'is_active' => ['type' => 'checkbox', 'label' => 'Active'],
                ],
            ],
            'networks' => [
                'model' => Models\CardNetwork::class, 'label' => 'Card networks', 'singular' => 'network',
                'view' => 'catalogue.view', 'manage' => 'catalogue.manage', 'order' => 'name', 'search' => ['name', 'key'],
                'columns' => ['name' => 'Name', 'key' => 'Key'],
                'fields' => [
                    'name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|string|max:64'],
                    'key' => ['type' => 'text', 'label' => 'Key', 'rules' => 'required|alpha_dash|max:32|unique:card_networks,key,{id}', 'hint' => 'Lowercase identifier used in offer restrictions, e.g. visa, rupay'],
                ],
            ],
            'programmes' => [
                'model' => Models\RewardProgramme::class, 'label' => 'Reward programmes', 'singular' => 'programme',
                'view' => 'catalogue.view', 'manage' => 'catalogue.manage', 'order' => 'name', 'search' => ['name'], 'with' => ['issuer'],
                'columns' => ['name' => 'Name', 'type' => 'Type', 'reference_value_paise' => 'Ref. value (paise/pt)', 'value_verified_at' => 'Value verified', 'is_active' => 'Active'],
                'verifiable' => 'value_verified_at',
                'fields' => [
                    'name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|string|max:140'],
                    'slug' => ['type' => 'text', 'label' => 'Slug', 'rules' => 'required|alpha_dash|max:160|unique:reward_programmes,slug,{id}'],
                    'type' => ['type' => 'select', 'label' => 'Type', 'options' => array_combine(Models\RewardProgramme::TYPES, array_map('ucfirst', Models\RewardProgramme::TYPES)), 'rules' => 'required|in:card,airline,hotel,other'],
                    'issuer_id' => ['type' => 'belongs_to', 'label' => 'Issuer (card programmes)', 'model' => Models\Issuer::class, 'display' => 'name', 'rules' => 'nullable|integer|exists:issuers,id'],
                    'website_url' => ['type' => 'url', 'label' => 'Official website', 'rules' => 'nullable|url:https|max:500'],
                    'reference_value_paise' => ['type' => 'decimal', 'label' => 'Reference value per point (paise)', 'rules' => 'nullable|numeric|min:0|max:100000', 'hint' => 'Leave blank if there is no defensible value. Without it, cards are not ranked in rupees.'],
                    'value_basis' => ['type' => 'text', 'label' => 'Basis for the value', 'rules' => 'nullable|string|max:160', 'hint' => 'e.g. "statement credit redemption rate"'],
                    'value_source_url' => ['type' => 'url', 'label' => 'Source for the value', 'rules' => 'nullable|url:https|max:500'],
                    'value_verified_at' => ['type' => 'datetime', 'label' => 'Value verified at', 'rules' => 'nullable|date|before_or_equal:now'],
                    'expiry_policy' => ['type' => 'textarea', 'label' => 'Points expiry policy', 'rules' => 'nullable|string|max:2000'],
                    'is_active' => ['type' => 'checkbox', 'label' => 'Active'],
                ],
            ],
            'categories' => [
                'model' => Models\SpendingCategory::class, 'label' => 'Spending categories', 'singular' => 'category',
                'view' => 'catalogue.view', 'manage' => 'catalogue.manage', 'order' => 'sort', 'search' => ['name'],
                'columns' => ['name' => 'Name', 'slug' => 'Slug', 'sort' => 'Order', 'is_active' => 'Active'],
                'fields' => [
                    'name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|string|max:80'],
                    'slug' => ['type' => 'text', 'label' => 'Slug', 'rules' => 'required|alpha_dash|max:100|unique:spending_categories,slug,{id}'],
                    'parent_id' => ['type' => 'belongs_to', 'label' => 'Parent', 'model' => Models\SpendingCategory::class, 'display' => 'name', 'rules' => 'nullable|integer|exists:spending_categories,id'],
                    'sort' => ['type' => 'number', 'label' => 'Display order', 'rules' => 'nullable|integer|min:0|max:1000'],
                    'is_active' => ['type' => 'checkbox', 'label' => 'Active'],
                ],
            ],
            'merchants' => [
                'model' => Models\Merchant::class, 'label' => 'Merchants', 'singular' => 'merchant',
                'view' => 'catalogue.view', 'manage' => 'catalogue.manage', 'order' => 'name', 'search' => ['name'], 'with' => ['category'],
                'columns' => ['name' => 'Name', 'category.name' => 'Category', 'is_active' => 'Active'],
                'fields' => [
                    'name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|string|max:120'],
                    'slug' => ['type' => 'text', 'label' => 'Slug', 'rules' => 'required|alpha_dash|max:140|unique:merchants,slug,{id}'],
                    'spending_category_id' => ['type' => 'belongs_to', 'label' => 'Default category', 'model' => Models\SpendingCategory::class, 'display' => 'name', 'rules' => 'nullable|integer|exists:spending_categories,id'],
                    'website_url' => ['type' => 'url', 'label' => 'Website', 'rules' => 'nullable|url:https|max:500'],
                    'is_active' => ['type' => 'checkbox', 'label' => 'Active'],
                ],
            ],
            'card-products' => [
                'model' => Models\CardProduct::class, 'label' => 'Card products', 'singular' => 'card product',
                'view' => 'catalogue.view', 'manage' => 'catalogue.manage', 'order' => 'name', 'search' => ['name'], 'with' => ['issuer', 'network', 'tags'],
                'columns' => ['name' => 'Name', 'issuer.name' => 'Issuer', 'network.name' => 'Network', 'status' => 'Status', 'last_verified_at' => 'Verified', 'is_demo' => 'Demo'],
                'verifiable' => 'last_verified_at', 'route_key' => 'id',
                'fields' => [
                    'name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|string|max:160'],
                    'slug' => ['type' => 'text', 'label' => 'Slug', 'rules' => 'required|alpha_dash|max:180|unique:card_products,slug,{id}'],
                    'issuer_id' => ['type' => 'belongs_to', 'label' => 'Issuer', 'model' => Models\Issuer::class, 'display' => 'name', 'rules' => 'required|integer|exists:issuers,id'],
                    'card_network_id' => ['type' => 'belongs_to', 'label' => 'Network', 'model' => Models\CardNetwork::class, 'display' => 'name', 'rules' => 'required|integer|exists:card_networks,id'],
                    'reward_programme_id' => ['type' => 'belongs_to', 'label' => 'Reward programme', 'model' => Models\RewardProgramme::class, 'display' => 'name', 'rules' => 'nullable|integer|exists:reward_programmes,id'],
                    'tier' => ['type' => 'text', 'label' => 'Tier', 'rules' => 'nullable|string|max:40'],
                    'joining_fee_paise' => ['type' => 'money', 'label' => 'Joining fee (₹, before GST)', 'rules' => 'nullable'],
                    'annual_fee_paise' => ['type' => 'money', 'label' => 'Annual fee (₹, before GST)', 'rules' => 'nullable'],
                    'annual_fee_waiver' => ['type' => 'text', 'label' => 'Annual fee waiver condition', 'rules' => 'nullable|string|max:255'],
                    'forex_markup_bps' => ['type' => 'bps', 'label' => 'Forex markup (%)', 'rules' => 'nullable'],
                    'lounge_access' => ['type' => 'textarea', 'label' => 'Lounge access', 'rules' => 'nullable|string|max:2000'],
                    'benefits_summary' => ['type' => 'textarea', 'label' => 'Benefits summary', 'rules' => 'nullable|string|max:5000'],
                    'eligibility' => ['type' => 'textarea', 'label' => 'Eligibility', 'rules' => 'nullable|string|max:2000'],
                    'official_url' => ['type' => 'url', 'label' => 'Official product page', 'rules' => 'nullable|url:https|max:500'],
                    'last_verified_at' => ['type' => 'datetime', 'label' => 'Last verified', 'rules' => 'nullable|date|before_or_equal:now'],
                    'status' => ['type' => 'select', 'label' => 'Status', 'options' => ['draft' => 'Draft', 'published' => 'Published', 'discontinued' => 'Discontinued'], 'rules' => 'required|in:draft,published,discontinued'],
                    'tags' => ['type' => 'tags', 'label' => 'Benefit tags', 'options' => array_combine(Models\CardProductTag::TAGS, array_map(fn ($t) => ucfirst(str_replace('_', ' ', $t)), Models\CardProductTag::TAGS))],
                ],
            ],
            'transfer-rules' => [
                'model' => Models\TransferRule::class, 'label' => 'Points transfer rules', 'singular' => 'transfer rule',
                'view' => 'catalogue.view', 'manage' => 'transfers.manage', 'order' => 'id', 'with' => ['fromProgramme', 'toProgramme'],
                'columns' => ['fromProgramme.name' => 'From', 'toProgramme.name' => 'To', 'ratio' => 'Ratio', 'status' => 'Status', 'last_verified_at' => 'Verified'],
                'verifiable' => 'last_verified_at',
                'fields' => [
                    'from_programme_id' => ['type' => 'belongs_to', 'label' => 'From programme', 'model' => Models\RewardProgramme::class, 'display' => 'name', 'rules' => 'required|integer|exists:reward_programmes,id'],
                    'to_programme_id' => ['type' => 'belongs_to', 'label' => 'To programme', 'model' => Models\RewardProgramme::class, 'display' => 'name', 'rules' => 'required|integer|exists:reward_programmes,id|different:from_programme_id'],
                    'ratio_from' => ['type' => 'number', 'label' => 'Ratio: source points', 'rules' => 'required|integer|min:1|max:100000'],
                    'ratio_to' => ['type' => 'number', 'label' => 'Ratio: target points', 'rules' => 'required|integer|min:1|max:100000'],
                    'minimum_source_points' => ['type' => 'number', 'label' => 'Minimum source points', 'rules' => 'nullable|integer|min:0'],
                    'source_multiple' => ['type' => 'number', 'label' => 'Must be a multiple of', 'rules' => 'nullable|integer|min:1'],
                    'fee_paise' => ['type' => 'money', 'label' => 'Transfer fee (₹, incl. GST). Blank = unknown', 'rules' => 'nullable'],
                    'estimated_time' => ['type' => 'text', 'label' => 'Estimated transfer time', 'rules' => 'nullable|string|max:120'],
                    'max_source_points_per_period' => ['type' => 'number', 'label' => 'Max source points per period', 'rules' => 'nullable|integer|min:1'],
                    'limit_period' => ['type' => 'select', 'label' => 'Limit period', 'options' => ['' => 'None', 'month' => 'Month', 'year' => 'Year', 'calendar_year' => 'Calendar year'], 'rules' => 'nullable|in:month,year,calendar_year'],
                    'irreversible' => ['type' => 'checkbox', 'label' => 'Irreversible'],
                    'source_url' => ['type' => 'url', 'label' => 'Official source', 'rules' => 'required_if:status,active|nullable|url:https|max:500'],
                    'last_verified_at' => ['type' => 'datetime', 'label' => 'Last verified', 'rules' => 'required_if:status,active|nullable|date|before_or_equal:now'],
                    'status' => ['type' => 'select', 'label' => 'Status', 'options' => ['draft' => 'Draft', 'active' => 'Active', 'disabled' => 'Disabled'], 'rules' => 'required|in:draft,active,disabled'],
                    'notes' => ['type' => 'textarea', 'label' => 'Notes', 'rules' => 'nullable|string|max:2000'],
                ],
            ],
            'offers' => [
                'model' => Models\Offer::class, 'label' => 'Offers', 'singular' => 'offer',
                'view' => 'offers.manage', 'manage' => 'offers.manage', 'order' => '-id', 'search' => ['title'], 'with' => ['merchant'],
                'columns' => ['title' => 'Title', 'type' => 'Type', 'merchant.name' => 'Merchant', 'status' => 'Status', 'ends_at' => 'Ends', 'last_verified_at' => 'Verified'],
                'verifiable' => 'last_verified_at',
                'fields' => [
                    'type' => ['type' => 'select', 'label' => 'Type', 'options' => ['bank' => 'Bank', 'merchant' => 'Merchant', 'travel' => 'Travel', 'gift_card' => 'Gift card'], 'rules' => 'required|in:bank,merchant,travel,gift_card'],
                    'title' => ['type' => 'text', 'label' => 'Title', 'rules' => 'required|string|max:200'],
                    'description' => ['type' => 'textarea', 'label' => 'Description', 'rules' => 'nullable|string|max:5000'],
                    'merchant_id' => ['type' => 'belongs_to', 'label' => 'Merchant (blank = any)', 'model' => Models\Merchant::class, 'display' => 'name', 'rules' => 'nullable|integer|exists:merchants,id'],
                    'benefit_kind' => ['type' => 'select', 'label' => 'Benefit', 'options' => ['instant_discount' => 'Instant discount', 'cashback' => 'Cashback', 'bonus_points' => 'Bonus points'], 'rules' => 'required|in:instant_discount,cashback,bonus_points'],
                    'discount_bps' => ['type' => 'bps', 'label' => 'Percent', 'rules' => 'nullable'],
                    'flat_benefit_paise' => ['type' => 'money', 'label' => 'Flat amount (₹)', 'rules' => 'nullable'],
                    'bonus_points' => ['type' => 'number', 'label' => 'Bonus points', 'rules' => 'nullable|integer|min:0'],
                    'max_benefit_paise' => ['type' => 'money', 'label' => 'Maximum benefit (₹, blank = not capped)', 'rules' => 'nullable'],
                    'min_spend_paise' => ['type' => 'money', 'label' => 'Minimum spend (₹)', 'rules' => 'nullable'],
                    'starts_at' => ['type' => 'datetime', 'label' => 'Starts', 'rules' => 'nullable|date'],
                    'ends_at' => ['type' => 'datetime', 'label' => 'Ends', 'rules' => 'nullable|date|after_or_equal:starts_at'],
                    'cardProducts' => ['type' => 'many', 'label' => 'Valid only on these cards (blank = see issuers)', 'model' => Models\CardProduct::class, 'display' => 'name'],
                    'issuers' => ['type' => 'many', 'label' => 'Valid on all cards of these issuers', 'model' => Models\Issuer::class, 'display' => 'name'],
                    'networks' => ['type' => 'many', 'label' => 'Networks (blank = any)', 'model' => Models\CardNetwork::class, 'display' => 'name'],
                    'categories' => ['type' => 'many', 'label' => 'Categories (blank = any)', 'model' => Models\SpendingCategory::class, 'display' => 'name'],
                    'payment_methods' => ['type' => 'multi_enum', 'label' => 'Payment methods (blank = any)', 'options' => $methods],
                    'stackable_with_rewards' => ['type' => 'bool_nullable', 'label' => 'Card rewards also apply?', 'options' => $yesNoUnknown],
                    'stackable_with_other_offers' => ['type' => 'checkbox', 'label' => 'Combines with other offers'],
                    'terms' => ['type' => 'textarea', 'label' => 'Terms as published', 'rules' => 'nullable|string|max:20000'],
                    'source_url' => ['type' => 'url', 'label' => 'Official source', 'rules' => 'required_if:status,active|nullable|url:https|max:500'],
                    'last_verified_at' => ['type' => 'datetime', 'label' => 'Last verified', 'rules' => 'required_if:status,active|nullable|date|before_or_equal:now'],
                    'status' => ['type' => 'select', 'label' => 'Status', 'options' => ['pending_review' => 'Pending review', 'active' => 'Active', 'expired' => 'Expired', 'disabled' => 'Disabled'], 'rules' => 'required|in:pending_review,active,expired,disabled'],
                    'is_sponsored' => ['type' => 'checkbox', 'label' => 'Sponsored (shown with a label)'],
                    'affiliate_partner_id' => ['type' => 'belongs_to', 'label' => 'Affiliate partner', 'model' => Models\AffiliatePartner::class, 'display' => 'name', 'rules' => 'nullable|integer|exists:affiliate_partners,id'],
                ],
            ],
            'gift-cards' => [
                'model' => Models\GiftCardDetail::class, 'label' => 'Gift card details', 'singular' => 'gift card detail',
                'view' => 'offers.manage', 'manage' => 'offers.manage', 'order' => '-id', 'with' => ['offer'],
                'columns' => ['brand' => 'Brand', 'offer.title' => 'Offer', 'validity' => 'Validity', 'purchasable' => 'Purchasable'],
                'fields' => [
                    'offer_id' => ['type' => 'belongs_to', 'label' => 'Offer (type: gift card)', 'model' => Models\Offer::class, 'display' => 'title', 'scope' => fn ($q) => $q->where('type', 'gift_card'), 'rules' => 'required|integer|exists:offers,id|unique:gift_card_details,offer_id,{id}', 'fillable_extra' => true],
                    'brand' => ['type' => 'text', 'label' => 'Brand', 'rules' => 'required|string|max:120'],
                    'usable_at' => ['type' => 'textarea', 'label' => 'Where it can be used', 'rules' => 'required|string|max:2000'],
                    'restrictions' => ['type' => 'textarea', 'label' => 'Restrictions', 'rules' => 'required|string|max:2000'],
                    'validity' => ['type' => 'text', 'label' => 'Validity / expiry', 'rules' => 'required|string|max:160'],
                    'refund_policy' => ['type' => 'textarea', 'label' => 'Refund rules', 'rules' => 'required|string|max:2000'],
                    'important_conditions' => ['type' => 'textarea', 'label' => 'Important conditions', 'rules' => 'nullable|string|max:2000'],
                ],
            ],
            'plans' => [
                'model' => Models\Plan::class, 'label' => 'Subscription plans', 'singular' => 'plan',
                'view' => 'plans.manage', 'manage' => 'plans.manage', 'order' => 'sort', 'reauth' => true,
                'columns' => ['name' => 'Name', 'code' => 'Code', 'interval' => 'Interval', 'price' => 'Price', 'is_public' => 'Public', 'is_purchasable' => 'Purchasable'],
                'fields' => [
                    'code' => ['type' => 'text', 'label' => 'Code', 'rules' => 'required|alpha_dash|max:40|unique:plans,code,{id}'],
                    'name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|string|max:80'],
                    'description' => ['type' => 'textarea', 'label' => 'Description', 'rules' => 'nullable|string|max:1000'],
                    'interval' => ['type' => 'select', 'label' => 'Billing interval', 'options' => ['none' => 'Free (no billing)', 'month' => 'Monthly', 'year' => 'Annual'], 'rules' => 'required|in:none,month,year'],
                    'price_paise' => ['type' => 'money', 'label' => 'Price (₹). Blank = not priced', 'rules' => 'nullable'],
                    'tax_bps' => ['type' => 'bps', 'label' => 'GST rate (%). Confirm with your tax adviser', 'rules' => 'nullable'],
                    'price_includes_tax' => ['type' => 'checkbox', 'label' => 'Price includes GST'],
                    'trial_days' => ['type' => 'number', 'label' => 'Trial days', 'rules' => 'nullable|integer|min:0|max:90'],
                    'provider_plan_id' => ['type' => 'text', 'label' => 'Payment provider plan ID', 'rules' => 'nullable|string|max:120'],
                    'is_default' => ['type' => 'checkbox', 'label' => 'Default plan for new users'],
                    'is_public' => ['type' => 'checkbox', 'label' => 'Show on pricing page'],
                    'is_purchasable' => ['type' => 'checkbox', 'label' => 'Open for purchase (requires price, GST and payments enabled)'],
                    'sort' => ['type' => 'number', 'label' => 'Display order', 'rules' => 'nullable|integer|min:0'],
                ],
            ],
            'entitlements' => [
                'model' => Models\PlanEntitlement::class, 'label' => 'Plan entitlements', 'singular' => 'entitlement',
                'view' => 'plans.manage', 'manage' => 'plans.manage', 'order' => 'plan_id', 'with' => ['plan'], 'reauth' => true,
                'columns' => ['plan.name' => 'Plan', 'feature_key' => 'Feature', 'enabled' => 'Enabled', 'limit_value' => 'Limit'],
                'fields' => [
                    'plan_id' => ['type' => 'belongs_to', 'label' => 'Plan', 'model' => Models\Plan::class, 'display' => 'name', 'rules' => 'required|integer|exists:plans,id', 'fillable_extra' => true],
                    'feature_key' => ['type' => 'select', 'label' => 'Feature', 'options' => array_map(fn ($f) => $f['label'], EntitlementService::FEATURES), 'rules' => 'required|string|max:64'],
                    'enabled' => ['type' => 'checkbox', 'label' => 'Enabled'],
                    'limit_value' => ['type' => 'number', 'label' => 'Limit (blank = unlimited)', 'rules' => 'nullable|integer|min:0|max:1000000'],
                ],
            ],
            'partners' => [
                'model' => Models\AffiliatePartner::class, 'label' => 'Affiliate partners', 'singular' => 'partner',
                'view' => 'partners.manage', 'manage' => 'partners.manage', 'order' => 'name',
                'columns' => ['name' => 'Name', 'is_active' => 'Active'],
                'fields' => [
                    'name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|string|max:120'],
                    'disclosure_text' => ['type' => 'textarea', 'label' => 'Disclosure shown to users', 'rules' => 'required|string|max:1000'],
                    'is_active' => ['type' => 'checkbox', 'label' => 'Active'],
                ],
            ],
            'placements' => [
                'model' => Models\CardProductPlacement::class, 'label' => 'Sponsored placements', 'singular' => 'placement',
                'view' => 'partners.manage', 'manage' => 'partners.manage', 'order' => '-id', 'with' => ['cardProduct', 'partner'],
                'columns' => ['cardProduct.name' => 'Card', 'placement_type' => 'Type', 'partner.name' => 'Partner', 'is_active' => 'Active', 'ends_at' => 'Ends'],
                'fields' => [
                    'card_product_id' => ['type' => 'belongs_to', 'label' => 'Card', 'model' => Models\CardProduct::class, 'display' => 'name', 'rules' => 'required|integer|exists:card_products,id'],
                    'affiliate_partner_id' => ['type' => 'belongs_to', 'label' => 'Partner', 'model' => Models\AffiliatePartner::class, 'display' => 'name', 'rules' => 'nullable|integer|exists:affiliate_partners,id'],
                    'placement_type' => ['type' => 'select', 'label' => 'Type', 'options' => ['sponsored' => 'Sponsored', 'affiliate' => 'Affiliate link'], 'rules' => 'required|in:sponsored,affiliate'],
                    'apply_url' => ['type' => 'url', 'label' => 'Apply URL', 'rules' => 'nullable|url:https|max:500'],
                    'starts_at' => ['type' => 'datetime', 'label' => 'Starts', 'rules' => 'nullable|date'],
                    'ends_at' => ['type' => 'datetime', 'label' => 'Ends', 'rules' => 'nullable|date|after_or_equal:starts_at'],
                    'is_active' => ['type' => 'checkbox', 'label' => 'Active'],
                ],
            ],
            'pages' => [
                'model' => Models\ContentPage::class, 'label' => 'Content pages', 'singular' => 'page',
                'view' => 'content.manage', 'manage' => 'content.manage', 'order' => 'slug', 'cache_forget' => 'content_page.{slug}',
                'columns' => ['slug' => 'Slug', 'title' => 'Title', 'is_published' => 'Published', 'updated_at' => 'Updated'],
                'notice' => 'Publishing a page with slug privacy, terms, disclaimer or affiliate-disclosure replaces the built-in legal text. Have legal pages reviewed by a lawyer before publishing.',
                'fields' => [
                    'slug' => ['type' => 'text', 'label' => 'Slug', 'rules' => 'required|alpha_dash|max:80|unique:content_pages,slug,{id}'],
                    'title' => ['type' => 'text', 'label' => 'Title', 'rules' => 'required|string|max:160'],
                    'meta_description' => ['type' => 'text', 'label' => 'Meta description', 'rules' => 'nullable|string|max:300'],
                    'body' => ['type' => 'markdown', 'label' => 'Body (Markdown; HTML is stripped)', 'rules' => 'required|string|max:100000'],
                    'is_published' => ['type' => 'checkbox', 'label' => 'Published'],
                ],
            ],
            'faqs' => [
                'model' => Models\Faq::class, 'label' => 'FAQs', 'singular' => 'FAQ',
                'view' => 'content.manage', 'manage' => 'content.manage', 'order' => 'sort', 'search' => ['question'],
                'columns' => ['category' => 'Category', 'question' => 'Question', 'is_published' => 'Published'],
                'fields' => [
                    'category' => ['type' => 'text', 'label' => 'Category', 'rules' => 'required|string|max:40'],
                    'question' => ['type' => 'text', 'label' => 'Question', 'rules' => 'required|string|max:255'],
                    'answer' => ['type' => 'markdown', 'label' => 'Answer (Markdown)', 'rules' => 'required|string|max:5000'],
                    'sort' => ['type' => 'number', 'label' => 'Order', 'rules' => 'nullable|integer|min:0'],
                    'is_published' => ['type' => 'checkbox', 'label' => 'Published'],
                ],
            ],
            'announcements' => [
                'model' => Models\Announcement::class, 'label' => 'Announcements', 'singular' => 'announcement',
                'view' => 'announcements.manage', 'manage' => 'announcements.manage', 'order' => '-id', 'cache_forget' => 'announcements.current',
                'columns' => ['title' => 'Title', 'level' => 'Level', 'is_active' => 'Active', 'starts_at' => 'Starts', 'ends_at' => 'Ends'],
                'fields' => [
                    'title' => ['type' => 'text', 'label' => 'Title', 'rules' => 'required|string|max:160'],
                    'body' => ['type' => 'textarea', 'label' => 'Message', 'rules' => 'required|string|max:1000'],
                    'level' => ['type' => 'select', 'label' => 'Level', 'options' => ['info' => 'Info', 'warning' => 'Warning'], 'rules' => 'required|in:info,warning'],
                    'starts_at' => ['type' => 'datetime', 'label' => 'Starts', 'rules' => 'nullable|date'],
                    'ends_at' => ['type' => 'datetime', 'label' => 'Ends', 'rules' => 'nullable|date|after_or_equal:starts_at'],
                    'is_active' => ['type' => 'checkbox', 'label' => 'Active'],
                ],
            ],
        ];
    }

    public static function get(string $key): array
    {
        $all = self::all();
        abort_unless(isset($all[$key]), 404);

        return $all[$key] + ['key' => $key];
    }
}
