<?php

namespace App\Mail;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TicketApprovalResultMail extends Mailable
{
    use Queueable, SerializesModels;

    public Ticket $ticket;
    public User $manager;
    public bool $isApproved;
    public ?string $note;

    public function __construct(Ticket $ticket, User $manager, bool $isApproved, ?string $note = null)
    {
        $this->ticket = $ticket;
        $this->manager = $manager;
        $this->isApproved = $isApproved;
        $this->note = $note;
    }

    public function envelope(): Envelope
    {
        $badge = $this->isApproved ? '✅ [ONAYLANDI]' : '❌ [REDDEDİLDİ]';
        return new Envelope(
            subject: "{$badge} {$this->ticket->ticket_no} - {$this->ticket->subject}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.ticket_approval_result',
            with: [
                'ticket' => $this->ticket,
                'manager' => $this->manager,
                'isApproved' => $this->isApproved,
                'note' => $this->note,
            ]
        );
    }
}
