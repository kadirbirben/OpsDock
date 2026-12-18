<?php

namespace App\Mail;

use App\Models\AuditLog;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SecurityAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public AuditLog $auditLog;

    public function __construct(AuditLog $auditLog)
    {
        $this->auditLog = $auditLog;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "🚨 [GÜVENLİK RADARI ALARMI] Şüpheli Oturum / Çoklu Hatalı Giriş Tespiti",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.security_alert',
            with: [
                'auditLog' => $this->auditLog,
            ]
        );
    }
}
