<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ItTeamNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $emailSubject;
    public array $data;

    public function __construct(string $emailSubject, array $data)
    {
        $this->emailSubject = $emailSubject;
        $this->data = $data;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->emailSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.it_team_notification',
            with: [
                'emailSubject' => $this->emailSubject,
                'data' => $this->data,
                'ticket' => $this->data['ticket'] ?? null,
            ]
        );
    }
}
