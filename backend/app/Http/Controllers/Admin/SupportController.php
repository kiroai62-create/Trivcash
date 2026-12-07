<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\SupportTicket;
use App\Services\Audit\AuditLogger;
use App\Services\Support\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'open');
        $tickets = SupportTicket::with('user:id,name,email', 'assignee:id,name')
            ->when($status === 'open', fn ($q) => $q->whereNotIn('status', ['resolved', 'closed']))
            ->when($status !== 'open' && $status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($request->boolean('escalated'), fn ($q) => $q->where('escalated', true))
            ->orderByDesc('escalated')->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END")
            ->orderBy('last_activity_at')->paginate(30)->withQueryString();

        return view('admin.support.index', ['tickets' => $tickets, 'status' => $status]);
    }

    public function show(SupportTicket $ticket, AuditLogger $audit): View
    {
        $ticket->load('messages.admin:id,name', 'user:id,name,email', 'assignee:id,name');
        $audit->log('admin.ticket_viewed', $ticket);

        return view('admin.support.show', ['ticket' => $ticket, 'admins' => Admin::where('status', 'active')->orderBy('name')->get(['id', 'name'])]);
    }

    public function reply(Request $request, SupportTicket $ticket, TicketService $tickets): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:5000'],
            'internal' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::in(SupportTicket::STATUSES)],
        ]);
        $tickets->adminReply($request->user('admin'), $ticket, $data['body'], $request->boolean('internal'), $data['status'] ?? null);

        return back()->with('success', $request->boolean('internal') ? 'Internal note added.' : 'Reply sent to the user.');
    }

    public function update(Request $request, SupportTicket $ticket, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(SupportTicket::STATUSES)],
            'priority' => ['required', Rule::in(SupportTicket::PRIORITIES)],
            'assigned_admin_id' => ['nullable', 'integer', 'exists:admins,id'],
            'escalated' => ['nullable', 'boolean'],
        ]);
        $ticket->forceFill($data + ['escalated' => $request->boolean('escalated')])->save();
        $audit->log('admin.ticket_updated', $ticket, $data);

        return back()->with('success', 'Ticket updated.');
    }
}
