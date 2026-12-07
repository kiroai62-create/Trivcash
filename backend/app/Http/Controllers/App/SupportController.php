<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\SupportTicket;
use App\Services\Support\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function index(Request $request): View
    {
        return view('app.support.index', [
            'tickets' => $request->user()->supportTickets()->latest('last_activity_at')->paginate(15),
            'faqs' => Faq::where('is_published', true)->orderBy('sort')->limit(6)->get(),
        ]);
    }

    public function create(): View
    {
        return view('app.support.create', ['categories' => SupportTicket::CATEGORIES]);
    }

    public function store(Request $request, TicketService $tickets): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', 'in:'.implode(',', SupportTicket::CATEGORIES)],
            'subject' => ['required', 'string', 'min:4', 'max:160'],
            'body' => ['required', 'string', 'min:10', 'max:5000'],
        ]);
        $ticket = $tickets->open($request->user(), $data['category'], $data['subject'], $data['body']);

        return redirect()->route('app.support.show', $ticket)->with('success', 'Ticket '.$ticket->reference.' created. '.(
            $ticket->escalated ? config('trivcash.support.payment_response_time_text') : config('trivcash.support.response_time_text')));
    }

    public function show(Request $request, string $ticket): View
    {
        $ticket = $this->ownedTicket($request, $ticket);
        $ticket->load('publicMessages');

        return view('app.support.show', ['ticket' => $ticket]);
    }

    public function reply(Request $request, string $ticket, TicketService $tickets): RedirectResponse
    {
        $ticket = $this->ownedTicket($request, $ticket, 'update');
        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:5000']]);
        $tickets->userReply($request->user(), $ticket, $data['body']);

        return redirect()->route('app.support.show', $ticket)->with('success', 'Reply sent.');
    }

    private function ownedTicket(Request $request, string $reference, string $ability = 'view'): SupportTicket
    {
        $ticket = $request->user()->supportTickets()->where('reference', $reference)->firstOrFail();
        $this->authorize($ability, $ticket);

        return $ticket;
    }
}
