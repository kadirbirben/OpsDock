<?php

namespace App\Mail;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ManagerApprovalMail extends Mailable
{
    use Queueable, SerializesModels;

    public Ticket $ticket;
    public User $manager;
    public int $stage;
    public string $token;

    public function __construct(Ticket $ticket, User $manager, int $stage = 1, ?string $token = null)
    {
        $this->ticket = $ticket;
        $this->manager = $manager;
        $this->stage = $stage;
        $this->token = $token ?? ($stage === 2 ? ($ticket->target_approval_token ?? '') : ($ticket->approval_token ?? ''));
    }

    public function envelope(): Envelope
    {
        $stageBadge = $this->stage === 2 ? '[2. AŞAMA HEDEF YÖNETİCİ ONAYI]' : '[1. AŞAMA BİRİM YÖNETİCİSİ ONAYI]';
        return new Envelope(
            subject: "{$stageBadge} {$this->ticket->ticket_no} [TOKEN:{$this->token}] - {$this->ticket->subject}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.manager_approval',
            with: [
                'ticket' => $this->ticket,
                'manager' => $this->manager,
                'stage' => $this->stage,
                'token' => $this->token,
            ]
        );
    }
}
