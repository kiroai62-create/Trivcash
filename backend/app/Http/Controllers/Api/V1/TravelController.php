<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\App\TravelController as WebTravel;
use App\Http\Controllers\Controller;
use App\Services\Billing\EntitlementService;
use App\Services\Travel\TravelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TravelController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $p = $request->user()->travelCalculations()->latest()->paginate(Present::perPage());

        return Present::page($p, fn ($c) => $c->only(['id', 'origin', 'destination', 'kind', 'verdict', 'travellers']) + ['created_at' => Present::date($c->created_at)]);
    }

    public function store(Request $request, TravelService $travel, EntitlementService $entitlements): JsonResponse
    {
        $user = $request->user();
        $entitlements->ensureWithinLimit($user, 'travel.calculations.daily', $user->travelCalculations()->where('created_at', '>=', now()->startOfDay())->count());
        $out = $travel->calculate($user, WebTravel::validateInput($request));

        return Present::ok(['id' => $out['calculation']->id] + $out['result'], [], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $c = $this->owned($request->user()->travelCalculations(), $id);

        return Present::ok(['id' => $c->id, 'trip' => $c->only(['origin', 'destination', 'trip_type', 'travellers', 'cabin', 'kind'])] + $c->result);
    }
}
