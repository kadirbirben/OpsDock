<?php

namespace App\Mail;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TicketStatusUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public Ticket $ticket;
    public User $user;
    public string $oldStatus;
    public string $newStatus;
    public ?string $note;
    public ?User $actor;

    public function __construct(Ticket $ticket, User $user, string $oldStatus, string $newStatus, ?string $note = null, ?User $actor = null)
    {
        $this->ticket = $ticket;
        $this->user = $user;
        $this->oldStatus = $oldStatus;
        $this->newStatus = $newStatus;
        $this->note = $note;
        $this->actor = $actor;
    }

    public function envelope(): Envelope
    {
        $prefix = match($this->newStatus) {
            'cancelled' => '🚫 [TALEP İPTAL EDİLDİ]',
            'waiting_user' => '❓ [YANITINIZ BEKLENİYOR]',
            'in_progress' => '⚙️ [İŞLEME ALINDI]',
            'in_repair' => '🛠️ [YAPIM VE ONARIM AŞAMASINDA]',
            'on_hold' => '⏸️ [BEKLEMEYE ALINDI]',
            'assigned' => '👤 [UZMAN ATANDI]',
            default => '🔄 [DURUM GÜNCELLENDİ]',
        };

        return new Envelope(
            subject: "{$prefix} {$this->ticket->ticket_no} - {$this->ticket->subject}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.ticket_status_updated',
            with: [
                'ticket' => $this->ticket,
                'user' => $this->user,
                'oldStatus' => $this->oldStatus,
                'newStatus' => $this->newStatus,
                'note' => $this->note,
                'actor' => $this->actor,
            ]
        );
    }
}
