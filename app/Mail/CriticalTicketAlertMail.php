<?php

namespace App\Mail;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CriticalTicketAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public Ticket $ticket;
    public User $recipient;

    public function __construct(Ticket $ticket, User $recipient)
    {
        $this->ticket = $ticket;
        $this->recipient = $recipient;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "🚨 [ACİL KRİTİK TALEP] {$this->ticket->ticket_no} - {$this->ticket->subject}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.critical_ticket_alert',
            with: [
                'ticket' => $this->ticket,
                'recipient' => $this->recipient,
            ]
        );
    }
}
