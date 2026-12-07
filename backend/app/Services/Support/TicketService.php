<?php

namespace App\Services\Support;

use App\Models\Admin;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\SupportTicketUpdated;
use App\Services\Audit\AuditLogger;
use App\Services\Security\SensitiveDataDetector;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TicketService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function open(User $user, string $category, string $subject, string $body): SupportTicket
    {
        $this->guardSensitive(['subject' => $subject, 'body' => $body]);

        return DB::transaction(function () use ($user, $category, $subject, $body) {
            $ticket = new SupportTicket(['category' => $category, 'subject' => $subject]);
            $ticket->user_id = $user->id;
            $ticket->reference = $this->reference();
            // Payment and billing issues are escalated automatically.
            $ticket->priority = in_array($category, ['payment', 'billing'], true) ? 'high' : ($category === 'privacy' ? 'high' : 'normal');
            $ticket->escalated = $category === 'payment';
            $ticket->status = 'awaiting_support';
            $ticket->last_activity_at = now();
            $ticket->save();

            $this->addMessage($ticket, 'user', $body, user: $user);
            $this->audit->log('support.ticket_opened', $ticket, ['category' => $category], $user);

            return $ticket;
        });
    }

    public function userReply(User $user, SupportTicket $ticket, string $body): SupportMessage
    {
        $this->guardSensitive(['body' => $body]);
        if ($ticket->status === 'closed') {
            throw ValidationException::withMessages(['body' => 'This ticket is closed. Please open a new ticket.']);
        }
        $message = $this->addMessage($ticket, 'user', $body, user: $user);
        $ticket->status = 'awaiting_support';
        $ticket->last_activity_at = now();
        $ticket->save();

        return $message;
    }

    public function adminReply(Admin $admin, SupportTicket $ticket, string $body, bool $internal, ?string $status): SupportMessage
    {
        $this->guardSensitive(['body' => $body]);
        $message = $this->addMessage($ticket, 'admin', $body, admin: $admin, internal: $internal);
        if (! $internal) {
            $ticket->status = $status ?: 'awaiting_user';
            $ticket->user->notify(new SupportTicketUpdated($ticket));
        } elseif ($status) {
            $ticket->status = $status;
        }
        $ticket->last_activity_at = now();
        $ticket->save();
        $this->audit->log('support.admin_reply', $ticket, ['internal' => $internal, 'status' => $ticket->status], $admin);

        return $message;
    }

    private function addMessage(SupportTicket $ticket, string $authorType, string $body, ?User $user = null, ?Admin $admin = null, bool $internal = false): SupportMessage
    {
        $message = new SupportMessage(['author_type' => $authorType, 'body' => $body, 'is_internal' => $internal]);
        $message->support_ticket_id = $ticket->id;
        $message->user_id = $user?->id;
        $message->admin_id = $admin?->id;
        $message->created_at = now();
        $message->save();

        return $message;
    }

    /** @param array<string,string> $fields */
    private function guardSensitive(array $fields): void
    {
        $errors = [];
        foreach ($fields as $field => $value) {
            if ($problems = SensitiveDataDetector::problems($value)) {
                $errors[$field] = $problems;
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function reference(): string
    {
        do {
            $ref = 'TC-'.Str::upper(Str::random(8));
        } while (SupportTicket::where('reference', $ref)->exists());

        return $ref;
    }
}
