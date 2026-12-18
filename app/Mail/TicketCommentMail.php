<?php

namespace App\Mail;

use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TicketCommentMail extends Mailable
{
    use Queueable, SerializesModels;

    public Ticket $ticket;
    public TicketComment $comment;
    public User $recipient;

    public function __construct(Ticket $ticket, TicketComment $comment, User $recipient)
    {
        $this->ticket = $ticket;
        $this->comment = $comment;
        $this->recipient = $recipient;
    }

    public function envelope(): Envelope
    {
        $authorName = $this->comment->user ? $this->comment->user->full_name : 'BT Ekibi';
        return new Envelope(
            subject: "[YENİ YANIT - {$authorName}] {$this->ticket->ticket_no} - {$this->ticket->subject}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.ticket_comment',
            with: [
                'ticket' => $this->ticket,
                'comment' => $this->comment,
                'recipient' => $this->recipient,
            ]
        );
    }
}
