<?php

namespace App\Http\Controllers\Api\V1;

use App\Models;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

/**
 * Explicit JSON shapes for the mobile API. Only listed fields are exposed,
 * so adding a column never leaks it. Money is integer paise; dates are ISO 8601.
 */
final class Present
{
    public static function ok(mixed $data, array $meta = [], int $status = 200): JsonResponse
    {
        return response()->json(['data' => $data] + ($meta ? ['meta' => $meta] : []), $status);
    }

    public static function page(LengthAwarePaginator $p, callable $map): JsonResponse
    {
        return self::ok(collect($p->items())->map($map)->values(), [
            'current_page' => $p->currentPage(), 'last_page' => $p->lastPage(), 'per_page' => $p->perPage(), 'total' => $p->total(),
        ]);
    }

    public static function perPage(): int
    {
        return max(1, min((int) request('per_page', config('trivcash.limits.page_size')), (int) config('trivcash.limits.max_page_size')));
    }

    public static function date($d): ?string
    {
        return $d?->toIso8601String();
    }

    public static function user(Models\User $u): array
    {
        return [
            'id' => $u->id, 'name' => $u->name, 'email' => $u->email,
            'email_verified' => $u->hasVerifiedEmail(), 'mfa_enabled' => $u->hasMfaEnabled(),
            'status' => $u->status, 'created_at' => self::date($u->created_at),
        ];
    }

    public static function product(Models\CardProduct $p, bool $full = false): array
    {
        $out = [
            'id' => $p->id, 'slug' => $p->slug, 'name' => $p->name,
            'issuer' => $p->relationLoaded('issuer') ? ['id' => $p->issuer->id, 'name' => $p->issuer->name] : null,
            'network' => $p->relationLoaded('network') ? ['key' => $p->network->key, 'name' => $p->network->name] : null,
            'programme' => $p->relationLoaded('programme') && $p->programme ? ['id' => $p->programme->id, 'name' => $p->programme->name] : null,
            'annual_fee_paise' => $p->annual_fee_paise, 'joining_fee_paise' => $p->joining_fee_paise,
            'forex_markup_bps' => $p->forex_markup_bps, 'last_verified_at' => self::date($p->last_verified_at),
            'status' => $p->status, 'is_demo' => (bool) $p->is_demo,
            'tags' => $p->relationLoaded('tags') ? $p->tagList() : [],
        ];
        if ($full) {
            $out += [
                'annual_fee_waiver' => $p->annual_fee_waiver, 'lounge_access' => $p->lounge_access,
                'benefits_summary' => $p->benefits_summary, 'eligibility' => $p->eligibility, 'official_url' => $p->official_url,
                'rules' => $p->rules->map(fn ($r) => $r->publishedVersion ? self::ruleVersion($r->publishedVersion->setRelation('rule', $r)) : null)->filter()->values(),
                'sponsored' => (bool) $p->activePlacement(),
            ];
        }

        return $out;
    }

    public static function ruleVersion(Models\RewardRuleVersion $v): array
    {
        return [
            'rule_id' => $v->reward_rule_id, 'version' => $v->version, 'name' => $v->rule?->name, 'type' => $v->type,
            'description' => $v->describe(),
            'applies_to' => $v->merchant?->name ?? $v->category?->name ?? ($v->international_only ? 'International spends' : 'All eligible spends'),
            'earn_points' => $v->earn_points, 'per_spend_paise' => $v->per_spend_paise, 'cashback_bps' => $v->cashback_bps,
            'min_transaction_paise' => $v->min_transaction_paise, 'cap_period' => $v->cap_period,
            'cap_points' => $v->cap_points, 'cap_cashback_paise' => $v->cap_cashback_paise,
            'payment_methods' => $v->payment_methods, 'excluded_payment_methods' => $v->excluded_payment_methods,
            'effective_to' => $v->effective_to?->toDateString(),
            'source_url' => $v->source_url, 'last_verified_at' => self::date($v->last_verified_at), 'stale' => $v->isStale(),
        ];
    }

