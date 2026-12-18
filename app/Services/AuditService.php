<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Request;

class AuditService
{
    /**
     * Genel amaçlı denetim kaydı oluşturur.
     */
    public static function log(
        string $action,
        string $description,
        mixed $category = 'system',
        string $severity = 'info',
        mixed $model = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        bool $isSuspicious = false,
        ?User $customUser = null,
        ?string $customIp = null
    ): AuditLog {
        // Eğer 3. parametre olarak yanlışlıkla Model nesnesi verildiyse
        if ($category instanceof \Illuminate\Database\Eloquent\Model) {
            $model = $category;
            $category = 'system';
        }
        $categoryStr = is_string($category) ? substr($category, 0, 50) : 'system';

        $authUser = $customUser ?? auth()->user();
        $ip = $customIp ?? Request::ip() ?? '127.0.0.1';
        $userAgent = Request::header('User-Agent');

        $modelType = $model ? get_class($model) : null;
        $modelId = $model ? ($model->id ?? null) : null;

        // Mesai dışı kontrolü (20:00 - 06:00 arası veya Hafta sonu)
        $currentHour = (int)now()->format('H');
        $isWeekend = now()->isWeekend();
        $isOffHours = ($currentHour >= 20 || $currentHour < 6 || $isWeekend);

        if ($isOffHours && in_array($categoryStr, ['auth', 'user', 'department', 'system']) && $severity !== 'info') {
            $isSuspicious = true;
        }

        $userName = $authUser ? $authUser->full_name : ($customUser ? $customUser->full_name : 'SİSTEM / OTOMASYON');

        return AuditLog::create([
            'user_id' => $authUser ? $authUser->id : null,
            'user_name' => $userName,
            'ip_address' => $ip,
            'user_agent' => $userAgent ? substr($userAgent, 0, 500) : null,
            'category' => $categoryStr,
            'action' => substr($action, 0, 50),
            'severity' => substr($severity, 0, 20),
            'model_type' => $modelType ? substr($modelType, 0, 100) : null,
            'model_id' => $modelId ? (string)$modelId : null,
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'is_suspicious' => $isSuspicious,
        ]);
    }

    /**
     * Sistem ve Güvenlik Olaylarını Kaydeder
     */
    public static function logSystem(
        string $action,
        string $description,
        ?array $oldValues = null,
        ?array $newValues = null,
        string $severity = 'info'
    ): AuditLog {
        return self::log(
            action: $action,
            description: $description,
            category: 'system',
            severity: $severity,
            oldValues: $oldValues,
            newValues: $newValues
        );
    }

    /**
     * Oturum ve Güvenlik Olaylarını Kaydeder (Brute-force tespitiyle)
     */
    public static function logAuth(
        string $action,
        string $description,
        string $severity = 'info',
        ?string $attemptedUsername = null,
        bool $isSuspicious = false
    ): AuditLog {
        $ip = Request::ip() ?? '127.0.0.1';
        $authUser = auth()->user();

        // 🚨 Brute-Force / Çoklu Hatalı Şifre Radarı:
        // Son 5 dakika içinde aynı IP'den veya kullanıcı adından 3'ten fazla hatalı giriş yapıldıysa
        if ($action === 'auth.login_failed') {
            $likeOp = \Illuminate\Support\Facades\DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $recentFails = AuditLog::where('action', 'auth.login_failed')
                ->where(function ($q) use ($ip, $attemptedUsername, $likeOp) {
                    $q->where('ip_address', $ip);
                    if ($attemptedUsername) {
                        $q->orWhere('description', $likeOp, "%{$attemptedUsername}%");
                    }
                })
                ->where('created_at', '>=', now()->subMinutes(5))
                ->count();

            if ($recentFails >= 2) { // 3. ve üzeri başarısız deneme
                $isSuspicious = true;
                $severity = 'danger';
                $description = "🚨 ÇOKLU HATALI GİRİŞ ALARMI: {$description} (Son 5 dk içinde {$recentFails}+ başarısız deneme!)";
            }
        }

        $userName = $authUser ? $authUser->full_name : ($attemptedUsername ? "Kullanıcı: {$attemptedUsername}" : 'Misafir / Bilinmeyen');

        $auditLog = self::log(
            action: $action,
            description: $description,
            category: 'auth',
            severity: $severity,
            isSuspicious: $isSuspicious,
            customUser: $authUser
        );

        if ($isSuspicious && $action === 'auth.login_failed' && \App\Models\NotificationSetting::isEnabled('security_alert')) {
            try {
                $admins = User::where('status', true)
                    ->whereHas('roles', fn($r) => $r->whereIn('name', ['super_admin', 'it_manager']))
                    ->whereNotNull('email')->get();

                foreach ($admins as $admin) {
                    \Illuminate\Support\Facades\Mail::to($admin->email)->send(new \App\Mail\SecurityAlertMail($auditLog));
                }
            } catch (\Throwable $e) {
                logger()->error("Güvenlik alarmı e-postası gönderilemedi: {$e->getMessage()}");
            }
        }

        return $auditLog;
    }

