<?php

namespace App\Mail;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TicketAssignedMail extends Mailable
{
    use Queueable, SerializesModels;

    public Ticket $ticket;
    public User $specialist;

    public function __construct(Ticket $ticket, User $specialist)
    {
        $this->ticket = $ticket;
        $this->specialist = $specialist;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[İŞ ATAMASI] {$this->ticket->ticket_no} - {$this->ticket->subject}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.ticket_assigned',
            with: [
                'ticket' => $this->ticket,
                'specialist' => $this->specialist,
            ]
        );
    }
}