    public static function userCard(Models\UserCard $c): array
    {
        return [
            'id' => $c->id, 'nickname' => $c->nickname, 'statement_day' => $c->statement_day, 'display_name' => $c->displayName(),
            'card_product' => self::product($c->cardProduct), 'created_at' => self::date($c->created_at),
        ];
    }

    public static function account(Models\LoyaltyAccount $a): array
    {
        return [
            'id' => $a->id, 'label' => $a->label,
            'programme' => ['id' => $a->programme->id, 'name' => $a->programme->name, 'type' => $a->programme->type, 'website_url' => $a->programme->website_url],
            'user_card_id' => $a->user_card_id, 'balance_points' => $a->balance_points,
            'balance_source' => $a->balance_source, 'freshness' => $a->freshnessLabel(),
            'balance_as_of' => $a->balance_as_of?->toDateString(), 'expiring_points' => $a->expiring_points,
            'expiry_date' => $a->expiry_date?->toDateString(), 'expiry_reminder' => $a->expiry_reminder,
        ];
    }

    public static function offer(Models\Offer $o, bool $full = false): array
    {
        $out = [
            'id' => $o->id, 'type' => $o->type, 'title' => $o->title, 'merchant' => $o->merchant?->name,
            'benefit_kind' => $o->benefit_kind, 'discount_bps' => $o->discount_bps, 'flat_benefit_paise' => $o->flat_benefit_paise,
            'bonus_points' => $o->bonus_points, 'max_benefit_paise' => $o->max_benefit_paise, 'min_spend_paise' => $o->min_spend_paise,
            'starts_at' => self::date($o->starts_at), 'ends_at' => self::date($o->ends_at), 'status' => $o->effectiveStatus(),
            'last_verified_at' => self::date($o->last_verified_at), 'source_url' => $o->source_url,
            'is_sponsored' => $o->is_sponsored, 'is_demo' => $o->is_demo,
        ];
        if ($full) {
            $out += [
                'description' => $o->description, 'terms' => $o->terms,
                'stackable_with_rewards' => $o->stackable_with_rewards,
                'card_products' => $o->cardProducts->pluck('name'), 'issuers' => $o->issuers->pluck('name'), 'networks' => $o->networks->pluck('name'),
                'payment_methods' => $o->payment_methods,
                'conditions' => $o->conditions->map(fn ($c) => ['label' => $c->label, 'description' => $c->description]),
                'gift_card' => $o->giftCard ? $o->giftCard->only(['brand', 'usable_at', 'restrictions', 'validity', 'refund_policy', 'important_conditions']) + ['purchasable' => false] : null,
            ];
        }

        return $out;
    }

    public static function goal(Models\TravelGoal $g, ?array $progress = null): array
    {
        return [
            'id' => $g->id, 'title' => $g->title, 'destination' => $g->destination, 'target_date' => $g->target_date?->toDateString(),
            'target_programme' => $g->targetProgramme ? ['id' => $g->targetProgramme->id, 'name' => $g->targetProgramme->name] : null,
            'target_points' => $g->target_points, 'notes' => $g->notes, 'reminder_enabled' => $g->reminder_enabled, 'status' => $g->status,
            'loyalty_account_ids' => $g->relationLoaded('loyaltyAccounts') ? $g->loyaltyAccounts->pluck('id') : [],
            'progress' => $progress,
        ];
    }

    public static function ticket(Models\SupportTicket $t, bool $withMessages = false): array
    {
        $out = $t->only(['reference', 'category', 'priority', 'status', 'subject', 'escalated']) + ['last_activity_at' => self::date($t->last_activity_at), 'created_at' => self::date($t->created_at)];
        if ($withMessages) {
            // Internal admin notes are never included.
            $out['messages'] = $t->publicMessages->map(fn ($m) => ['from' => $m->author_type === 'admin' ? 'support' : 'you', 'body' => $m->body, 'created_at' => self::date($m->created_at)]);
        }

        return $out;
    }
}
