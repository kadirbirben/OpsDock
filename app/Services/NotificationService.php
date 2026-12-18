<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserNotificationRead;

class NotificationService
{
    /**
     * Oturum açmış kullanıcı için canlı bildirimleri ve alarmları derler.
     */
    public function getNotifications(?User $user = null): array
    {
        $user = $user ?? auth()->user();
        if (!$user) {
            return [
                'count' => 0,
                'urgent_count' => 0,
                'items' => [],
                'history_items' => [],
            ];
        }

        $items = [];

        // 1. YÖNETİCİ ONAY BİLDİRİMLERİ (Amirler ve Departman Müdürleri)
        if ($user->isManager()) {
            $this->collectManagerApprovals($user, $items);
        }

        // 2. KULLANICININ KENDİ TALEPLERİNE AİT BİLDİRİMLER (Tüm kullanıcılar)
        $this->collectUserTicketNotifications($user, $items);

        // 3. TEKNİK EKİP VE OPERASYONEL BİLDİRİMLER (Destek personelleri)
        $this->collectStaffNotifications($user, $items);

        // 4. SİSTEM VE GÜVENLİK ALARMLARI (Super Admin & IT Manager)
        if ($user->isSuperAdmin() || $user->isItManager()) {
            $this->collectSecurityAlerts($items);
        }

        // Kullanıcının daha önce tıkladığı / düşürdüğü bildirim anahtarları
        $readKeys = UserNotificationRead::where('user_id', $user->id)
            ->pluck('notification_key')
            ->toArray();
        $readKeyMap = array_flip($readKeys);

        $activeItems = [];
        $historyItems = [];

        foreach ($items as $key => $item) {
            if (isset($readKeyMap[$key])) {
                $item['is_read'] = true;
                $historyItems[] = $item;
            } else {
                $item['is_read'] = false;
                $activeItems[] = $item;
            }
        }

        // Acil olan aktif alarmları say
        $urgentCount = count(array_filter($activeItems, fn($i) => !empty($i['is_urgent'])));

        return [
            'count' => count($activeItems),
            'urgent_count' => $urgentCount,
            'items' => array_values($activeItems),
            'history_items' => array_values($historyItems),
        ];
    }

    /**
     * Belirtilen tekil bildirimi kullanıcı için düşür / okundu say
     */
    public function dismiss(User $user, string $notificationKey): bool
    {
        if (empty($notificationKey)) {
            return false;
        }

        UserNotificationRead::firstOrCreate(
            [
                'user_id' => $user->id,
                'notification_key' => $notificationKey,
            ],
            [
                'read_at' => now(),
            ]
        );

        return true;
    }

