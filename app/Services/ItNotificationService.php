<?php

namespace App\Services;

use App\Mail\ItTeamNotificationMail;
use App\Models\AuditLog;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ItNotificationService
{
    /**
     * Active Directory (OU=IT) ve BT Rollerindeki tüm aktif personelleri döndürür.
     */
    public function getItRecipients(): array
    {
        return $this->filterRecipients(fn (User $user) => $user->isItStaff() || $user->isItManager() || $user->isSuperAdmin());
    }

    /**
     * ERP ve Kurumsal Sistemler ekibindeki tüm aktif personelleri döndürür.
     */
    public function getErpRecipients(): array
    {
        return $this->filterRecipients(fn (User $user) => $user->isErpStaff());
    }

    /**
     * İdari İşler ekibindeki tüm aktif personelleri döndürür.
     */
    public function getAdminRecipients(): array
    {
        return $this->filterRecipients(fn (User $user) => $user->isAdminAffairsStaff());
    }

    /**
     * Biletin modülüne göre ilgili uzman alıcıları döndürür.
     */
    public function getRecipientsForModule(?string $module): array
    {
        return match ($module ?? 'it') {
            'erp' => $this->getErpRecipients(),
            'administrative' => $this->getAdminRecipients(),
            default => $this->getItRecipients(),
        };
    }

    /**
     * Verilen filtre koşuluna göre geçerli e-postalı aktif kullanıcıları toplar.
     */
    protected function filterRecipients(callable $filter): array
    {
        $recipients = [];

        $users = User::with('department')
            ->where('status', true)
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->get();

        foreach ($users as $user) {
            $email = trim(strtolower($user->email));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            if ($filter($user)) {
                $recipients[$email] = [
                    'email' => $email,
                    'name' => $user->full_name,
                    'user_id' => $user->id,
                ];
            }
        }

        return array_values($recipients);
    }

    /**
     * 1. Yeni Destek Talebi Açıldığında İlgili Modülün Uzman Ekibine Bildir
     */
    public function notifyTicketCreated(Ticket $ticket, ?User $actor = null): bool
    {
        $recipients = $this->getRecipientsForModule($ticket->module);
        if (empty($recipients)) {
            return false;
        }

        $moduleTag = match ($ticket->module ?? 'it') {
            'erp' => 'ERP TALEBİ',
            'administrative' => 'İDARİ TALEP',
            default => 'BT TALEBİ',
        };

        $subject = "🔔 [{$moduleTag}] #{$ticket->ticket_no} - {$ticket->subject}";
        $data = [
            'action_type' => 'created',
            'action_title' => "Yeni {$ticket->module_name} Talebi Oluşturuldu",
            'action_badge' => $moduleTag,
            'action_badge_color' => $ticket->module_enum->iconColor(),
            'actor_name' => $actor ? $actor->full_name : ($ticket->requester->full_name ?? 'Kullanıcı'),
            'actor_role' => $actor ? $actor->role_badge : 'Talep Sahibi',
            'ticket' => $ticket,
            'details' => [
                'Talep No'     => $ticket->ticket_no,
                'Hizmet Masası'=> $ticket->module_name,
                'Başlık'       => $ticket->subject,
                'Kategori'     => $ticket->category,
                'Talep Sahibi' => ($ticket->requester->full_name ?? 'Belirtilmedi') . ' (' . ($ticket->department->name ?? '-') . ')',
                'Açıklama'     => $ticket->description,
            ],
            'action_url' => url('/tickets/' . $ticket->id),
        ];

        return $this->sendBulkNotification($recipients, $subject, $ticket, $data, $actor);
    }

    /**
     * 2. Talep Durumu Değiştiğinde İlgili Modülün Ekibine Bildir
     */
    public function notifyTicketStatusChanged(Ticket $ticket, string $oldStatus, string $newStatus, ?string $summary = null, ?User $actor = null): bool
    {
        if ($oldStatus === $newStatus) {
            return false;
        }

        $recipients = $this->getRecipientsForModule($ticket->module);
        if (empty($recipients)) {
            return false;
        }

        $oldEnum = \App\Enums\TicketStatus::tryFrom($oldStatus);
        $newEnum = \App\Enums\TicketStatus::tryFrom($newStatus);

        $oldLabel = $oldEnum?->label() ?? $oldStatus;
        $newLabel = $newEnum?->label() ?? $newStatus;
        $shortLabel = $newEnum?->shortLabel() ?? $newStatus;
        $badgeColor = $newEnum?->badgeColor() ?? '#0284c7';
        $moduleTag = $ticket->module_enum->shortLabel();

        $subject = "🔄 [{$moduleTag} | {$shortLabel}] #{$ticket->ticket_no} - {$ticket->subject}";
        $data = [
            'action_type' => 'status_change',
            'action_title' => "Talep Durumu Değiştirildi ({$oldLabel} ➔ {$newLabel})",
            'action_badge' => mb_strtoupper($shortLabel, 'UTF-8'),
            'action_badge_color' => $badgeColor,
            'actor_name' => $actor ? $actor->full_name : 'Sistem',
            'actor_role' => $actor ? $actor->role_badge : 'Sistem',
            'ticket' => $ticket,
            'details' => [
                'Talep No' => $ticket->ticket_no,
                'Hizmet Masası' => $ticket->module_name,
                'Önceki Durum' => $oldLabel,
                'Yeni Durum' => $newLabel,
                'İşlemi Yapan' => $actor ? $actor->full_name : 'Sistem',
                'Çözüm / Güncelleme Notu' => !empty($summary) ? $summary : 'Belirtilmedi',
            ],
            'action_url' => url('/tickets/' . $ticket->id),
        ];

        return $this->sendBulkNotification($recipients, $subject, $ticket, $data, $actor);
    }

    /**
     * 3. Talep Sahibi / Kullanıcı Yorum Yazdığında İlgili Ekibe Bildir
     */
    public function notifyTicketCommented(Ticket $ticket, TicketComment $comment, ?User $actor = null): bool
    {
        $recipients = $this->getRecipientsForModule($ticket->module);
        if (empty($recipients)) {
            return false;
        }

        $moduleTag = $ticket->module_enum->shortLabel();
        $subject = "💬 [{$moduleTag} | YENİ YORUM] #{$ticket->ticket_no} - {$ticket->subject}";
        $data = [
            'action_type' => 'comment',
            'action_title' => 'Talebe Yeni Bir Yanıt Eklendi',
            'action_badge' => 'YENİ YORUM',
            'action_badge_color' => '#8b5cf6',
            'actor_name' => $actor ? $actor->full_name : ($comment->user->full_name ?? 'Kullanıcı'),
            'actor_role' => $actor ? $actor->role_badge : 'Kullanıcı',
            'ticket' => $ticket,
            'details' => [
                'Talep No' => $ticket->ticket_no,
                'Hizmet Masası' => $ticket->module_name,
                'Yorum Yapan' => $actor ? $actor->full_name : ($comment->user->full_name ?? 'Kullanıcı'),
                'Yorum İçeriği' => $comment->comment,
            ],
            'action_url' => url('/tickets/' . $ticket->id),
        ];

        return $this->sendBulkNotification($recipients, $subject, $ticket, $data, $actor);
    }

    /**
     * 4. Talep Bir Personele Atandığında İlgili Ekibe Bildir
     */
    public function notifyTicketAssigned(Ticket $ticket, User $assignedTo, ?User $actor = null): bool
    {
        $recipients = $this->getRecipientsForModule($ticket->module);
        if (empty($recipients)) {
            return false;
        }

        $moduleTag = $ticket->module_enum->shortLabel();
        $subject = "👤 [{$moduleTag} | PERSONEL ATANDI] #{$ticket->ticket_no} - {$ticket->subject} ➔ {$assignedTo->full_name}";
        $data = [
            'action_type' => 'assigned',
            'action_title' => "Talep Uzmana Atandı ({$assignedTo->full_name})",
            'action_badge' => 'ATAMA YAPILDI',
            'action_badge_color' => '#0d9488',
            'actor_name' => $actor ? $actor->full_name : 'Birim Yöneticisi',
            'actor_role' => $actor ? $actor->role_badge : 'Birim Yöneticisi',
            'ticket' => $ticket,
            'details' => [
                'Talep No' => $ticket->ticket_no,
                'Hizmet Masası' => $ticket->module_name,
                'Atanan Uzman' => $assignedTo->full_name . ' (' . $assignedTo->email . ')',
                'Atamayı Yapan' => $actor ? $actor->full_name : 'Sistem',
                'Talep Durumu' => $ticket->status,
            ],
            'action_url' => url('/tickets/' . $ticket->id),
        ];

        return $this->sendBulkNotification($recipients, $subject, $ticket, $data, $actor);
    }

    /**
     * Toplu E-Posta Gönderimi ve Denetim Günlüğü Kaydı
     * Tek bir SMTP oturumunda (BCC) toplu gönderim yapar; her kullanıcı için ayrı ayrı
     * SMTP el sıkışması yapmadığı için 10-15 saniyelik gecikmeyi 1 saniyeye düşürür.
     */
    protected function sendBulkNotification(array $recipients, string $subject, Ticket $ticket, array $data, ?User $actor = null): bool
    {
        if (!\App\Models\NotificationSetting::isEnabled('it_team_notification')) {
            Log::info("Ekip Havuzu Bildirimi ('it_team_notification') admin ayarlarından kapatıldığı için gönderilmedi. Talep: #{$ticket->ticket_no}");
            return true;
        }

        $emails = [];
        $actorEmail = $actor ? strtolower(trim($actor->email ?? '')) : null;

        // 🛡️ İşlemi yapan kişiyi (aktörü) bildirim listesinden çıkar (kendi yaptığı işlem için kendine e-posta gitmesin)
        $emails = [];
        foreach ($recipients as $recipient) {
            $email = strtolower(trim($recipient['email']));
            if ($actorEmail && $email === $actorEmail) {
                continue;
            }
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $emails[$email] = $email;
            }
        }

        $emails = array_values($emails);

        if (empty($emails)) {
            return true;
        }

        try {
            $primary = array_shift($emails);
            $mail = Mail::to($primary);
            if (!empty($emails)) {
                $mail->bcc($emails);
            }
            $mail->send(new ItTeamNotificationMail($subject, $data));

            AuditService::logMail($primary, $subject, true, null, $ticket->id);
            foreach ($emails as $email) {
                AuditService::logMail($email, $subject, true, null, $ticket->id);
            }
            return true;
        } catch (\Throwable $e) {
            Log::error("BT Bildirim E-Postası gönderilemedi: " . $e->getMessage());
            AuditService::logMail($primary ?? 'unknown', $subject, false, $e->getMessage(), $ticket->id);
            foreach ($emails as $email) {
                AuditService::logMail($email, $subject, false, $e->getMessage(), $ticket->id);
            }
            return false;
        }
    }
}