    /**
     * Destek Talebi (Ticket) Olaylarını Kaydeder
     */
    public static function logTicket(
        Ticket $ticket,
        string $action,
        string $description,
        ?array $oldValues = null,
        ?array $newValues = null,
        string $severity = 'info'
    ): AuditLog {
        return self::log(
            action: $action,
            description: $description,
            category: 'ticket',
            severity: $severity,
            model: $ticket,
            oldValues: $oldValues,
            newValues: $newValues
        );
    }

    /**
     * Kullanıcı ve Yetki Değişikliklerini Kaydeder (Diff ile)
     */
    public static function logUser(
        User $user,
        string $action,
        string $description,
        ?array $oldValues = null,
        ?array $newValues = null,
        string $severity = 'info',
        bool $isSuspicious = false
    ): AuditLog {
        return self::log(
            action: $action,
            description: $description,
            category: 'user',
            severity: $severity,
            model: $user,
            oldValues: $oldValues,
            newValues: $newValues,
            isSuspicious: $isSuspicious
        );
    }

    /**
     * Departman Olaylarını Kaydeder
     */
    public static function logDepartment(
        Department $dept,
        string $action,
        string $description,
        ?array $oldValues = null,
        ?array $newValues = null,
        string $severity = 'info'
    ): AuditLog {
        return self::log(
            action: $action,
            description: $description,
            category: 'department',
            severity: $severity,
            model: $dept,
            oldValues: $oldValues,
            newValues: $newValues
        );
    }

    /**
     * Active Directory Senkronizasyon Olayını Kaydeder
     */
    public static function logLdap(
        string $description,
        int $activeCount = 0,
        int $disabledCount = 0,
        bool $isAuto = false
    ): AuditLog {
        $trigger = $isAuto ? 'Zamanlanmış Görev (Windows Task Scheduler)' : 'Manuel Yönetici Tetiklemesi';
        $fullDesc = "Active Directory Senkronizasyonu tamamlandı ({$trigger}). Aktif: {$activeCount}, Devre Dışı: {$disabledCount}. {$description}";

        return self::log(
            action: 'ldap.sync',
            description: $fullDesc,
            category: 'ldap',
            severity: 'info',
            newValues: [
                'active_users' => $activeCount,
                'disabled_users' => $disabledCount,
                'trigger' => $trigger,
            ]
        );
    }

    /**
     * E-Posta Gönderim Durumunu Kaydeder
     */
    public static function logMail(
        string $to,
        string $subject,
        bool $success,
        ?string $error = null,
        ?int $ticketId = null
    ): AuditLog {
        $statusText = $success ? 'Başarıyla İletildi (250 OK)' : "Gönderim Başarısız: {$error}";
        $severity = $success ? 'info' : 'warning';

        return self::log(
            action: $success ? 'mail.sent' : 'mail.failed',
            description: "E-Posta [{$to}] adresine gönderildi. Konu: '{$subject}'. Durum: {$statusText}",
            category: 'mail',
            severity: $severity,
            model: $ticketId ? Ticket::find($ticketId) : null,
            isSuspicious: !$success
        );
    }

    /**
     * 🔄 Zaman Makinesi (Rollback):
     * Kaydedilen eski değerleri (old_values) hedeflenen modele geri yükler.
     */
    public static function rollback(AuditLog $auditLog): array
    {
        if (empty($auditLog->old_values) || empty($auditLog->model_type) || empty($auditLog->model_id)) {
            return ['status' => false, 'message' => 'Bu kayıt için geri yüklenebilecek eski veri bulunamadı.'];
        }

        $modelClass = $auditLog->model_type;
        $model = $modelClass::find($auditLog->model_id);

        if (!$model) {
            return ['status' => false, 'message' => 'Geri yüklenmek istenen hedef nesne veritabanında bulunamadı.'];
        }

        $currentValues = [];
        foreach ($auditLog->old_values as $key => $val) {
            $currentValues[$key] = $model->{$key} ?? null;
        }

        // Eski değerleri uygula
        $model->update($auditLog->old_values);

        // Rollback işleminin kendisini de logla
        self::log(
            action: 'system.rollback',
            description: "Geri Alma (Rollback) İşlemi: #{$auditLog->id} numaralı logdaki değişiklikler geri alındı.",
            category: 'system',
            severity: 'warning',
            model: $model,
            oldValues: $currentValues,
            newValues: $auditLog->old_values
        );

        return [
            'status' => true,
            'message' => "Değişiklik başarıyla geri alındı ve #{$auditLog->id} nolu kaydın önceki durumuna döndürüldü."
        ];
    }
}
