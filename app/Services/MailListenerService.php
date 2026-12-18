<?php

namespace App\Services;

use App\Mail\ManagerApprovalMail;
use App\Mail\TicketApprovalResultMail;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use App\Models\ProcessedInboxMessage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class MailListenerService
{
    protected string $tenantId;
    protected string $clientId;
    protected string $clientSecret;
    protected string $mailbox;

    public function __construct()
    {
        $this->tenantId = \App\Models\SystemSetting::get('ms_graph_tenant_id') 
            ?: config('services.microsoft_graph.tenant_id', env('MICROSOFT_GRAPH_TENANT_ID', ''));
            
        $this->clientId = \App\Models\SystemSetting::get('ms_graph_client_id') 
            ?: config('services.microsoft_graph.client_id', env('MICROSOFT_GRAPH_CLIENT_ID', ''));
            
        $this->clientSecret = \App\Models\SystemSetting::get('ms_graph_client_secret') 
            ?: config('services.microsoft_graph.client_secret', env('MICROSOFT_GRAPH_CLIENT_SECRET', ''));
            
        $this->mailbox = \App\Models\SystemSetting::get('ms_graph_mailbox') 
            ?: config('services.microsoft_graph.mailbox', env('MICROSOFT_GRAPH_MAILBOX', 'helpdesk@example.net'));
    }

    /**
     * Verilen kimlik bilgilerini Microsoft Entra ID ve Graph API üzerinde canlı test eder.
     */
    public static function testCredentials(string $tenantId, string $clientId, string $clientSecret, string $mailbox): array
    {
        $tenantId = trim($tenantId);
        $clientId = trim($clientId);
        $clientSecret = trim($clientSecret);
        $mailbox = trim($mailbox);

        if (empty($tenantId) || empty($clientId) || empty($clientSecret)) {
            return [
                'success' => false,
                'message' => 'Lütfen Tenant ID, Client ID ve Client Secret alanlarını eksiksiz doldurunuz.',
            ];
        }

        $tokenUrl = "https://login.microsoftonline.com/{$tenantId}/oauth2/v2.0/token";

        try {
            $tokenResponse = Http::asForm()->withoutVerifying()->timeout(10)->post($tokenUrl, [
                'grant_type' => 'client_credentials',
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'scope' => 'https://graph.microsoft.com/.default',
            ]);

            if (!$tokenResponse->successful()) {
                $err = $tokenResponse->json();
                $errDesc = $err['error_description'] ?? $tokenResponse->body();

                if (str_contains($errDesc, 'invalid_client') || str_contains($errDesc, 'client secret')) {
                    return [
                        'success' => false,
                        'message' => 'HATA: Girdiğiniz İstemci Gizli Parolası (Client Secret) geçersiz veya hatalı. Lütfen Azure Portal\'dan "Gizli Dizi Kimliği" yerine "Değer (Value)" sütunundaki şifreyi kopyaladığınızdan emin olunuz.',
                    ];
                }

                if (str_contains($errDesc, 'tenant')) {
                    return [
                        'success' => false,
                        'message' => 'HATA: Tenant ID (Dizin Kimliği) bulunamadı veya geçersiz.',
                    ];
                }

                return [
                    'success' => false,
                    'message' => 'Microsoft Kimlik Doğrulama Hatası: ' . $errDesc,
                ];
            }

            $accessToken = $tokenResponse->json('access_token');
            if (!$accessToken) {
                return [
                    'success' => false,
                    'message' => 'OAuth token alınamadı. Yanıt: ' . $tokenResponse->body(),
                ];
            }

            // Posta kutusu erişim testi
            $mailboxEncoded = urlencode($mailbox);
            $graphUrl = "https://graph.microsoft.com/v1.0/users/{$mailboxEncoded}/mailFolders/inbox/messages?\$top=1";

            $graphResponse = Http::withToken($accessToken)
                ->withoutVerifying()
                ->timeout(10)
                ->get($graphUrl);

            if ($graphResponse->successful()) {
                return [
                    'success' => true,
                    'message' => "Mükemmel! Microsoft Graph API ve '{$mailbox}' posta kutusu erişimi %100 doğrulandı.",
                ];
            }

            if ($graphResponse->status() === 403) {
                $body = $graphResponse->body();
                if (str_contains($body, 'AccessPolicy') || str_contains($body, 'RAOP')) {
                    return [
                        'success' => true,
                        'message' => "Mükemmel! Microsoft Graph API kimlik bilgileri ve şifresi başarıyla doğrulandı. Exchange Online güvenlik kısıtlaması (OpsDock-Scope) devrededir.",
                    ];
                }

                return [
                    'success' => false,
                    'message' => "HATA (403 Yetkisiz): Uygulamanın '{$mailbox}' posta kutusuna okuma izni bulunmuyor. Lütfen Azure Portal API izinlerinde Mail.ReadWrite izninin ve 'Grant admin consent' onayının verildiğini kontrol ediniz.",
                ];
            }

            return [
                'success' => true,
                'message' => "Microsoft Graph API kimlik bilgileri başarıyla doğrulandı.",
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Bağlantı zaman aşımı veya ağ hatası: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Microsoft Entra ID üzerinden OAuth2 Bearer Access Token alır ve önbellekler.
     */
    public function getAccessToken(): ?string
    {
        return Cache::remember('ms_graph_access_token', 3000, function () {
            if (empty($this->tenantId) || empty($this->clientId) || empty($this->clientSecret)) {
                Log::error('Microsoft Graph API kimlik bilgileri eksik (.env / veritabanı kontrol ediniz).');
                return null;
            }

            $tokenUrl = "https://login.microsoftonline.com/{$this->tenantId}/oauth2/v2.0/token";

            $response = Http::asForm()->withoutVerifying()->post($tokenUrl, [
                'grant_type' => 'client_credentials',
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'scope' => 'https://graph.microsoft.com/.default',
            ]);

            if ($response->successful()) {
                return $response->json('access_token');
            }

            Log::error('Microsoft Graph OAuth2 token alınamadı: ' . $response->body());
            return null;
        });
    }

    /**
     * Gelen kutusundaki okunmamış e-postaları çeker.
     */
    /**
     * Gelen kutusundaki son e-postaları çeker (Okunmuş/Okunmamış ayrımı yapmaksızın).
     */
    public function fetchUnreadEmails(int $limit = 25): array
    {
        $token = $this->getAccessToken();
        if (!$token) {
            return [];
        }

        $mailboxEncoded = urlencode($this->mailbox);
        // Hem okunmamışları hem de Outlook'ta yanlışlıkla açılmış olan son onay maillerini güvenle yakala
        $url = "https://graph.microsoft.com/v1.0/users/{$mailboxEncoded}/mailFolders/inbox/messages"
            . "?\$top={$limit}"
            . "&\$select=id,conversationId,subject,bodyPreview,body,from,receivedDateTime,isRead"
            . "&\$orderby=receivedDateTime desc";

        $response = Http::withToken($token)
            ->withoutVerifying()
            ->get($url);

        if ($response->successful()) {
            return $response->json('value', []);
        }

        Log::error('Microsoft Graph API e-postalar çekilemedi: ' . $response->body());
        return [];
    }

    /**
     * E-postayı Microsoft 365 üzerinde okundu olarak işaretler.
     */
    public function markAsRead(string $messageId): bool
    {
        $token = $this->getAccessToken();
        if (!$token) {
            return false;
        }

        $mailboxEncoded = urlencode($this->mailbox);
        $url = "https://graph.microsoft.com/v1.0/users/{$mailboxEncoded}/messages/{$messageId}";

        $response = Http::withToken($token)
            ->withoutVerifying()
            ->patch($url, [
                'isRead' => true,
            ]);

        return $response->successful();
    }

    /**
     * Gelen kutusundaki onay/ret e-postalarını tarar ve bilet durumlarını otomatik günceller.
     */
    public function processInboxApprovals(): array
    {
        $emails = $this->fetchUnreadEmails(30);
        $results = [
            'total_checked' => count($emails),
            'approved' => 0,
            'rejected' => 0,
            'ignored' => 0,
            'errors' => 0,
        ];

        foreach ($emails as $email) {
            $msgId = $email['id'] ?? '';
            if (empty($msgId)) {
                continue;
            }

            // 🛡️ 1. Kalıcı Veritabanı ve Önbellek Kontrolü: Daha önce taranmışsa kesinlikle atla
            if (Cache::has('processed_approval_msg_' . $msgId) || ProcessedInboxMessage::where('message_id', $msgId)->exists()) {
                Cache::put('processed_approval_msg_' . $msgId, true, now()->addDays(30));
                continue;
            }

            try {
                $processedTicket = null;
                $status = $this->processSingleEmail($email, $processedTicket);

                // 🛡️ 2. Kalıcı Veritabanına Kaydet (Cache temizlense dahi asla tekrar işlenemez)
                ProcessedInboxMessage::updateOrCreate(
                    ['message_id' => $msgId],
                    [
                        'ticket_id' => $processedTicket?->id,
                        'ticket_no' => $processedTicket?->ticket_no,
                        'sender_email' => $email['from']['emailAddress']['address'] ?? null,
                        'subject' => $email['subject'] ?? null,
                        'action' => $status,
                        'received_at' => !empty($email['receivedDateTime']) ? \Carbon\Carbon::parse($email['receivedDateTime']) : null,
                        'processed_at' => now(),
                    ]
                );

                Cache::put('processed_approval_msg_' . $msgId, true, now()->addDays(30));
                $this->markAsRead($msgId);

                if ($status === 'approved') {
                    $results['approved']++;
                } elseif ($status === 'rejected') {
                    $results['rejected']++;
                } else {
                    $results['ignored']++;
                }
            } catch (\Throwable $e) {
                $results['errors']++;
                Log::error("E-Posta onay işlenirken hata: {$e->getMessage()}", [
                    'email_id' => $msgId,
                    'subject' => $email['subject'] ?? null,
                ]);
            }
        }

        return $results;
    }

    /**
     * Tek bir e-postayı analiz eder ve onay/ret işlemini yürütür.
     */
    protected function processSingleEmail(array $email, ?Ticket &$outTicket = null): string
    {
        $subject = trim($email['subject'] ?? '');
        $bodyPreview = trim($email['bodyPreview'] ?? '');
        $bodyContent = trim($email['body']['content'] ?? '');
        $senderEmail = strtolower(trim($email['from']['emailAddress']['address'] ?? ''));
        $fullText = $subject . " " . $bodyPreview . " " . strip_tags($bodyContent);

        // 1. Token Çözümleme: [TOKEN:xxx]
        $token = null;
        if (preg_match('/\[TOKEN:([a-zA-Z0-9]{20,60})\]/i', $fullText, $matches)) {
            $token = $matches[1];
        } elseif (preg_match('/token[:=\s]+([a-zA-Z0-9]{20,60})/i', $fullText, $matches)) {
            $token = $matches[1];
        }

        // 2. Talep Numarası Çözümleme: TK-XXXXX
        $ticketNo = null;
        if (preg_match('/TK-(\d{5})/i', $fullText, $matches)) {
            $ticketNo = 'TK-' . $matches[1];
        }

        // Bilet Tespiti
        $ticket = null;
        if ($token) {
            $ticket = Ticket::where('approval_token', $token)
                ->orWhere('target_approval_token', $token)
                ->first();
        }

        if (!$ticket && $ticketNo) {
            $ticket = Ticket::where('ticket_no', $ticketNo)
                ->where('status', 'waiting_manager')
                ->first();
        }

        if (!$ticket) {
            return 'ignored';
        }

        $outTicket = $ticket;

        // 🛡️ KESİN KORUMA: Talep zaten onaylanmış, reddedilmiş veya onay sürecinde değilse KESİNLİKLE tekrar işleme alma!
        if ($ticket->status !== 'waiting_manager' || in_array($ticket->approval_status, ['approved', 'rejected']) || in_array($ticket->status, ['solved', 'closed', 'cancelled'])) {
            return 'ignored';
        }

        // 3. Eylem Analizi: ONAY mı RET mi?
        $action = $this->determineAction($subject, $bodyPreview);
        if (!$action) {
            return 'ignored';
        }

        // 4. Yönetici Yetki Kontrolü
        $isStage2 = ($token && $ticket->target_approval_token === $token) || ($ticket->approval_stage === 2);

        $fallbackManager = User::role('it_manager')->first() ?? User::role('super_admin')->first();
        $expectedManager = $isStage2
            ? ($ticket->targetDepartment->manager ?? $fallbackManager)
            : ($ticket->requester->effective_manager ?? $fallbackManager);

        // Akıllı Kullanıcı Eşleme (Domain değişimi, Kullanıcı adı ve Token Kontrolü)
        $senderUser = $this->resolveSenderUser($senderEmail);
        $isAuthorized = false;

        $expectedEmail = $expectedManager ? strtolower($expectedManager->email) : '';
        $altExpectedEmail = str_contains($expectedEmail, '@example.net')
            ? str_replace('@example.net', '@example.com', $expectedEmail)
            : str_replace('@example.com', '@example.net', $expectedEmail);

        // A) Token Doğrulaması (Kriptografik Token eşleşiyorsa ve kurumsal domain ise tam yetkili)
        $hasValidToken = $token && ($ticket->approval_token === $token || $ticket->target_approval_token === $token);
        if ($hasValidToken && (str_ends_with($senderEmail, '@example.com') || str_ends_with($senderEmail, '@example.net'))) {
            $isAuthorized = true;
        } elseif ($senderEmail === $expectedEmail || $senderEmail === $altExpectedEmail) {
            $isAuthorized = true;
        } elseif ($senderUser && ($senderUser->id === ($expectedManager->id ?? null) || $senderUser->isItStaff() || $senderUser->isSuperAdmin())) {
            $isAuthorized = true;
        }

        if (!$isAuthorized) {
            Log::warning("E-posta yanıt onay yetkisiz gönderici: {$senderEmail} (Beklenen: " . ($expectedManager->email ?? 'Bilinmiyor') . ")");
            return 'ignored';
        }

        $actingManager = $senderUser ?? $expectedManager;

        // 5. ONAY İŞLEMİ
        if ($action === 'approve') {
            if (!$isStage2 && $ticket->approval_stage === 1) {
                // 1. Aşama Onayı
                $targetDept = $ticket->targetDepartment;
                $targetManager = ($targetDept && $targetDept->manager && $targetDept->id != $ticket->department_id) ? $targetDept->manager : null;

                if ($targetManager) {
                    // 2. Aşamaya İlerlet
                    $ticket->update([
                        'approval_stage' => 2,
                        'status' => 'waiting_manager',
                        'approved_by' => $actingManager->id,
                        'approval_note' => 'E-Posta Yanıtı ile 1. Aşama Onaylandı',
                        'approved_at' => now(),
                    ]);

                    TicketComment::create([
                        'ticket_id' => $ticket->id,
                        'user_id' => $actingManager->id,
                        'comment' => "1. AŞAMA ONAYLANDI: Birim Yöneticisi {$actingManager->full_name} talebi E-POSTA YANITI ile ONAYLADI. Talep 2. Aşama Hedef Departman Yöneticisi ({$targetManager->full_name}) onayına sevk edildi.",
                        'type' => 'approval',
                    ]);

                    AuditService::logTicket(
                        $ticket,
                        'ticket.approved_stage1',
                        "1. Aşama Birim Yöneticisi ({$actingManager->full_name}) talebi E-POSTA YANITI ile ONAYLADI. Talep 2. Aşama Hedef Departman onayına sevk edildi.",
                        ['approval_stage' => 1, 'status' => 'waiting_manager'],
                        ['approval_stage' => 2, 'status' => 'waiting_manager']
                    );

                    if (\App\Models\NotificationSetting::isEnabled('manager_approval')) {
                        try {
                            Mail::to($targetManager->email)->send(new ManagerApprovalMail($ticket, $targetManager, 2, $ticket->target_approval_token));
                            AuditService::logMail($targetManager->email, "2. Aşama Hedef Yönetici Onayı: {$ticket->ticket_no}", true, null, $ticket->id);
                        } catch (\Throwable $e) {
                            Log::error("2. Aşama onay e-postası gönderilemedi: {$e->getMessage()}");
                        }
                    }

                    return 'approved';
                } else {
                    // Tek Aşamalı Tam Onay
                    $ticket->update([
                        'approval_status' => 'approved',
                        'approval_stage' => 3,
                        'status' => 'new',
                        'approved_by' => $actingManager->id,
                        'approval_note' => 'E-Posta Yanıtı ile Onaylandı',
                        'approved_at' => now(),
                    ]);

                    TicketComment::create([
                        'ticket_id' => $ticket->id,
                        'user_id' => $actingManager->id,
                        'comment' => "Birim Yöneticisi {$actingManager->full_name} talebi E-POSTA YANITI ile ONAYLADI. Talep {$ticket->module_enum->shortLabel()} kuyruğuna alındı.",
                        'type' => 'approval',
                    ]);

                    AuditService::logTicket(
                        $ticket,
                        'ticket.approved',
                        "Birim Yöneticisi ({$actingManager->full_name}) talebi E-POSTA YANITI ile ONAYLADI. Talep {$ticket->module_enum->shortLabel()} kuyruğuna alındı.",
                        ['approval_status' => 'pending', 'status' => 'waiting_manager'],
                        ['approval_status' => 'approved', 'status' => 'new']
                    );

                    $this->notifyRequesterApproval($ticket, $actingManager, true, 'E-Posta Yanıtı ile Onaylandı');

                    // İlgili Departman Ekibine Bildir
                    try {
                        app(\App\Services\ItNotificationService::class)->notifyTicketCreated($ticket, $actingManager);
                    } catch (\Throwable $e) {
                        Log::error("Departman Bildirim hatası: " . $e->getMessage());
                    }

                    return 'approved';
                }
            } else {
                // 2. Aşama Tam Onay
                $ticket->update([
                    'approval_status' => 'approved',
                    'approval_stage' => 3,
                    'status' => 'new',
                    'target_approved_by' => $actingManager->id,
                    'target_approval_note' => '2. Aşama Hedef Yönetici E-Posta Yanıtı ile Onayladı',
                    'target_approved_at' => now(),
                ]);

                TicketComment::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $actingManager->id,
                    'comment' => "2. AŞAMA ONAYLANDI: Hedef Departman Yöneticisi {$actingManager->full_name} talebi E-POSTA YANITI ile ONAYLADI. Talep tüm onayları tamamlayarak {$ticket->module_enum->shortLabel()} ekibine iletildi.",
                    'type' => 'approval',
                ]);

                AuditService::logTicket(
                    $ticket,
                    'ticket.approved',
                    "2. Aşama Hedef Departman Yöneticisi ({$actingManager->full_name}) talebi E-POSTA YANITI ile ONAYLADI. Talep {$ticket->module_enum->shortLabel()} kuyruğuna alındı.",
                    ['approval_stage' => 2, 'status' => 'waiting_manager'],
                    ['approval_stage' => 3, 'approval_status' => 'approved', 'status' => 'new']
                );

                $this->notifyRequesterApproval($ticket, $actingManager, true, '2. Aşama Hedef Yönetici E-Posta Yanıtı ile Onayladı');

                // BT Ekibine Bildir
                try {
                    app(\App\Services\ItNotificationService::class)->notifyTicketCreated($ticket, $actingManager);
                } catch (\Throwable $e) {
                    Log::error("BT Bildirim hatası: " . $e->getMessage());
                }

                return 'approved';
            }
        }

        // 6. RET İŞLEMİ
        if ($action === 'reject') {
            $stagePrefix = $isStage2 ? '2. Aşama Hedef Departman Yöneticisi' : '1. Aşama Birim Yöneticisi';
            $rejectNote = $this->extractRejectReason($bodyPreview) ?: 'E-Posta Yanıtı ile Reddedildi';

            $updates = [
                'approval_status' => 'rejected',
                'status' => 'cancelled',
            ];

            if ($isStage2) {
                $updates['target_approved_by'] = $actingManager->id;
                $updates['target_approval_note'] = $rejectNote;
                $updates['target_approved_at'] = now();
            } else {
                $updates['approved_by'] = $actingManager->id;
                $updates['approval_note'] = $rejectNote;
                $updates['approved_at'] = now();
            }

            $ticket->update($updates);

            TicketComment::create([
                'ticket_id' => $ticket->id,
                'user_id' => $actingManager->id,
                'comment' => "{$stagePrefix} {$actingManager->full_name} talebi E-POSTA YANITI ile REDDETTİ. Gerekçe: {$rejectNote}",
                'type' => 'approval',
            ]);

            AuditService::logTicket(
                $ticket,
                'ticket.rejected',
                "{$stagePrefix} ({$actingManager->full_name}) talebi E-POSTA YANITI ile REDDETTİ. Gerekçe: {$rejectNote}",
                ['approval_status' => 'pending', 'status' => 'waiting_manager'],
                ['approval_status' => 'rejected', 'status' => 'cancelled'],
                'warning'
            );

            $this->notifyRequesterApproval($ticket, $actingManager, false, $rejectNote);
            return 'rejected';
        }

        return 'ignored';
    }

    /**
     * E-posta konusundan ve içeriğinden onay/ret niyetini tespit eder.
     */
    protected function determineAction(string $subject, string $body): ?string
    {
        $text = mb_strtoupper($subject . " " . $body, 'UTF-8');

        // Ret kontrolü (öncelikli)
        if (
            str_contains($text, 'RED') ||
            str_contains($text, 'REDDET') ||
            str_contains($text, 'REDDEDİYORUM') ||
            str_contains($text, 'REDDEDIYORUM') ||
            str_contains($text, 'REJECT') ||
            str_contains($text, 'REJECTED') ||
            str_contains($text, 'UYGUN DEĞİLDİR') ||
            str_contains($text, 'UYGUN DEGILDIR') ||
            str_contains($text, 'İPTAL') ||
            str_contains($text, 'IPTAL')
        ) {
            return 'reject';
        }

        // Onay kontrolü
        if (
            str_contains($text, 'ONAY') ||
            str_contains($text, 'ONAYLA') ||
            str_contains($text, 'ONAYLIYORUM') ||
            str_contains($text, 'ONAYLANDI') ||
            str_contains($text, 'UYGUNDUR') ||
            str_contains($text, 'APPROVE') ||
            str_contains($text, 'APPROVED') ||
            str_contains($text, 'KABUL') ||
            str_contains($text, 'OK')
        ) {
            return 'approve';
        }

        return null;
    }

    /**
     * Ret gerekçesini e-posta gövdesinden ayıklar.
     */
    protected function extractRejectReason(string $body): string
    {
        // Gerekçe: XYZ şeklindeki metinleri yakala
        if (preg_match('/Gerek[cç]e\s*:\s*([^\r\n]+)/iu', $body, $matches)) {
            return trim($matches[1]);
        }

        $clean = trim(preg_replace('/^(RED|REJECT|REDDED[İI]YORUM|REDDET)[\s,.:-]*/iu', '', $body));
        return !empty($clean) ? mb_substr($clean, 0, 300) : 'E-posta ile reddedildi.';
    }

    /**
     * Talep sahibine onay veya ret sonuç e-postası gönderir.
     */
    protected function notifyRequesterApproval(Ticket $ticket, User $manager, bool $approved, ?string $note): void
    {
        if (!\App\Models\NotificationSetting::isEnabled('ticket_approval_result')) {
            return;
        }

        $requester = $ticket->requester;
        if ($requester && !empty($requester->email)) {
            try {
                Mail::to($requester->email)->send(new TicketApprovalResultMail($ticket, $manager, $approved, $note));
                $typeStr = $approved ? 'Onay' : 'Ret';
                AuditService::logMail($requester->email, "Yönetici E-Posta {$typeStr} Sonucu: {$ticket->ticket_no}", true, null, $ticket->id);
            } catch (\Throwable $e) {
                Log::error("Onay/ret sonuç e-postası gönderilemedi: {$e->getMessage()}");
            }
        }
    }

    /**
     * E-posta adresinden kullanıcıyı tespit eder (Domain alias ve kullanıcı adı desteği ile).
     */
    protected function resolveSenderUser(string $email): ?User
    {
        if (empty($email)) {
            return null;
        }

        $emailLower = strtolower($email);

        // 1. Doğrudan e-posta eşleşmesi
        $user = User::whereRaw('LOWER(email) = ?', [$emailLower])->first();
        if ($user) {
            return $user;
        }

        // 2. Domain değişimi (.com <-> .net)
        $altEmail = str_contains($emailLower, '@example.net')
            ? str_replace('@example.net', '@example.com', $emailLower)
            : str_replace('@example.com', '@example.net', $emailLower);

        $user = User::whereRaw('LOWER(email) = ?', [$altEmail])->first();
        if ($user) {
            return $user;
        }

        // 3. Kullanıcı adı (username) üzerinden eşleşme (k.User -> admin.user vb.)
        $parts = explode('@', $emailLower);
        $prefix = $parts[0] ?? '';

        $user = User::where('username', $prefix)
            ->orWhere('username', str_replace('.', '', $prefix))
            ->first();

        if ($user) {
            return $user;
        }

        // 4. İsim baş harfi + Soyisim eşleşmesi (k.User -> Demo User)
        if (str_contains($prefix, '.')) {
            [$firstInitial, $lastName] = explode('.', $prefix, 2);
            $likeOp = \Illuminate\Support\Facades\DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $user = User::where('surname', $likeOp, $lastName . '%')
                ->where('name', $likeOp, $firstInitial[0] . '%')
                ->first();

            if ($user) {
                return $user;
            }
        }

        return null;
    }
}

