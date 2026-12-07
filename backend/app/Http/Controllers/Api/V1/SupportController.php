<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Services\Support\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return Present::page($request->user()->supportTickets()->latest('last_activity_at')->paginate(Present::perPage()), fn ($t) => Present::ticket($t));
    }

    public function store(Request $request, TicketService $tickets): JsonResponse
    {
        $data = $request->validate([
            'category' => ['required', 'in:'.implode(',', SupportTicket::CATEGORIES)],
            'subject' => ['required', 'string', 'min:4', 'max:160'],
            'body' => ['required', 'string', 'min:10', 'max:5000'],
        ]);
        $ticket = $tickets->open($request->user(), $data['category'], $data['subject'], $data['body']);

        return Present::ok(Present::ticket($ticket->load('publicMessages'), true), ['response_time' => config($ticket->escalated ? 'trivcash.support.payment_response_time_text' : 'trivcash.support.response_time_text')], 201);
    }

    public function show(Request $request, string $reference): JsonResponse
    {
        return Present::ok(Present::ticket($this->find($request, $reference)->load('publicMessages'), true));
    }

    public function reply(Request $request, string $reference, TicketService $tickets): JsonResponse
    {
        $ticket = $this->find($request, $reference);
        $tickets->userReply($request->user(), $ticket, $request->validate(['body' => ['required', 'string', 'min:2', 'max:5000']])['body']);

        return Present::ok(Present::ticket($ticket->fresh('publicMessages'), true), [], 201);
    }

    private function find(Request $request, string $reference): SupportTicket
    {
        $t = $request->user()->supportTickets()->where('reference', $reference)->firstOrFail();
        $this->authorize('view', $t);

        return $t;
    }
}
