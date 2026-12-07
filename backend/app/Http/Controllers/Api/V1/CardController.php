<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Audit\AuditLogger;
use App\Services\Billing\EntitlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CardController extends Controller
{
    private const WITH = ['cardProduct.issuer', 'cardProduct.network', 'cardProduct.programme', 'cardProduct.tags'];

    public function index(Request $request): JsonResponse
    {
        return Present::ok($request->user()->cards()->with(self::WITH)->orderBy('created_at')->get()->map(fn ($c) => Present::userCard($c)));
    }

    public function store(Request $request, EntitlementService $entitlements, AuditLogger $audit): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'card_product_id' => ['required', 'integer', Rule::exists('card_products', 'id')->where('status', 'published')],
            'nickname' => ['nullable', 'string', 'max:60', 'not_regex:/\d{6,}/'],
            'statement_day' => ['nullable', 'integer', 'between:1,31'],
        ], ['nickname.not_regex' => 'Nicknames cannot contain long numbers. Please do not enter your card number.']);
        $entitlements->ensureWithinLimit($user, 'cards.max', $user->cards()->count());
        $card = $user->cards()->create($data);
        $audit->log('wallet.card_added', $card, ['channel' => 'mobile'], $user);

        return Present::ok(Present::userCard($card->load(self::WITH)), [], 201);
    }

    public function show(Request $request, string $card): JsonResponse
    {
        $card = $this->owned($request->user()->cards(), $card);
        $card->load(array_merge(self::WITH, ['cardProduct.rules.publishedVersion.category', 'cardProduct.rules.publishedVersion.merchant', 'cardProduct.placements']));

        return Present::ok(Present::userCard($card) + ['details' => Present::product($card->cardProduct, true)]);
    }

    public function update(Request $request, string $card): JsonResponse
    {
        $card = $this->owned($request->user()->cards(), $card, 'update');
        $card->update($request->validate([
            'nickname' => ['nullable', 'string', 'max:60', 'not_regex:/\d{6,}/'],
            'statement_day' => ['nullable', 'integer', 'between:1,31'],
        ]));

        return Present::ok(Present::userCard($card->load(self::WITH)));
    }

    public function destroy(Request $request, string $card, AuditLogger $audit): JsonResponse
    {
        $card = $this->owned($request->user()->cards(), $card, 'delete');
        $card->delete();
        $audit->log('wallet.card_removed', $card, ['channel' => 'mobile'], $request->user());

        return Present::ok(['deleted' => true]);
    }
}
