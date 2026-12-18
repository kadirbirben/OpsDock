<?php

namespace App\Http\Controllers;

use App\Mail\ManagerApprovalMail;
use App\Mail\TicketApprovalResultMail;
use App\Mail\TicketAssignedMail;
use App\Mail\TicketCommentMail;
use App\Mail\TicketCreatedMail;
use App\Mail\TicketSolvedMail;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketComment;
use App\Models\TicketCategory;
use App\Models\User;
use App\Enums\ServiceModule;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Carbon\Carbon;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $filterData = [];
        $query = $this->buildFilteredTicketsQuery($request, $user, $filterData);

        $tickets = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        $activeModule = $filterData['activeModule'];
        $moduleEnum = $filterData['moduleEnum'];
        $tab = $filterData['tab'];
        $search = $filterData['search'];
        $category = $filterData['category'];
        $assignee = $filterData['assignee'];
        $dateRange = $filterData['dateRange'];
        $startDate = $filterData['startDate'];
        $endDate = $filterData['endDate'];

        // Modüle ait kategoriler
        $availableCategories = TicketCategory::where('module', $activeModule)
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name');

        // Modüle ait atanabilir uzmanlar
        $specialists = User::where('status', true)->get()->filter(fn($u) => $u->canManageModule($activeModule));

        // Sayaçlar (Tabs sayaçları)
        $statsQuery = Ticket::where('module', $activeModule);
        if ($user->canManageModule($activeModule)) {
            // tüm modül sayaçları
        } elseif ($user->isManager()) {
            $managedDepts = $user->getManagedDepartmentIds();
            $subordinates = $user->getSubordinateUserIds();
            $statsQuery->where(function ($q) use ($managedDepts, $subordinates) {
                $q->whereIn('requester_id', $subordinates)
                    ->orWhereIn('department_id', $managedDepts)
                    ->orWhereIn('target_department_id', $managedDepts);
            });
        } else {
            $statsQuery->where('requester_id', $user->id);
        }

        $stats = [
            'total' => (clone $statsQuery)->count(),
            'waiting_manager' => (clone $statsQuery)->where('status', 'waiting_manager')->count(),
            'open_active' => (clone $statsQuery)->whereIn('status', ['new', 'assigned', 'in_progress', 'in_repair', 'waiting_user', 'on_hold'])->count(),
            'in_repair' => (clone $statsQuery)->where('status', 'in_repair')->count(),
            'solved_closed' => (clone $statsQuery)->whereIn('status', ['solved', 'closed', 'cancelled'])->count(),
        ];

        return view('tickets.index', compact(
            'tickets',
            'tab',
            'stats',
            'search',
            'activeModule',
            'moduleEnum',
            'category',
            'assignee',
            'dateRange',
            'startDate',
            'endDate',
            'availableCategories',
            'specialists'
        ));
    }

    /**
     * Bilet Listesini Filtrelenmiş Olarak Excel'e (.xls) Aktar
     */
    public function exportExcel(Request $request)
    {
        $user = auth()->user();
        $filterData = [];
        $query = $this->buildFilteredTicketsQuery($request, $user, $filterData);

        $tickets = $query->orderBy('created_at', 'desc')->get();

        $html = view('tickets.excel_list', array_merge($filterData, compact('tickets', 'user')))->render();
        $modUpper = strtoupper($filterData['activeModule']);
        $dateStr = now()->format('Y-m-d_H-i');
        $filename = "OpsDock_Bilet_Listesi_{$modUpper}_{$dateStr}.xls";

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * Toplu Bilet İşlemleri (Sadece Super Admin)
     */
    public function bulkAction(Request $request)
    {
        $user = auth()->user();

        // 🛡️ SIKI KURAL: Sadece Sistem Yöneticisi Toplu İşlem Yapabilir
        if (!$user->isSuperAdmin()) {
            abort(403, 'Toplu bilet işlem yetkisi sadece Sistem Yöneticisi\'ne (Super Admin) aittir.');
        }

        $validated = $request->validate([
            'ticket_ids' => 'required|array|min:1',
            'ticket_ids.*' => 'exists:tickets,id',
            'bulk_action' => 'required|in:assign,status,cancel',
            'bulk_assignee_id' => 'required_if:bulk_action,assign|nullable|exists:users,id',
            'bulk_status' => 'required_if:bulk_action,status|nullable|in:in_progress,in_repair,waiting_user,on_hold,solved,closed,cancelled',
        ], [
            'ticket_ids.required' => 'Lütfen işlem yapılacak en az bir bilet seçiniz.',
            'bulk_action.required' => 'Lütfen bir toplu işlem türü seçiniz.',
            'bulk_assignee_id.required_if' => 'Toplu atama için atanacak personeli seçmelisiniz.',
            'bulk_status.required_if' => 'Toplu durum güncelleme için yeni bir durum seçmelisiniz.',
        ]);

        $ticketIds = $validated['ticket_ids'];
        $action = $validated['bulk_action'];
        $count = count($ticketIds);

        $tickets = Ticket::whereIn('id', $ticketIds)->get();

        if ($action === 'assign') {
            $assignee = User::findOrFail($validated['bulk_assignee_id']);
            foreach ($tickets as $t) {
                $oldAssignee = $t->assigned_to;
                $t->update([
                    'assigned_to' => $assignee->id,
                    'status' => in_array($t->status, ['new', 'waiting_manager']) ? 'assigned' : $t->status,
                ]);

                TicketComment::create([
                    'ticket_id' => $t->id,
                    'user_id' => $user->id,
                    'comment' => "TOPLU İŞLEM: Talep Sistem Yöneticisi tarafından toplu olarak {$assignee->full_name} personeline atandı.",
                    'type' => 'assignment',
                ]);
            }

            AuditService::logSystem(
                'ticket.bulk_assign',
                "Sistem Yöneticisi {$count} adet bileti toplu olarak {$assignee->full_name} kullanıcısına atadı.",
                null,
                ['ticket_ids' => $ticketIds, 'assignee_id' => $assignee->id]
            );

            return redirect()->back()->with('success', "🎉 {$count} adet bilet başarıyla {$assignee->full_name} personeline atandı.");
        }

        if ($action === 'status') {
            $newStatus = $validated['bulk_status'];
            $newLabel = \App\Enums\TicketStatus::getLabel($newStatus);

            foreach ($tickets as $t) {
                $updates = ['status' => $newStatus];
                if (in_array($newStatus, ['solved', 'closed', 'cancelled'])) {
                    $updates['solved_at'] = now();
                    if ($newStatus !== 'solved') {
                        $updates['closed_at'] = now();
                    }
                    if (empty($t->resolution_summary)) {
                        $updates['resolution_summary'] = 'Sistem Yöneticisi tarafından toplu olarak kapatıldı / çözüldü.';
                    }
                }
                $t->update($updates);

                TicketComment::create([
                    'ticket_id' => $t->id,
                    'user_id' => $user->id,
                    'comment' => "TOPLU İŞLEM: Talep durumu Sistem Yöneticisi tarafından toplu olarak '{$newLabel}' yapıldı.",
                    'type' => 'status_change',
                ]);
            }

            AuditService::logSystem(
                'ticket.bulk_status',
                "Sistem Yöneticisi {$count} adet biletin durumunu toplu olarak '{$newLabel}' yaptı.",
                null,
                ['ticket_ids' => $ticketIds, 'status' => $newStatus]
            );

            return redirect()->back()->with('success', "🎉 {$count} adet biletin durumu başarıyla '{$newLabel}' olarak güncellendi.");
        }

        if ($action === 'cancel') {
            foreach ($tickets as $t) {
                $t->update([
                    'status' => 'cancelled',
                    'closed_at' => now(),
                    'resolution_summary' => 'Sistem Yöneticisi tarafından toplu iptal edildi.',
                ]);

                TicketComment::create([
                    'ticket_id' => $t->id,
                    'user_id' => $user->id,
                    'comment' => "TOPLU İŞLEM: Talep Sistem Yöneticisi tarafından toplu olarak iptal edildi.",
                    'type' => 'status_change',
                ]);
            }

            AuditService::logSystem(
                'ticket.bulk_cancel',
                "Sistem Yöneticisi {$count} adet bileti toplu olarak iptal etti.",
                null,
                ['ticket_ids' => $ticketIds]
            );

            return redirect()->back()->with('success', "🎉 {$count} adet bilet başarıyla iptal edildi.");
        }

        return redirect()->back()->with('error', 'Geçersiz işlem.');
    }

    /**
     * Ortak Filtrelenmiş Bilet Sorgusu Oluşturucu
     */
    private function buildFilteredTicketsQuery(Request $request, User $user, array &$filterData): \Illuminate\Database\Eloquent\Builder
    {
        $module = $request->get('module', session('active_portal', 'it'));
        $moduleEnum = ServiceModule::fromSafe($module);
        $activeModule = $moduleEnum->value;
        session(['active_portal' => $activeModule]);

        $tab = $request->get('tab', 'all');
        $search = trim($request->get('search', ''));
        $category = trim($request->get('category', ''));
        $assignee = trim($request->get('assignee', ''));
        $dateRange = trim($request->get('date_range', 'all'));
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        $query = Ticket::with(['requester', 'department', 'targetDepartment', 'assignedTo', 'approver', 'targetApprover']);

        // 🛡️ MODÜL KAPSAMI
        $query->where('module', $activeModule);

        // 🛡️ ROL BAZLI BİLET KAPSAM FİLTRELEMESİ
        if ($user->canManageModule($activeModule)) {
            // İlgili modülün uzmanı: tüm modül havuzunu görebilir
        } elseif ($user->isManager()) {
            // Birim Yöneticisi: kendi açtığı + yönettiği tüm departmanların + bağlı personellerinin + hedef departmanı olduğu biletler
            $managedDepts = $user->getManagedDepartmentIds();
            $subordinates = $user->getSubordinateUserIds();
            $query->where(function ($q) use ($managedDepts, $subordinates) {
                $q->whereIn('requester_id', $subordinates)
                    ->orWhereIn('department_id', $managedDepts)
                    ->orWhereIn('target_department_id', $managedDepts);
            });
        } else {
            // Standart Personel: Yalnızca kendi açtığı biletler
            $query->where('requester_id', $user->id);
        }

        // Sekme Filtreleri
        if ($tab === 'open_active') {
            $query->whereIn('status', ['new', 'assigned', 'in_progress', 'in_repair', 'waiting_user', 'on_hold']);
        } elseif ($tab === 'in_repair') {
            $query->where('status', 'in_repair');
        } elseif ($tab === 'waiting_manager') {
            $query->where('status', 'waiting_manager');
        } elseif ($tab === 'my_assigned') {
            $query->where('assigned_to', $user->id);
        } elseif ($tab === 'my_requested') {
            $query->where('requester_id', $user->id);
        } elseif ($tab === 'solved') {
            $query->whereIn('status', ['solved', 'closed', 'cancelled']);
        }

        // Metin Araması
        if ($search) {
            $cleanSearch = $search;
            $likeOp = \Illuminate\Support\Facades\DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($cleanSearch, $likeOp) {
                $q->where('ticket_no', $likeOp, "%{$cleanSearch}%")
                    ->orWhere('subject', $likeOp, "%{$cleanSearch}%")
                    ->orWhere('category', $likeOp, "%{$cleanSearch}%")
                    ->orWhereHas('requester', function ($u) use ($cleanSearch, $likeOp) {
                        $u->where('name', $likeOp, "%{$cleanSearch}%")
                            ->orWhere('surname', $likeOp, "%{$cleanSearch}%")
                            ->orWhere('username', $likeOp, "%{$cleanSearch}%");
                    });
            });
        }

        // Kategori Filtresi
        if ($category) {
            $query->where('category', $category);
        }

        // Teknisyen / Atanan Filtresi
        if ($assignee === 'unassigned') {
            $query->whereNull('assigned_to');
        } elseif ($assignee === 'my_assigned') {
            $query->where('assigned_to', $user->id);
        } elseif (is_numeric($assignee) && (int)$assignee > 0) {
            $query->where('assigned_to', (int)$assignee);
        }

        // Tarih Aralığı Filtresi
        if ($dateRange === 'today') {
            $query->whereDate('created_at', today());
        } elseif ($dateRange === 'last_7_days') {
            $query->where('created_at', '>=', now()->subDays(7)->startOfDay());
        } elseif ($dateRange === 'this_month') {
            $query->where('created_at', '>=', now()->startOfMonth());
        } elseif ($dateRange === 'custom' && $startDate && $endDate) {
            $query->whereBetween('created_at', [
                Carbon::parse($startDate)->startOfDay(),
                Carbon::parse($endDate)->endOfDay()
            ]);
        }

        $filterData = [
            'activeModule' => $activeModule,
            'moduleEnum' => $moduleEnum,
            'tab' => $tab,
            'search' => $search,
            'category' => $category,
            'assignee' => $assignee,
            'dateRange' => $dateRange,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ];

        return $query;
    }

    public function create(Request $request)
    {
        $module = $request->get('module', session('active_portal', 'it'));
        $moduleEnum = ServiceModule::fromSafe($module);
        $activeModule = $moduleEnum->value;
        session(['active_portal' => $activeModule]);

        $incidentCategories = $moduleEnum->incidentCategories();
        $serviceRequestCategories = $moduleEnum->serviceRequestCategories();
        $categories = $moduleEnum->categories();

        $departments = Department::where('is_active', true)->orderBy('name')->get();
        $user = auth()->user();
        $isManager = $user->isManager();
        $hasManager = ($user->effective_manager !== null);

        $crossDeptCategories = TicketCategory::active()
            ->where('module', $activeModule)
            ->where('approval_scope', 'cross_department')
            ->pluck('name')
            ->toArray();

        $myAssets = \App\Models\Asset::with('category')
            ->where('status', 'assigned')
            ->where(function ($q) use ($user) {
                $q->where('assigned_user_id', $user->id);
                if (!empty($user->email)) {
                    $q->orWhereRaw('LOWER(assigned_email) = ?', [strtolower(trim($user->email))]);
                }
            })
            ->orderBy('name')
            ->get();

        $selectedAssetId = $request->input('asset_id');

        return view('tickets.create', compact(
            'categories',
            'incidentCategories',
            'serviceRequestCategories',
            'crossDeptCategories',
            'departments',
            'isManager',
            'hasManager',
            'activeModule',
            'moduleEnum',
            'myAssets',
            'selectedAssetId'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'module'               => 'nullable|string|in:it,erp,administrative',
            'ticket_type'          => 'nullable|in:incident,service_request',
            'category'             => 'required|string',
            'subject'              => 'required|string|max:200',
            'description'          => 'required|string',
            'target_department_id' => 'nullable|exists:departments,id',
            'asset_id'             => 'nullable|exists:assets,id',
            'attachments.*'        => 'nullable|file|max:10240',
        ]);

        $module = $validated['module'] ?? $request->input('module', session('active_portal', 'it'));
        $moduleEnum = ServiceModule::fromSafe($module);
        $activeModule = $moduleEnum->value;

        $ticketType = $validated['ticket_type'] ?? 'incident';
        $user = auth()->user();
        $isUserManager = $user->isManager();

        // Numaralandırma serisi (BT: TK-, ERP: ERP-, İdari İşler: ID-)
        $prefix = $moduleEnum->ticketPrefix();
        $maxNum = Ticket::withTrashed()
            ->where('ticket_no', 'like', "{$prefix}%")
            ->count();
        $nextNum = $maxNum + 1;
        do {
            $ticketNo = $prefix . str_pad($nextNum, 5, '0', STR_PAD_LEFT);
            $nextNum++;
        } while (Ticket::withTrashed()->where('ticket_no', $ticketNo)->exists());

        $targetDeptId = $validated['target_department_id'] ?? null;
        $hasTargetDept = $targetDeptId && $targetDeptId != $user->department_id;

        $effectiveManager = $user->effective_manager;
        $hasManager = ($effectiveManager !== null);
        $isServiceRequest = ($ticketType === 'service_request');

        // 🛡️ HİZMET KATALOĞU ONAY KURALI (Doğrudan Kategori Tanımından Okunur)
        $categoryModel = TicketCategory::where('module', $activeModule)
            ->where('name', $validated['category'])
            ->first();

        // 🛡️ Çapraz Onay Zorunlu Alan Kontrolü (Çözüm B): Kategori Çapraz Onaylı ise hedef departman şarttır!
        if ($activeModule === 'it' && $categoryModel && $categoryModel->approval_scope === 'cross_department') {
            if (!$targetDeptId) {
                return back()->withInput()->withErrors([
                    'target_department_id' => 'Bu talep türü çift aşamalı çapraz onay gerektirmektedir. Lütfen erişilmek istenen hedef departmanı seçiniz.'
                ]);
            }
            if ($targetDeptId == $user->department_id) {
                return back()->withInput()->withErrors([
                    'target_department_id' => 'Çapraz onay için kendi departmanınız dışında bir hedef departman seçmelisiniz.'
                ]);
            }
        }

        // 1. Yönetici kendi açtığı talepte veya yöneticisi olmayan personelde onay gerekmez
        // 2. Kategori onay gerektirmiyorsa onay gerekmez
        // 3. İdari İşler dahil tüm modüllerde kategori onay bayrağı açıksa onay devreye girer
        $requiresApproval = false;
        $isCrossDeptApproval = false;

        if (!$isUserManager && $hasManager && $categoryModel && $categoryModel->requires_approval) {
            $requiresApproval = true;

            // Çapraz departman onayı SADECE BT modülünde ve kategori kapsamı 'cross_department' ise geçerlidir
            if ($activeModule === 'it' && $categoryModel->approval_scope === 'cross_department' && $hasTargetDept) {
                $isCrossDeptApproval = true;
            }
        }

        $status = $requiresApproval ? 'waiting_manager' : 'new';
        $approvalStatus = $requiresApproval ? 'pending' : 'not_required';
        $approvalToken = $requiresApproval ? Str::random(40) : null;
        $targetApprovalToken = $isCrossDeptApproval ? Str::random(40) : null;

        $ticket = Ticket::create([
            'ticket_no'             => $ticketNo,
            'module'                => $activeModule,
            'ticket_type'           => $ticketType,
            'requester_id'          => $user->id,
            'department_id'         => $user->department_id,
            'target_department_id'  => $targetDeptId,
            'asset_id'              => $validated['asset_id'] ?? null,
            'category'              => $validated['category'],
            'subject'               => $validated['subject'],
            'description'           => $validated['description'],
            'priority'              => 'normal',
            'status'                => $status,
            'approval_status'       => $approvalStatus,
            'approval_stage'        => 1,
            'approval_token'        => $approvalToken,
            'target_approval_token' => $targetApprovalToken,
        ]);

        // Dosya ekleri
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                if ($file->isValid()) {
                    $filename = $file->getClientOriginalName();
                    $path = $file->store('ticket-attachments', 'public');
                    TicketAttachment::create([
                        'ticket_id' => $ticket->id,
                        'user_id' => $user->id,
                        'filename' => $filename,
                        'file_path' => $path,
                        'file_type' => $file->getClientMimeType(),
                        'file_size' => $file->getSize(),
                    ]);
                }
            }
        }

        // Açılış Logu
        if ($requiresApproval) {
            $logComment = 'Destek talebi oluşturuldu.'
                . ($isCrossDeptApproval ? ' (Çift Aşamalı Çapraz Onay: 1. Aşama Yöneticinize Gönderildi)' : ' (1. Aşama Yöneticinize Gönderildi)');
        } else {
            if ($isUserManager) {
                $logComment = "Destek talebi oluşturuldu. (Yönetici Oturumu: Onay Süreci Atlandı — Doğrudan {$moduleEnum->shortLabel()} Kuyruğuna Alındı)";
            } elseif (!$hasManager) {
                $logComment = "Destek talebi oluşturuldu. (Atanmış Yönetici Bulunmadığından Doğrudan {$moduleEnum->shortLabel()} Kuyruğuna Alındı)";
            } else {
                $logComment = "Destek talebi oluşturuldu. (Doğrudan {$moduleEnum->shortLabel()} Kuyruğuna Alındı)";
            }
        }

        TicketComment::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'comment' => $logComment,
            'type' => 'status_change',
            'is_internal' => false,
        ]);

        AuditService::logTicket(
            $ticket,
            'ticket.created',
            "{$ticket->ticket_no} numaralı yeni destek talebi oluşturuldu. Konu: '{$ticket->subject}' ({$ticket->category})",
            null,
            $ticket->toArray()
        );

        // 1) Talep Sahibine Talep Alındı Bildirimi Gönder
        if (!empty($user->email) && \App\Models\NotificationSetting::isEnabled('ticket_created')) {
            try {
                Mail::to($user->email)->send(new TicketCreatedMail($ticket, $user));
                AuditService::logMail($user->email, "Talep Alındı Bildirimi: {$ticket->ticket_no}", true, null, $ticket->id);
            } catch (\Throwable $e) {
                logger()->error("Talep açılış e-postası gönderilemedi: {$e->getMessage()}");
                AuditService::logMail($user->email, "Talep Alındı Bildirimi: {$ticket->ticket_no}", false, $e->getMessage(), $ticket->id);
            }
        }

        // 2) İlgili Departman Uzman Ekibine Yeni Talep Bildirimi Gönder (Doğrudan havuza girdiyse)
        if ($ticket->status === 'new') {
            try {
                app(\App\Services\ItNotificationService::class)->notifyTicketCreated($ticket, $user);
            } catch (\Throwable $e) {
                logger()->error("Uzman ekibe yeni talep bildirimi gönderilemedi: {$e->getMessage()}");
            }
        }

        // 4) Eğer yönetici onayı gerekiyorsa ve kullanıcının yöneticisi varsa E-Posta Gönder
        if ($requiresApproval && $effectiveManager && \App\Models\NotificationSetting::isEnabled('manager_approval')) {
            try {
                Mail::to($effectiveManager->email)->send(new ManagerApprovalMail($ticket, $effectiveManager, 1, $approvalToken));
                AuditService::logMail($effectiveManager->email, "1. Aşama Yönetici Onayı: {$ticket->ticket_no}", true, null, $ticket->id);
            } catch (\Throwable $e) {
                logger()->error("1. Aşama yönetici onay e-postası gönderilemedi: {$e->getMessage()}");
                AuditService::logMail($effectiveManager->email, "1. Aşama Yönetici Onayı: {$ticket->ticket_no}", false, $e->getMessage(), $ticket->id);
            }
        }

        $successMsg = "{$ticketNo} numaralı destek talebiniz oluşturuldu.";
        if ($requiresApproval && $effectiveManager) {
            $successMsg .= " Yöneticinize ({$effectiveManager->full_name}) e-posta onay bağlantısı gönderildi.";
        } else {
            $successMsg .= " Talep doğrudan {$moduleEnum->shortLabel()} Destek kuyruğuna iletildi.";
        }

        return redirect()->route('tickets.show', $ticket)->with('success', $successMsg);
    }

    public function show(Ticket $ticket)
    {
        $user = auth()->user();

        // 🛡️ Yetki Güvenlik Kontrolü
        if (!$user->canViewTicket($ticket)) {
            abort(403, 'Bu talebi görüntüleme yetkiniz bulunmamaktadır.');
        }

        $ticket->load([
            'requester.assignedAssets.category',
            'requester.ifsCustodyItems',
            'department',
            'targetDepartment',
            'asset.category',
            'assignedTo',
            'approver',
            'targetApprover',
            'comments.user',
            'attachments.user',
        ]);

        // Modüle uygun uzmanlar listesi (Atama için)
        $allSpecialists = User::where('status', true)->get();
        $itSpecialists = $allSpecialists->filter(function ($u) use ($ticket) {
            return $u->canManageModule($ticket->module) || $u->isSuperAdmin();
        });

        $moduleEnum = $ticket->module_enum;

        return view('tickets.show', compact('ticket', 'itSpecialists', 'moduleEnum'));
    }

    /**
     * 🔀 Modüller Arası Talep Transferi (Move Ticket)
     */
    public function transferModule(Request $request, Ticket $ticket)
    {
        $user = auth()->user();
        if (!$user->canManageModule($ticket->module) && !$user->isSuperAdmin()) {
            abort(403, 'Bu talebi başka bir modüle transfer etme yetkiniz bulunmamaktadır.');
        }

        $validated = $request->validate([
            'target_module' => 'required|in:it,erp,administrative',
            'transfer_reason' => 'nullable|string|max:500',
        ]);

        $targetModule = $validated['target_module'];
        if ($ticket->module === $targetModule) {
            return back()->with('error', 'Talep zaten seçilen modülde bulunmaktadır.');
        }

        $ticket->transferToModule($targetModule, $user, $validated['transfer_reason'] ?? null);

        // Yeni modül uzmanlarına bildirim gönder
        try {
            app(\App\Services\ItNotificationService::class)->notifyTicketCreated($ticket, $user);
        } catch (\Throwable $e) {
            logger()->error("Transfer sonrası bildirim hatası: " . $e->getMessage());
        }

        return redirect()->route('tickets.show', $ticket)
            ->with('success', "Talep başarıyla {$ticket->module_name} masasına transfer edildi.");
    }

    public function approve(Request $request, Ticket $ticket)
    {
        $user = auth()->user();

        // 🛡️ Sadece mevcut onay aşamasından sorumlu birim yöneticisi veya Super Admin bilet onaylayabilir
        if (!$user->canApproveTicket($ticket)) {
            abort(403, 'Bu talebin mevcut onay aşamasını onaylama yetkiniz bulunmamaktadır.');
        }

        $validated = $request->validate([
            'action' => 'required|in:approve,reject',
            'approval_note' => 'nullable|string',
        ]);

        if ($validated['action'] === 'approve') {
            // 🛡️ Çapraz Departman 1. Aşama Kontrolü
            if ($ticket->target_approval_token && $ticket->approval_stage === 1) {
                $targetDept = $ticket->targetDepartment;
                $targetManager = ($targetDept && $targetDept->manager && $targetDept->id != $ticket->department_id) ? $targetDept->manager : null;

                if ($targetManager) {
                    $ticket->update([
                        'approval_stage' => 2,
                        'status'         => 'waiting_manager',
                        'approved_by'    => $user->id,
                        'approval_note'  => $validated['approval_note'] ?? '1. Aşama Panel Üzerinden Onaylandı',
                        'approved_at'    => now(),
                    ]);

                    TicketComment::create([
                        'ticket_id' => $ticket->id,
                        'user_id'   => $user->id,
                        'comment'   => "1. AŞAMA ONAYLANDI: Birim Yöneticisi {$user->full_name} talebi panel üzerinden ONAYLADI. Talep 2. Aşama Hedef Departman Yöneticisi ({$targetManager->full_name}) onayına sunuldu." . (!empty($validated['approval_note']) ? " Not: {$validated['approval_note']}" : ''),
                        'type'      => 'approval',
                    ]);

                    AuditService::logTicket(
                        $ticket,
                        'ticket.approved_stage1',
                        "1. Aşama Birim Yöneticisi ({$user->full_name}) talebi panel üzerinden ONAYLADI. Talep 2. Aşama Hedef Departman ({$targetManager->full_name}) onayına sevk edildi.",
                        ['approval_stage' => 1, 'status' => 'waiting_manager'],
                        ['approval_stage' => 2, 'status' => 'waiting_manager']
                    );

                    if (\App\Models\NotificationSetting::isEnabled('manager_approval') && !empty($targetManager->email)) {
                        try {
                            Mail::to($targetManager->email)->send(new ManagerApprovalMail($ticket, $targetManager, 2, $ticket->target_approval_token));
                            AuditService::logMail($targetManager->email, "2. Aşama Hedef Yönetici Onayı: {$ticket->ticket_no}", true, null, $ticket->id);
                        } catch (\Throwable $e) {
                            logger()->error("2. Aşama hedef yönetici onay e-postası gönderilemedi: {$e->getMessage()}");
                        }
                    }

                    return redirect()->back()->with('success', "1. Aşama onayınız kaydedildi. Talep 2. Aşama olarak Hedef Departman Yöneticisi ({$targetManager->full_name}) onayına iletildi.");
                }
            }

            // 🛡️ Çapraz Departman 2. Aşama Onayı
            if ($ticket->approval_stage === 2) {
                $ticket->update([
                    'approval_status'      => 'approved',
                    'approval_stage'       => 3,
                    'status'               => 'new',
                    'target_approved_by'   => $user->id,
                    'target_approval_note' => $validated['approval_note'] ?? '2. Aşama Hedef Yönetici Panel Üzerinden Onayladı',
                    'target_approved_at'   => now(),
                ]);

                TicketComment::create([
                    'ticket_id' => $ticket->id,
                    'user_id'   => $user->id,
                    'comment'   => "2. AŞAMA ONAYLANDI: Hedef Departman Yöneticisi {$user->full_name} talebi panel üzerinden ONAYLADI. Talep tüm onayları tamamlayarak {$ticket->module_enum->shortLabel()} ekibine iletildi." . (!empty($validated['approval_note']) ? " Not: {$validated['approval_note']}" : ''),
                    'type'      => 'approval',
                ]);

                AuditService::logTicket(
                    $ticket,
                    'ticket.approved',
                    "2. Aşama Hedef Departman Yöneticisi ({$user->full_name}) talebi panel üzerinden ONAYLADI. Talep {$ticket->module_enum->shortLabel()} kuyruğuna alındı.",
                    ['approval_stage' => 2, 'status' => 'waiting_manager'],
                    ['approval_stage' => 3, 'approval_status' => 'approved', 'status' => 'new']
                );

                // Talep Sahibine Onay Bildirimi Gönder
                $requester = $ticket->requester;
                if ($requester && !empty($requester->email) && \App\Models\NotificationSetting::isEnabled('ticket_approval_result')) {
                    try {
                        Mail::to($requester->email)->send(new TicketApprovalResultMail($ticket, $user, true, $validated['approval_note'] ?? null));
                        AuditService::logMail($requester->email, "Yönetici Onay Sonucu: {$ticket->ticket_no}", true, null, $ticket->id);
                    } catch (\Throwable $e) {
                        logger()->error("Onay sonuç e-postası gönderilemedi: {$e->getMessage()}");
                    }
                }

                // İlgili Servis Masası Departmanına Onaylanan Yeni Talep Bildirimi Gönder
                try {
                    app(\App\Services\ItNotificationService::class)->notifyTicketCreated($ticket, $user);
                } catch (\Throwable $e) {
                    logger()->error("Departman onaylanan talep bildirimi gönderilemedi: {$e->getMessage()}");
                }

                return redirect()->back()->with('success', "Talep hedef birim onayı ile onaylandı ve {$ticket->module_enum->shortLabel()} ekibine iletildi.");
            }

            // Standart Tek Aşamalı Onay
            $ticket->update([
                'approval_status' => 'approved',
                'approval_stage'  => 3,
                'status'          => 'new',
                'approved_by'     => $user->id,
                'approval_note'   => $validated['approval_note'] ?? null,
                'approved_at'     => now(),
            ]);

            TicketComment::create([
                'ticket_id' => $ticket->id,
                'user_id'   => $user->id,
                'comment'   => "Birim Yöneticisi {$user->full_name} talebi ONAYLADI. Not: " . ($validated['approval_note'] ?? 'Not eklenmedi'),
                'type'      => 'approval',
            ]);

            AuditService::logTicket(
                $ticket,
                'ticket.approved',
                "Birim Yöneticisi {$user->full_name} talebi panel üzerinden ONAYLADI. Not: " . ($validated['approval_note'] ?? 'Not eklenmedi'),
                ['approval_status' => 'pending', 'status' => 'waiting_manager'],
                ['approval_status' => 'approved', 'status' => 'new']
            );

            // Talep Sahibine Onay Bildirimi Gönder
            $requester = $ticket->requester;
            if ($requester && !empty($requester->email) && \App\Models\NotificationSetting::isEnabled('ticket_approval_result')) {
                try {
                    Mail::to($requester->email)->send(new TicketApprovalResultMail($ticket, $user, true, $validated['approval_note'] ?? null));
                    AuditService::logMail($requester->email, "Yönetici Onay Sonucu: {$ticket->ticket_no}", true, null, $ticket->id);
                } catch (\Throwable $e) {
                    logger()->error("Onay sonuç e-postası gönderilemedi: {$e->getMessage()}");
                }
            }

            // İlgili Servis Masası Departmanına Onaylanan Yeni Talep Bildirimi Gönder
            try {
                app(\App\Services\ItNotificationService::class)->notifyTicketCreated($ticket, $user);
            } catch (\Throwable $e) {
                logger()->error("Departman onaylanan talep bildirimi gönderilemedi: {$e->getMessage()}");
            }

            return redirect()->back()->with('success', "Talep yönetici onayı ile onaylandı ve {$ticket->module_enum->shortLabel()} ekibine iletildi.");
        } else {
            $isStage2 = ($ticket->approval_stage === 2);
            $rejectRole = $isStage2 ? 'Hedef Departman Yöneticisi' : 'Birim Yöneticisi';

            $updateData = [
                'approval_status' => 'rejected',
                'status'          => 'cancelled',
                'approved_at'     => now(),
            ];
            if ($isStage2) {
                $updateData['target_approved_by'] = $user->id;
                $updateData['target_approval_note'] = $validated['approval_note'] ?? null;
            } else {
                $updateData['approved_by'] = $user->id;
                $updateData['approval_note'] = $validated['approval_note'] ?? null;
            }

            $ticket->update($updateData);

            TicketComment::create([
                'ticket_id' => $ticket->id,
                'user_id'   => $user->id,
                'comment'   => "{$rejectRole} {$user->full_name} talebi REDDETTİ. Gerekçe: " . ($validated['approval_note'] ?? 'Belirtilmedi'),
                'type'      => 'approval',
            ]);

            AuditService::logTicket(
                $ticket,
                'ticket.rejected',
                "{$rejectRole} {$user->full_name} talebi panel üzerinden REDDETTİ. Gerekçe: " . ($validated['approval_note'] ?? 'Belirtilmedi'),
                ['approval_status' => 'pending', 'status' => 'waiting_manager'],
                ['approval_status' => 'rejected', 'status' => 'cancelled'],
                'warning'
            );

            // Talep Sahibine Ret Bildirimi Gönder
            $requester = $ticket->requester;
            if ($requester && !empty($requester->email) && \App\Models\NotificationSetting::isEnabled('ticket_approval_result')) {
                try {
                    Mail::to($requester->email)->send(new TicketApprovalResultMail($ticket, $user, false, $validated['approval_note'] ?? null));
                    AuditService::logMail($requester->email, "Yönetici Ret Sonucu: {$ticket->ticket_no}", true, null, $ticket->id);
                } catch (\Throwable $e) {
                    logger()->error("Ret sonuç e-postası gönderilemedi: {$e->getMessage()}");
                }
            }

            return redirect()->back()->with('warning', 'Destek talebi reddedildi ve iptal edildi.');
        }
    }

    public function emailApprove(string $token)
    {
        $ticket = Ticket::where('approval_token', $token)
            ->orWhere('target_approval_token', $token)
            ->first();

        if (!$ticket) {
            abort(404, 'Görünüşe göre bu onay bağlantısı geçersiz veya süresi dolmuş.');
        }

        $isStage1Token = ($ticket->approval_token === $token);
        $isStage2Token = ($ticket->target_approval_token === $token);

        if ($ticket->approval_status === 'approved') {
            $manager = $isStage2Token ? ($ticket->targetApprover ?? $ticket->approver) : ($ticket->approver ?? auth()->user());
            return view('tickets.email_approved', compact('ticket', 'manager'));
        }

        if ($isStage1Token) {
            $stage1Manager = $ticket->requester->effective_manager ?? (User::role('it_manager')->first() ?? User::role('super_admin')->first());

            $targetDept = $ticket->targetDepartment;
            $targetManager = ($targetDept && $targetDept->manager && $targetDept->id != $ticket->department_id) ? $targetDept->manager : null;

            if ($targetManager) {
                $ticket->update([
                    'approval_stage' => 2,
                    'status' => 'waiting_manager',
                    'approved_by' => $stage1Manager ? $stage1Manager->id : null,
                    'approval_note' => '1. Aşama E-Posta Üzerinden Onaylandı',
                    'approved_at' => now(),
                ]);

                TicketComment::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $stage1Manager ? $stage1Manager->id : $ticket->requester_id,
                    'comment' => "1. AŞAMA ONAYLANDI: Birim Yöneticisi " . ($stage1Manager ? $stage1Manager->full_name : 'Yönetici') . " talebi ONAYLADI. Talep 2. Aşama Hedef Departman Yöneticisi (" . $targetManager->full_name . ") onayına sunuldu.",
                    'type' => 'approval',
                ]);

                AuditService::logTicket(
                    $ticket,
                    'ticket.approved_stage1',
                    "1. Aşama Birim Yöneticisi (" . ($stage1Manager ? $stage1Manager->full_name : 'Yönetici') . ") talebi E-POSTA ile ONAYLADI. Talep 2. Aşama Hedef Departman onayına sevk edildi.",
                    ['approval_stage' => 1, 'status' => 'waiting_manager'],
                    ['approval_stage' => 2, 'status' => 'waiting_manager']
                );

                if (\App\Models\NotificationSetting::isEnabled('manager_approval')) {
                    try {
                        Mail::to($targetManager->email)->send(new ManagerApprovalMail($ticket, $targetManager, 2, $ticket->target_approval_token));
                        AuditService::logMail($targetManager->email, "2. Aşama Hedef Yönetici Onayı: {$ticket->ticket_no}", true, null, $ticket->id);
                    } catch (\Throwable $e) {
                        logger()->error("2. Aşama hedef yönetici onay e-postası gönderilemedi: {$e->getMessage()}");
                        AuditService::logMail($targetManager->email, "2. Aşama Hedef Yönetici Onayı: {$ticket->ticket_no}", false, $e->getMessage(), $ticket->id);
                    }
                }

                return view('tickets.email_approved', [
                    'ticket' => $ticket,
                    'manager' => $stage1Manager,
                    'stageMessage' => "1. Aşama onayınız kaydedildi. Talep 2. Aşama olarak Hedef Departman Yöneticisi ({$targetManager->full_name}) onayına iletildi."
                ]);
            } else {
                $ticket->update([
                    'approval_status' => 'approved',
                    'approval_stage' => 3,
                    'status' => 'new',
                    'approved_by' => $stage1Manager ? $stage1Manager->id : null,
                    'approval_note' => 'E-Posta Üzerinden Tek Tıkla Onaylandı',
                    'approved_at' => now(),
                ]);

                TicketComment::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $stage1Manager ? $stage1Manager->id : $ticket->requester_id,
                    'comment' => "Birim Yöneticisi " . ($stage1Manager ? $stage1Manager->full_name : 'Yönetici') . " talebi E-POSTA ÜZERİNDEN ONAYLADI.",
                    'type' => 'approval',
                ]);

                AuditService::logTicket(
                    $ticket,
                    'ticket.approved',
                    "Birim Yöneticisi (" . ($stage1Manager ? $stage1Manager->full_name : 'Yönetici') . ") talebi E-POSTA ÜZERİNDEN ONAYLADI. Talep {$ticket->module_enum->shortLabel()} kuyruğuna alındı.",
                    ['approval_status' => 'pending', 'status' => 'waiting_manager'],
                    ['approval_status' => 'approved', 'status' => 'new']
                );

                // Talep Sahibine Onay Bildirimi Gönder
                $requester = $ticket->requester;
                if ($requester && !empty($requester->email) && \App\Models\NotificationSetting::isEnabled('ticket_approval_result')) {
                    try {
                        Mail::to($requester->email)->send(new TicketApprovalResultMail($ticket, $stage1Manager, true, 'E-Posta Üzerinden Onaylandı'));
                        AuditService::logMail($requester->email, "Yönetici Onay Sonucu: {$ticket->ticket_no}", true, null, $ticket->id);
                    } catch (\Throwable $e) {
                        logger()->error("Onay sonuç e-postası gönderilemedi: {$e->getMessage()}");
                    }
                }

                // İlgili Departmana Yeni Talep Bildirimi Gönder
                try {
                    app(\App\Services\ItNotificationService::class)->notifyTicketCreated($ticket, $stage1Manager);
                } catch (\Throwable $e) {
                    logger()->error("Departman onaylanan talep bildirimi gönderilemedi: {$e->getMessage()}");
                }

                return view('tickets.email_approved', ['ticket' => $ticket, 'manager' => $stage1Manager]);
            }
        }

        if ($isStage2Token) {
            $targetManager = $ticket->targetDepartment->manager ?? (User::role('it_manager')->first() ?? User::role('super_admin')->first());

            $ticket->update([
                'approval_status' => 'approved',
                'approval_stage' => 3,
                'status' => 'new',
                'target_approved_by' => $targetManager ? $targetManager->id : null,
                'target_approval_note' => '2. Aşama Hedef Yönetici E-Posta Üzerinden Onayladı',
                'target_approved_at' => now(),
            ]);

            TicketComment::create([
                'ticket_id' => $ticket->id,
                'user_id' => $targetManager ? $targetManager->id : $ticket->requester_id,
                'comment' => "2. AŞAMA ONAYLANDI: Hedef Departman Yöneticisi " . ($targetManager ? $targetManager->full_name : 'Yönetici') . " talebi E-POSTA ÜZERİNDEN ONAYLADI. Talep tüm onayları tamamlayarak {$ticket->module_enum->shortLabel()} ekibine iletildi.",
                'type' => 'approval',
            ]);

            AuditService::logTicket(
                $ticket,
                'ticket.approved',
                "2. Aşama Hedef Departman Yöneticisi (" . ($targetManager ? $targetManager->full_name : 'Yönetici') . ") talebi E-POSTA ÜZERİNDEN ONAYLADI. Talep {$ticket->module_enum->shortLabel()} kuyruğuna alındı.",
                ['approval_stage' => 2, 'status' => 'waiting_manager'],
                ['approval_stage' => 3, 'approval_status' => 'approved', 'status' => 'new']
            );

            // Talep Sahibine Onay Bildirimi Gönder
            $requester = $ticket->requester;
            if ($requester && !empty($requester->email) && \App\Models\NotificationSetting::isEnabled('ticket_approval_result')) {
                try {
                    Mail::to($requester->email)->send(new TicketApprovalResultMail($ticket, $targetManager, true, '2. Aşama Hedef Yönetici E-Posta Üzerinden Onayladı'));
                    AuditService::logMail($requester->email, "Hedef Yönetici Onay Sonucu: {$ticket->ticket_no}", true, null, $ticket->id);
                } catch (\Throwable $e) {
                    logger()->error("Onay sonuç e-postası gönderilemedi: {$e->getMessage()}");
                }
            }

            // İlgili Departmana 2. Aşama Onaylanan Talep Bildirimi Gönder
            try {
                app(\App\Services\ItNotificationService::class)->notifyTicketCreated($ticket, $targetManager);
            } catch (\Throwable $e) {
                logger()->error("Departman 2. aşama onaylanan talep bildirimi gönderilemedi: {$e->getMessage()}");
            }

            return view('tickets.email_approved', [
                'ticket' => $ticket,
                'manager' => $targetManager,
                'stageMessage' => "2. Aşama Hedef Departman onayınız kaydedildi. Talep tüm onay süreçlerini tamamlayarak {$ticket->module_enum->shortLabel()} ekibinin iş sırasına alındı."
            ]);
        }

        abort(404);
    }

    public function emailRejectForm(string $token)
    {
        $ticket = Ticket::where('approval_token', $token)
            ->orWhere('target_approval_token', $token)
            ->first();

        if (!$ticket) {
            abort(404, 'Görünüşe göre bu onay bağlantısı geçersiz.');
        }

        $isStage2Token = ($ticket->target_approval_token === $token);
        $fallbackManager = User::role('it_manager')->first() ?? User::role('super_admin')->first();
        $manager = $isStage2Token 
            ? ($ticket->targetDepartment->manager ?? $fallbackManager)
            : ($ticket->requester->effective_manager ?? $fallbackManager);

        if ($ticket->approval_status === 'rejected' || $ticket->status === 'cancelled') {
            return view('tickets.email_rejected', compact('ticket', 'manager'));
        }

        return view('tickets.email_reject_form', compact('ticket', 'token'));
    }

    public function emailReject(Request $request, string $token)
    {
        $ticket = Ticket::where('approval_token', $token)
            ->orWhere('target_approval_token', $token)
            ->first();

        if (!$ticket) {
            abort(404, 'Görünüşe göre bu onay bağlantısı geçersiz.');
        }

        $isStage2Token = ($ticket->target_approval_token === $token);
        $fallbackManager = User::role('it_manager')->first() ?? User::role('super_admin')->first();
        $manager = $isStage2Token 
            ? ($ticket->targetDepartment->manager ?? $fallbackManager)
            : ($ticket->requester->effective_manager ?? $fallbackManager);

        if ($ticket->approval_status === 'rejected' || $ticket->status === 'cancelled') {
            return view('tickets.email_rejected', compact('ticket', 'manager'));
        }

        $validated = $request->validate([
            'approval_note' => 'required|string|max:1000',
        ]);

        $updates = [
            'approval_status' => 'rejected',
            'status' => 'cancelled',
        ];

        if ($isStage2Token) {
            $updates['target_approved_by'] = $manager ? $manager->id : null;
            $updates['target_approval_note'] = $validated['approval_note'];
            $updates['target_approved_at'] = now();
        } else {
            $updates['approved_by'] = $manager ? $manager->id : null;
            $updates['approval_note'] = $validated['approval_note'];
            $updates['approved_at'] = now();
        }

        $ticket->update($updates);

        $stagePrefix = $isStage2Token ? '2. Aşama Hedef Departman Yöneticisi' : '1. Aşama Birim Yöneticisi';

        TicketComment::create([
            'ticket_id' => $ticket->id,
            'user_id' => $manager ? $manager->id : $ticket->requester_id,
            'comment' => "{$stagePrefix} " . ($manager ? $manager->full_name : 'Yönetici') . " talebi E-POSTA ÜZERİNDEN REDDETTİ. Gerekçe: " . $validated['approval_note'],
            'type' => 'approval',
        ]);

        AuditService::logTicket(
            $ticket,
            'ticket.rejected',
            "{$stagePrefix} (" . ($manager ? $manager->full_name : 'Yönetici') . ") talebi E-POSTA ÜZERİNDEN REDDETTİ. Gerekçe: " . $validated['approval_note'],
            ['approval_status' => 'pending', 'status' => 'waiting_manager'],
            ['approval_status' => 'rejected', 'status' => 'cancelled'],
            'warning'
        );

        // Talep Sahibine Ret Bildirimi Gönder
        $requester = $ticket->requester;
        if ($requester && !empty($requester->email) && \App\Models\NotificationSetting::isEnabled('ticket_approval_result')) {
            try {
                Mail::to($requester->email)->send(new TicketApprovalResultMail($ticket, $manager, false, $validated['approval_note']));
                AuditService::logMail($requester->email, "Yönetici Ret Sonucu: {$ticket->ticket_no}", true, null, $ticket->id);
            } catch (\Throwable $e) {
                logger()->error("Ret sonuç e-postası gönderilemedi: {$e->getMessage()}");
            }
        }

        return view('tickets.email_rejected', compact('ticket', 'manager'));
    }

    public function assign(Request $request, Ticket $ticket)
    {
        $user = auth()->user();

        // 🛡️ Sadece İlgili Modülün Uzmanları veya Sistem Yöneticisi Atama Yapabilir
        if (!$user->canManageModule($ticket->module)) {
            abort(403, 'Personel atama yetkiniz bulunmamaktadır.');
        }

        // 🔒 Kapatılmış Taleplere Personel Ataması Yapılamaz
        if (in_array($ticket->status, ['solved', 'closed', 'cancelled'])) {
            return redirect()->back()->with('warning', 'Çözümlenmiş veya kapatılmış taleplere personel ataması yapılamaz.');
        }

        $validated = $request->validate([
            'assigned_to' => 'required|exists:users,id',
        ]);

        $assignedUser = User::find($validated['assigned_to']);
        $oldAssignedTo = $ticket->assigned_to;
        $oldStatus = $ticket->status;
        $newStatus = $ticket->status === 'new' ? 'assigned' : $ticket->status;

        $ticket->update([
            'assigned_to' => $assignedUser->id,
            'status' => $newStatus,
        ]);

        TicketComment::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'comment' => "Talep, {$ticket->module_enum->shortLabel()} Uzmanı {$assignedUser->full_name} isimli personele atandı.",
            'type' => 'assignment',
        ]);

        AuditService::logTicket(
            $ticket,
            'ticket.assigned',
            "Talep {$user->full_name} tarafından {$ticket->module_enum->shortLabel()} Uzmanı {$assignedUser->full_name} isimli personele atandı.",
            ['assigned_to' => $oldAssignedTo, 'status' => $oldStatus],
            ['assigned_to' => $assignedUser->id, 'status' => $newStatus]
        );

        // Atanan Uzmana Bildirim E-Postası Gönder
        if ($assignedUser && !empty($assignedUser->email) && \App\Models\NotificationSetting::isEnabled('ticket_assigned')) {
            try {
                Mail::to($assignedUser->email)->send(new TicketAssignedMail($ticket, $assignedUser));
                AuditService::logMail($assignedUser->email, "Talep Atama Bildirimi: {$ticket->ticket_no}", true, null, $ticket->id);
            } catch (\Throwable $e) {
                logger()->error("Talep atama e-postası gönderilemedi: {$e->getMessage()}");
            }
        }

        // İlgili Departmana Personel Atama Bildirimi Gönder
        try {
            app(\App\Services\ItNotificationService::class)->notifyTicketAssigned($ticket, $assignedUser, $user);
        } catch (\Throwable $e) {
            logger()->error("Departman atama bildirimi gönderilemedi: {$e->getMessage()}");
        }

        return redirect()->back()->with('success', "Destek talebi {$assignedUser->full_name} kişisine atandı.");
    }

    public function updateStatus(Request $request, Ticket $ticket)
    {
        $user = auth()->user();

        // 🛡️ Sadece İlgili Modülün Ekibi (Uzman / Super Admin) Bilet Durumunu Değiştirebilir
        if (!$user->canManageModule($ticket->module)) {
            abort(403, 'Talep durumunu değiştirme yetkiniz bulunmamaktadır.');
        }

        // 🔒 Çözülmüş veya Kapatılmış Talepler Kilitlidir
        if (in_array($ticket->status, ['solved', 'closed', 'cancelled'])) {
            return redirect()->back()->with('warning', 'Çözümlenmiş veya kapatılmış talepler kilitlidir; durumu sonradan değiştirilemez.');
        }

        $createdDate = $ticket->created_at->format('Y-m-d');

        $validated = $request->validate([
            'status' => 'required|in:new,assigned,in_progress,in_repair,waiting_user,on_hold,solved,closed,cancelled',
            'resolution_summary' => 'required_if:status,solved,closed,cancelled|nullable|string|min:3',
            'resolved_at' => "nullable|date|after_or_equal:{$createdDate}",
        ], [
            'resolution_summary.required_if' => 'Talebi kapatmak, çözmek veya iptal etmek için çözüm özeti / açıklama girilmesi zorunludur.',
            'resolution_summary.min' => 'Çözüm özeti en az 3 karakter olmalıdır.',
            'resolved_at.after_or_equal' => "Kapatılma tarihi talep açılış tarihinden ({$ticket->created_at->format('d.m.Y')}) öncesi olamaz.",
        ]);

        $oldStatus = $ticket->status;
        $oldValues = ['status' => $oldStatus];
        $updates = ['status' => $validated['status']];

        // 📅 Kapatılma Tarihi Sorulması (Sadece Tarih Seçimi YYYY-MM-DD)
        if (in_array($validated['status'], ['solved', 'closed', 'cancelled'])) {
            $customDate = !empty($validated['resolved_at']) ? Carbon::parse($validated['resolved_at'])->startOfDay() : now();
            $updates['solved_at'] = $customDate;
            if (in_array($validated['status'], ['closed', 'cancelled'])) {
                $updates['closed_at'] = $customDate;
            }
            if (!empty($validated['resolution_summary'])) {
                $updates['resolution_summary'] = $validated['resolution_summary'];
            }
        }

        $ticket->update($updates);

        $oldLabel = \App\Enums\TicketStatus::getLabel($oldStatus);
        $newLabel = \App\Enums\TicketStatus::getLabel($validated['status']);

        $dateFormatted = isset($customDate) ? $customDate->format('d.m.Y') : now()->format('d.m.Y');
        $commentText = "Talep durumu '{$oldLabel}' -> '{$newLabel}' olarak güncellendi. (Kapanış Tarihi: {$dateFormatted})";
        if (!empty($validated['resolution_summary'])) {
            $commentText .= "\nÇözüm Özeti: " . $validated['resolution_summary'];
        }

        TicketComment::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'comment' => $commentText,
            'type' => 'status_change',
        ]);

        AuditService::logTicket(
            $ticket,
            'ticket.status_change',
            "Talep durumu '{$oldLabel}' -> '{$newLabel}' olarak güncellendi." . (!empty($validated['resolution_summary']) ? " Çözüm Özeti: {$validated['resolution_summary']}" : ""),
            $oldValues,
            $updates
        );

        // Talep Çözüldüğünde veya Kapatıldığında Talep Sahibine E-Posta Gönder
        if (in_array($validated['status'], ['solved', 'closed']) && $oldStatus !== $validated['status'] && \App\Models\NotificationSetting::isEnabled('ticket_solved')) {
            $requester = $ticket->requester;
            if ($requester && !empty($requester->email)) {
                try {
                    Mail::to($requester->email)->send(new TicketSolvedMail($ticket, $requester));
                    AuditService::logMail($requester->email, "Talep Çözüldü Bildirimi: {$ticket->ticket_no}", true, null, $ticket->id);
                } catch (\Throwable $e) {
                    logger()->error("Talep çözüldü e-postası gönderilemedi: {$e->getMessage()}");
                }
            }
        } elseif ($oldStatus !== $validated['status'] && \App\Models\NotificationSetting::isEnabled('ticket_status_updated')) {
            // Diğer tüm durum değişikliklerinde (İptal Edildi, Kullanıcı Yanıtı Bekleniyor, İşlemde, Beklemede, vb.) Talep Sahibine Bildir
            $requester = $ticket->requester;
            if ($requester && !empty($requester->email) && $requester->id !== $user->id) {
                try {
                    Mail::to($requester->email)->send(new \App\Mail\TicketStatusUpdatedMail(
                        $ticket,
                        $requester,
                        $oldStatus,
                        $validated['status'],
                        $validated['resolution_summary'] ?? null,
                        $user
                    ));
                    AuditService::logMail($requester->email, "Talep Durumu Değişiklik Bildirimi ({$validated['status']}): {$ticket->ticket_no}", true, null, $ticket->id);
                } catch (\Throwable $e) {
                    logger()->error("Talep durumu bildirim e-postası gönderilemedi: {$e->getMessage()}");
                }
            }
        }

        // BT Ekibine Talep Durumu Değişiklik Bildirimi Gönder
        try {
            app(\App\Services\ItNotificationService::class)->notifyTicketStatusChanged(
                $ticket,
                $oldStatus,
                $validated['status'],
                $validated['resolution_summary'] ?? null,
                $user
            );
        } catch (\Throwable $e) {
            logger()->error("BT Departmanı durum değişikliği bildirimi gönderilemedi: {$e->getMessage()}");
        }

        return redirect()->back()->with('success', 'Destek talebi durumu ve kapatılma tarihi başarıyla güncellendi.');
    }

    public function comment(Request $request, Ticket $ticket)
    {
        $user = auth()->user();

        if (!$user->canViewTicket($ticket)) {
            abort(403, 'Bu talebe yorum ekleme yetkiniz bulunmamaktadır.');
        }

        // 🔒 Çözülmüş, kapatılmış veya iptal edilmiş taleplere yeni yorum / yanıt eklenemez
        if (in_array($ticket->status, ['solved', 'closed', 'cancelled'], true)) {
            return redirect()->back()->with('warning', 'Çözümlenmiş veya kapatılmış taleplere yeni yorum / yanıt eklenemez.');
        }

        $validated = $request->validate([
            'comment' => 'required|string',
            'is_internal' => 'nullable|boolean',
            'attachments.*' => 'nullable|file|max:10240',
        ]);

        // 🛡️ İç not ekleme seçeneğini sadece ilgili modülün uzmanı ve yöneticileri kullanabilir!
        $isInternal = $request->boolean('is_internal') && ($user->canManageModule($ticket->module) || $user->isSuperAdmin());

        $comment = TicketComment::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'comment' => $validated['comment'],
            'is_internal' => $isInternal,
            'type' => 'comment',
        ]);

        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                if ($file->isValid()) {
                    $filename = $file->getClientOriginalName();
                    $path = $file->store('ticket-attachments', 'public');
                    TicketAttachment::create([
                        'ticket_id' => $ticket->id,
                        'user_id' => $user->id,
                        'filename' => $filename,
                        'file_path' => $path,
                        'file_type' => $file->getClientMimeType(),
                        'file_size' => $file->getSize(),
                    ]);
                }
            }
        }

        // 🔔 YANIT BİLDİRİM E-POSTASI
        if (!$isInternal && \App\Models\NotificationSetting::isEnabled('ticket_comment')) {
            if ($user->id === $ticket->requester_id) {
                // Kullanıcı yanıt yazdı -> Atanmış Uzmana gönder
                $recipient = $ticket->assignedTo;
                if ($recipient && !empty($recipient->email)) {
                    try {
                        Mail::to($recipient->email)->send(new TicketCommentMail($ticket, $comment, $recipient));
                        AuditService::logMail($recipient->email, "Kullanıcı Yanıt Bildirimi: {$ticket->ticket_no}", true, null, $ticket->id);
                    } catch (\Throwable $e) {
                        logger()->error("Kullanıcı yanıt e-postası gönderilemedi: {$e->getMessage()}");
                    }
                }
            } else {
                // Uzman yanıt yazdı -> Talep Sahibine gönder
                $recipient = $ticket->requester;
                if ($recipient && !empty($recipient->email)) {
                    try {
                        Mail::to($recipient->email)->send(new TicketCommentMail($ticket, $comment, $recipient));
                        AuditService::logMail($recipient->email, "{$ticket->module_enum->shortLabel()} Yanıt Bildirimi: {$ticket->ticket_no}", true, null, $ticket->id);
                    } catch (\Throwable $e) {
                        logger()->error("Uzman yanıt e-postası gönderilemedi: {$e->getMessage()}");
                    }
                }
            }

            // İlgili Departmana Yorum / Yanıt Bildirimi Gönder
            try {
                app(\App\Services\ItNotificationService::class)->notifyTicketCommented($ticket, $comment, $user);
            } catch (\Throwable $e) {
                logger()->error("Departman yorum bildirimi gönderilemedi: {$e->getMessage()}");
            }
        }

        return redirect()->back()->with('success', 'Yanıtınız eklendi.');
    }

    public function downloadAttachment(TicketAttachment $attachment)
    {
        $user = auth()->user();
        if ($attachment->ticket && !$user->canViewTicket($attachment->ticket)) {
            abort(403, 'Bu dosya ekini indirme yetkiniz bulunmamaktadır.');
        }

        if (!Storage::disk('public')->exists($attachment->file_path)) {
            return redirect()->back()->with('error', 'Dosya sunucuda bulunamadı.');
        }

        return Storage::disk('public')->download($attachment->file_path, $attachment->filename);
    }
}