    /**
     * Kullanıcının o anki tüm aktif bildirimlerini tek tıkla düşür / temizle
     */
    public function dismissAll(User $user): int
    {
        $notifications = $this->getNotifications($user);
        $count = 0;

        foreach ($notifications['items'] as $item) {
            $key = $item['id'] ?? null;
            if ($key) {
                UserNotificationRead::firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'notification_key' => $key,
                    ],
                    [
                        'read_at' => now(),
                    ]
                );
                $count++;
            }
        }

        return $count;
    }

    /**
     * 1. Aşama ve 2. Aşama Onay Bekleyen Talepler
     */
    protected function collectManagerApprovals(User $user, array &$items): void
    {
        $subordinateUserIds = User::where('manager_id', $user->id)->pluck('id')->toArray();
        $managedDeptIds = Department::where('manager_id', $user->id)->pluck('id')->toArray();

        // 1. Aşama: Birim Amiri Onayı Bekleyenler
        if (!empty($subordinateUserIds) || !empty($managedDeptIds)) {
            $stage1Tickets = Ticket::with(['requester', 'department'])
                ->where('status', 'waiting_manager')
                ->where('approval_stage', 1)
                ->where(function ($q) use ($subordinateUserIds, $managedDeptIds) {
                    if (!empty($subordinateUserIds)) {
                        $q->whereIn('requester_id', $subordinateUserIds);
                    }
                    if (!empty($managedDeptIds)) {
                        $q->orWhereIn('department_id', $managedDeptIds);
                    }
                })
                ->latest()
                ->take(8)
                ->get();

            foreach ($stage1Tickets as $ticket) {
                $requesterName = $ticket->requester?->full_name ?? 'Personel';
                $key = 'approval_s1_' . $ticket->id;
                $items[$key] = [
                    'id' => $key,
                    'title' => 'Amir Onayı Bekleniyor',
                    'message' => "{$ticket->ticket_no}: {$requesterName} - {$ticket->subject}",
                    'time' => $ticket->created_at?->diffForHumans() ?? '',
                    'url' => route('tickets.show', ['ticket' => $ticket->id, 'module' => $ticket->module]),
                    'icon' => 'bi-shield-fill-exclamation',
                    'icon_color' => 'text-danger',
                    'badge' => '1. Aşama Onay',
                    'badge_class' => 'bg-danger-subtle text-danger border border-danger-subtle',
                    'is_urgent' => true,
                ];
            }
        }

        // 2. Aşama: Hedef Departman Çapraz Onayı Bekleyenler
        if (!empty($managedDeptIds)) {
            $stage2Tickets = Ticket::with(['requester', 'department'])
                ->where('status', 'waiting_manager')
                ->where('approval_stage', 2)
                ->whereIn('target_department_id', $managedDeptIds)
                ->latest()
                ->take(8)
                ->get();

            foreach ($stage2Tickets as $ticket) {
                $deptName = $ticket->department?->name ?? 'Farklı Birim';
                $requesterName = $ticket->requester?->full_name ?? 'Personel';
                $key = 'approval_s2_' . $ticket->id;
                $items[$key] = [
                    'id' => $key,
                    'title' => 'Çapraz Departman Onayı',
                    'message' => "{$ticket->ticket_no}: {$deptName} ({$requesterName}) verinize erişim istiyor.",
                    'time' => $ticket->created_at?->diffForHumans() ?? '',
                    'url' => route('tickets.show', ['ticket' => $ticket->id, 'module' => $ticket->module]),
                    'icon' => 'bi-diagram-3-fill',
                    'icon_color' => 'text-warning',
                    'badge' => '2. Aşama Çapraz Onay',
                    'badge_class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                    'is_urgent' => true,
                ];
            }
        }
    }

    /**
     * Kullanıcının Kendi Talepleriyle İlgili Güncellemeler
     */
    protected function collectUserTicketNotifications(User $user, array &$items): void
    {
        // 1. Teknisyenin yanıt/bilgi beklediği talepler
        $waitingUserTickets = Ticket::where('requester_id', $user->id)
            ->where('status', 'waiting_user')
            ->latest('updated_at')
            ->take(5)
            ->get();

        foreach ($waitingUserTickets as $ticket) {
            $key = 'waiting_user_' . $ticket->id;
            $items[$key] = [
                'id' => $key,
                'title' => 'Sizden Yanıt Bekleniyor',
                'message' => "{$ticket->ticket_no}: Teknisyen bilgi bekliyor: {$ticket->subject}",
                'time' => $ticket->updated_at?->diffForHumans() ?? '',
                'url' => route('tickets.show', ['ticket' => $ticket->id, 'module' => $ticket->module]),
                'icon' => 'bi-chat-dots-fill',
                'icon_color' => 'text-primary',
                'badge' => 'Bilgi Bekleniyor',
                'badge_class' => 'bg-primary-subtle text-primary border border-primary-subtle',
                'is_urgent' => true,
            ];
        }

        // 2. Son 14 günde çözülen veya kapatılan talepler
        $resolvedTickets = Ticket::where('requester_id', $user->id)
            ->whereIn('status', ['solved', 'closed'])
            ->where('updated_at', '>=', now()->subDays(14))
            ->latest('updated_at')
            ->take(8)
            ->get();

        foreach ($resolvedTickets as $ticket) {
            $key = 'resolved_' . $ticket->id;
            $items[$key] = [
                'id' => $key,
                'title' => 'Talebiniz Çözüldü',
                'message' => "{$ticket->ticket_no}: {$ticket->subject}",
                'time' => $ticket->updated_at?->diffForHumans() ?? '',
                'url' => route('tickets.show', ['ticket' => $ticket->id, 'module' => $ticket->module]),
                'icon' => 'bi-check-circle-fill',
                'icon_color' => 'text-success',
                'badge' => 'Çözüldü',
                'badge_class' => 'bg-success-subtle text-success border border-success-subtle',
                'is_urgent' => false,
            ];
        }

        // 3. Son 14 günde onay/red sonucu çıkan talepler
        $approvalResultTickets = Ticket::where('requester_id', $user->id)
            ->whereIn('approval_status', ['approved', 'rejected'])
            ->where('updated_at', '>=', now()->subDays(14))
            ->latest('updated_at')
            ->take(8)
            ->get();

        foreach ($approvalResultTickets as $ticket) {
            $isApproved = ($ticket->approval_status === 'approved');
            $key = 'approval_res_' . $ticket->id;
            $items[$key] = [
                'id' => $key,
                'title' => $isApproved ? 'Talebiniz Onaylandı' : 'Talebiniz Reddedildi',
                'message' => "{$ticket->ticket_no}: {$ticket->subject}",
                'time' => $ticket->updated_at?->diffForHumans() ?? '',
                'url' => route('tickets.show', ['ticket' => $ticket->id, 'module' => $ticket->module]),
                'icon' => $isApproved ? 'bi-patch-check-fill' : 'bi-x-circle-fill',
                'icon_color' => $isApproved ? 'text-success' : 'text-danger',
                'badge' => $isApproved ? 'Onaylandı' : 'Reddedildi',
                'badge_class' => $isApproved ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle',
                'is_urgent' => !$isApproved,
            ];
        }
    }

    /**
     * Teknik Destek Personelleri İçin Operasyonel Alarmlar
     */
    protected function collectStaffNotifications(User $user, array &$items): void
    {
        $managedModules = [];
        foreach (['it', 'erp', 'administrative'] as $mod) {
            if ($user->canManageModule($mod)) {
                $managedModules[] = $mod;
            }
        }

        if (empty($managedModules)) {
            return;
        }

        // 1. Havuzda Atanmamış Yeni Biletler
        $unassignedTickets = Ticket::whereIn('module', $managedModules)
            ->where('status', 'new')
            ->whereNull('assigned_to')
            ->latest()
            ->take(6)
            ->get();

        foreach ($unassignedTickets as $ticket) {
            $key = 'unassigned_' . $ticket->id;
            $items[$key] = [
                'id' => $key,
                'title' => 'Havuzda Yeni Talep',
                'message' => "{$ticket->ticket_no}: {$ticket->subject} (" . strtoupper($ticket->module) . ")",
                'time' => $ticket->created_at?->diffForHumans() ?? '',
                'url' => route('tickets.show', ['ticket' => $ticket->id, 'module' => $ticket->module]),
                'icon' => 'bi-inbox-fill',
                'icon_color' => 'text-info',
                'badge' => 'Atanmamış',
                'badge_class' => 'bg-info-subtle text-info border border-info-subtle',
                'is_urgent' => false,
            ];
        }
    }

    /**
     * Güvenlik ve Sistem Uyarıları (Yöneticiler için)
     */
    protected function collectSecurityAlerts(array &$items): void
    {
        $suspiciousLogs = AuditLog::where('is_suspicious', true)
            ->where('created_at', '>=', now()->subHours(24))
            ->latest()
            ->take(3)
            ->get();

        foreach ($suspiciousLogs as $log) {
            $key = 'security_' . $log->id;
            $items[$key] = [
                'id' => $key,
                'title' => 'Güvenlik / Şüpheli Aktivite',
                'message' => $log->description,
                'time' => $log->created_at?->diffForHumans() ?? '',
                'url' => route('audit-logs.index'),
                'icon' => 'bi-shield-fill-exclamation',
                'icon_color' => 'text-danger',
                'badge' => 'Güvenlik',
                'badge_class' => 'bg-danger-subtle text-danger border border-danger-subtle',
                'is_urgent' => true,
            ];
        }
    }
}
