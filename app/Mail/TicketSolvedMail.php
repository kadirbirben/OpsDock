<?php

namespace App\Mail;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TicketSolvedMail extends Mailable
{
    use Queueable, SerializesModels;

    public Ticket $ticket;
    public User $user;

    public function __construct(Ticket $ticket, User $user)
    {
        $this->ticket = $ticket;
        $this->user = $user;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "🎉 [TALEP ÇÖZÜLDÜ] {$this->ticket->ticket_no} - {$this->ticket->subject}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.ticket_solved',
            with: [
                'ticket' => $this->ticket,
                'user' => $this->user,
            ]
        );
    }
}
