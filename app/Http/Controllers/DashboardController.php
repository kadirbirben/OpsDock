<?php

namespace App\Http\Controllers;

use App\Enums\ServiceModule;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $module = $request->get('module', session('active_portal', 'it'));
        $moduleEnum = ServiceModule::fromSafe($module);
        $activeModule = $moduleEnum->value;
        session(['active_portal' => $activeModule]);

        // Kullanıcının SEÇİLİ HİZMET MASASINDAKİ ($activeModule) doğal rol görünümünü belirle:
        // KURAL: Bir uzman (Örn: BT Uzmanı Demo User) yalnızca yetkili olduğu masada ('it') Uzman Panelini görebilir.
        // Farklı bir hizmet masasına ('erp' veya 'administrative') geçtiğinde o masanın uzmanı olmadığı için
        // sadece kendi taleplerini gördüğü Personel ('employee') veya Birim Amiri ('manager') ekranını görür.
        $naturalRole = 'employee';
        if ($user->isSuperAdmin()) {
            $naturalRole = 'admin';
        } elseif ($user->canManageModule($activeModule)) {
            $naturalRole = 'specialist';
        } elseif ($user->isManager()) {
            $naturalRole = 'manager';
        }

        // Yalnızca Super Admin tüm modüllerde diğer rol görünümlerini canlı önizleyebilir
        $canPreviewRoles = $user->isSuperAdmin();
        $requestedView = $request->get('view_as');
        $dashboardRole = ($canPreviewRoles && in_array($requestedView, ['admin', 'specialist', 'manager', 'employee'], true))
            ? $requestedView
            : $naturalRole;

        // Son 6 ayın etiketleri ve veri dizileri (Grafikler için)
        $monthLabels = [];
        $monthKeys = [];
        $monthsTr = [
            1 => 'Oca', 2 => 'Şub', 3 => 'Mar', 4 => 'Nis',
            5 => 'May', 6 => 'Haz', 7 => 'Tem', 8 => 'Ağu',
            9 => 'Eyl', 10 => 'Eki', 11 => 'Kas', 12 => 'Ara',
        ];
        for ($i = 5; $i >= 0; $i--) {
            $dt = now()->subMonths($i);
            $monthKeys[] = $dt->format('Y-m');
            $monthLabels[] = ($monthsTr[(int) $dt->format('n')] ?? $dt->format('m')) . ' ' . $dt->format('y');
        }

        $viewData = [
            'user'            => $user,
            'activeModule'    => $activeModule,
            'moduleEnum'      => $moduleEnum,
            'dashboardRole'   => $dashboardRole,
            'naturalRole'     => $naturalRole,
            'canPreviewRoles' => $canPreviewRoles,
            'monthLabels'     => $monthLabels,
        ];

        if ($dashboardRole === 'admin') {
            return view('dashboard.index', array_merge($viewData, $this->buildAdminData($activeModule, $monthKeys)));
        }

        if ($dashboardRole === 'specialist') {
            return view('dashboard.index', array_merge($viewData, $this->buildSpecialistData($user, $activeModule, $monthKeys)));
        }

        if ($dashboardRole === 'manager') {
            return view('dashboard.index', array_merge($viewData, $this->buildManagerData($user, $activeModule)));
        }

        return view('dashboard.index', array_merge($viewData, $this->buildEmployeeData($user, $activeModule)));
    }

    /**
     * 1. SİSTEM YÖNETİCİSİ & BT YÖNETİCİSİ (KOMUTA MERKEZİ) VERİLERİ
     */
    private function buildAdminData(string $activeModule, array $monthKeys): array
    {
        $allTickets = Ticket::with(['requester.department', 'assignedTo', 'department'])->latest()->get();

        $totalCount = $allTickets->count();
        $openCount = $allTickets->whereIn('status', ['new', 'assigned', 'in_progress', 'in_repair', 'waiting_user', 'on_hold'])->count();
        $waitingManagerCount = $allTickets->where('status', 'waiting_manager')->count();
        $inRepairCount = $allTickets->where('status', 'in_repair')->count();
        $solvedCount = $allTickets->whereIn('status', ['solved', 'closed'])->count();
        $cancelledCount = $allTickets->whereIn('status', ['cancelled', 'rejected'])->count();
        $resolutionRate = $totalCount > 0 ? round(($solvedCount / $totalCount) * 100, 1) : 100;

        // 3 Hizmet Masası Karşılaştırma Özeti
        $moduleSummary = [];
        foreach (['it', 'erp', 'administrative'] as $modKey) {
            $modEnum = ServiceModule::fromSafe($modKey);
            $modTickets = $allTickets->where('module', $modKey);
            $modTotal = $modTickets->count();
            $modSolved = $modTickets->whereIn('status', ['solved', 'closed'])->count();
            $modOpen = $modTickets->whereIn('status', ['new', 'assigned', 'in_progress', 'in_repair', 'waiting_user', 'on_hold'])->count();
            $modWaitingApproval = $modTickets->where('status', 'waiting_manager')->count();
            $modInRepair = $modTickets->where('status', 'in_repair')->count();

            $staffCount = User::where('status', true)->get()->filter(fn ($u) => $u->canManageModule($modKey))->count();

            $moduleSummary[$modKey] = [
                'enum'             => $modEnum,
                'total'            => $modTotal,
                'open'             => $modOpen,
                'waiting_approval' => $modWaitingApproval,
                'in_repair'        => $modInRepair,
                'solved'           => $modSolved,
                'rate'             => $modTotal > 0 ? round(($modSolved / $modTotal) * 100, 1) : 100,
                'staff_count'      => $staffCount,
            ];
        }

        // Son 6 Aylık Açılan vs Çözülen Trendi
        $openedSeries = array_fill(0, count($monthKeys), 0);
        $solvedSeries = array_fill(0, count($monthKeys), 0);
        foreach ($allTickets as $t) {
            if ($t->created_at) {
                $ym = $t->created_at->format('Y-m');
                $idx = array_search($ym, $monthKeys, true);
                if ($idx !== false) {
                    $openedSeries[$idx]++;
                }
            }
            $resDate = $t->solved_at ?? $t->closed_at ?? ($t->status === 'solved' || $t->status === 'closed' ? $t->updated_at : null);
            if ($resDate) {
                $ym = Carbon::parse($resDate)->format('Y-m');
                $idx = array_search($ym, $monthKeys, true);
                if ($idx !== false) {
                    $solvedSeries[$idx]++;
                }
            }
        }

        // Son yedek bilgisi
        $backupDir = storage_path('app/backups');
        $lastBackupInfo = 'Henüz Yedek Yok';
        if (File::exists($backupDir)) {
            $files = collect(File::files($backupDir))
                ->filter(fn ($f) => in_array(strtolower($f->getExtension()), ['sql', 'sqlite']))
                ->sortByDesc(fn ($f) => $f->getMTime());
            if ($files->isNotEmpty()) {
                $latest = $files->first();
                $sizeMb = round($latest->getSize() / (1024 * 1024), 2);
                $lastBackupInfo = Carbon::createFromTimestamp($latest->getMTime())->format('d.m.Y H:i') . " ({$sizeMb} MB)";
            }
        }

        $activeUsersCount = User::where('status', true)->count();
        $activeDeptsCount = Department::where('is_active', true)->count();
        $todayAuditCount = AuditLog::whereDate('created_at', today())->count();
        $suspiciousCount = AuditLog::where('is_suspicious', true)->where('created_at', '>=', now()->subDays(7))->count();

        return [
            'adminStats' => [
                'total'           => $totalCount,
                'open'            => $openCount,
                'waiting_manager' => $waitingManagerCount,
                'in_repair'       => $inRepairCount,
                'solved'          => $solvedCount,
                'cancelled'       => $cancelledCount,
                'resolution_rate' => $resolutionRate,
                'active_users'    => $activeUsersCount,
                'active_depts'    => $activeDeptsCount,
                'today_audits'    => $todayAuditCount,
                'suspicious_7d'   => $suspiciousCount,
                'last_backup'     => $lastBackupInfo,
            ],
            'moduleSummary' => $moduleSummary,
            'chartOpened'   => $openedSeries,
            'chartSolved'   => $solvedSeries,
            'chartStatus'   => [$openCount, $waitingManagerCount, $inRepairCount, $solvedCount, $cancelledCount],
            'recentTickets' => $allTickets->take(8),
            'pendingApprovalTickets' => $allTickets->where('status', 'waiting_manager')->take(5),
        ];
    }

    /**
     * 2. HİZMET MASASI UZMANI (BT / ERP / İDARİ İŞLER OPERASYON PANELİ) VERİLERİ
     */
    private function buildSpecialistData(User $user, string $activeModule, array $monthKeys): array
    {
        if (!$user->canManageModule($activeModule) && !$user->isSuperAdmin()) {
            abort(403, 'Bu hizmet masasının uzman operasyon verilerini görüntüleme yetkiniz bulunmamaktadır.');
        }

        $modTickets = Ticket::with(['requester.department', 'assignedTo', 'department'])
            ->where('module', $activeModule)
            ->latest()
            ->get();

        $myActiveTickets = $modTickets->where('assigned_to', $user->id)
            ->whereIn('status', ['new', 'assigned', 'in_progress', 'in_repair', 'waiting_user', 'on_hold']);

        $unassignedPool = $modTickets->whereNull('assigned_to')
            ->whereIn('status', ['new', 'approved', 'in_progress']);

        $inRepairOrHold = $modTickets->whereIn('status', ['in_repair', 'waiting_user', 'on_hold']);
        $waitingManager = $modTickets->where('status', 'waiting_manager');
        $mySolvedCount  = $modTickets->where('assigned_to', $user->id)->whereIn('status', ['solved', 'closed'])->count();
        $modSolvedCount = $modTickets->whereIn('status', ['solved', 'closed'])->count();
        $modTotalCount  = $modTickets->count();
        $modRate        = $modTotalCount > 0 ? round(($modSolvedCount / $modTotalCount) * 100, 1) : 100;

        // Uzman İş Yükü Dağılımı (Sadece gerçek operasyonel personeller; sistem/servis hesapları hariç)
        $ignoredUsernames = ['admin', 'btadmin', 'testhelpdesk', 'imo', 'system'];
        $specialists = User::where('status', true)
            ->whereNotIn('username', $ignoredUsernames)
            ->get()
            ->filter(function ($u) use ($activeModule) {
                if (!$u->canHandleTickets()) {
                    return false;
                }
                return match ($activeModule) {
                    'it' => $u->isItStaff(),
                    'erp' => $u->isErpStaff(),
                    'administrative' => $u->isAdminAffairsStaff(),
                    default => $u->canManageModule($activeModule),
                };
            });
        $workload = [];
        foreach ($specialists as $sp) {
            $spActive = $modTickets->where('assigned_to', $sp->id)
                ->whereIn('status', ['new', 'assigned', 'in_progress', 'in_repair', 'waiting_user', 'on_hold'])
                ->count();
            $spSolved = $modTickets->where('assigned_to', $sp->id)
                ->whereIn('status', ['solved', 'closed'])
                ->count();
            $workload[] = [
                'user'   => $sp,
                'active' => $spActive,
                'solved' => $spSolved,
                'total'  => $spActive + $spSolved,
            ];
        }
        usort($workload, fn ($a, $b) => $b['active'] <=> $a['active']);

        // En Çok Talep Gelen İlk 5 Kategori
        $catCounts = [];
        foreach ($modTickets as $t) {
            $cat = $t->category ?: 'Genel Destek';
            $catCounts[$cat] = ($catCounts[$cat] ?? 0) + 1;
        }
        arsort($catCounts);
        $topCategories = array_slice($catCounts, 0, 5, true);

        return [
            'specialistStats' => [
                'my_active'       => $myActiveTickets->count(),
                'unassigned_pool' => $unassignedPool->count(),
                'in_repair_hold'  => $inRepairOrHold->count(),
                'waiting_manager' => $waitingManager->count(),
                'my_solved'       => $mySolvedCount,
                'mod_total'       => $modTotalCount,
                'mod_rate'        => $modRate,
            ],
            'myActiveTickets' => $myActiveTickets->take(8),
            'unassignedPool'  => $unassignedPool->take(8),
            'recentModTickets'=> $modTickets->take(8),
            'workload'        => $workload,
            'topCategories'   => $topCategories,
        ];
    }

    /**
     * 3. BİRİM YÖNETİCİSİ / DEPARTMAN AMİRİ (ONAY & BİRİM PANELİ) VERİLERİ
     */
    private function buildManagerData(User $user, string $activeModule): array
    {
        $managedDeptIds = Department::where('manager_id', $user->id)
            ->pluck('id')
            ->push($user->department_id)
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        $subordinateIds = User::where('manager_id', $user->id)
            ->orWhereIn('department_id', $managedDeptIds)
            ->pluck('id')
            ->push($user->id)
            ->unique()
            ->values()
            ->toArray();

        $allDeptTickets = Ticket::with(['requester.department', 'assignedTo', 'department', 'targetDepartment'])
            ->where(function ($q) use ($managedDeptIds, $subordinateIds) {
                $q->whereIn('department_id', $managedDeptIds)
                  ->orWhereIn('target_department_id', $managedDeptIds)
                  ->orWhereIn('requester_id', $subordinateIds);
            })
            ->latest()
            ->get();

        // Seçili hizmet masasına ait birim talepleri
        $deptTickets = $allDeptTickets->where('module', $activeModule);

        // Yöneticinin doğrudan onaylaması gereken talepler (veya Super Admin önizleme modunda tüm onay bekleyenler)
        $pendingApprovals = $allDeptTickets->where('status', 'waiting_manager');
        if ($pendingApprovals->isEmpty() && $user->isSuperAdmin()) {
            $pendingApprovals = Ticket::with(['requester.department', 'department', 'targetDepartment'])
                ->where('status', 'waiting_manager')
                ->latest()
                ->get();
        }

        $openDeptCount   = $deptTickets->whereIn('status', ['new', 'assigned', 'in_progress', 'in_repair', 'waiting_user', 'on_hold'])->count();
        $solvedDeptCount = $deptTickets->whereIn('status', ['solved', 'closed'])->count();
        $teamMemberCount = User::where('status', true)->whereIn('id', $subordinateIds)->count();

        // Departman içi modül dağılımı (Sadece kendi biriminin açtığı talepler)
        $deptByModule = [
            'it'             => $allDeptTickets->where('module', 'it')->count(),
            'erp'            => $allDeptTickets->where('module', 'erp')->count(),
            'administrative' => $allDeptTickets->where('module', 'administrative')->count(),
        ];

        return [
            'managerStats' => [
                'pending_approvals' => $pendingApprovals->count(),
                'dept_total'        => $deptTickets->count(),
                'dept_open'         => $openDeptCount,
                'dept_solved'       => $solvedDeptCount,
                'team_members'      => $teamMemberCount,
            ],
            'pendingApprovals' => $pendingApprovals->take(10),
            'deptTickets'      => $deptTickets->take(10),
            'deptByModule'     => $deptByModule,
        ];
    }

    /**
     * 4. STANDART PERSONEL (SELF-SERVİS PANELİ) VERİLERİ
     */
    private function buildEmployeeData(User $user, string $activeModule): array
    {
        // YALNIZCA personelin kendi açtığı ve seçili hizmet masasına ait talepler!
        $myTickets = Ticket::with(['assignedTo', 'department', 'approver'])
            ->where('requester_id', $user->id)
            ->where('module', $activeModule)
            ->latest()
            ->get();

        $myOpenCount     = $myTickets->whereIn('status', ['new', 'assigned', 'in_progress', 'in_repair', 'waiting_user', 'on_hold'])->count();
        $myWaitingMgr    = $myTickets->where('status', 'waiting_manager')->count();
        $mySolvedCount   = $myTickets->whereIn('status', ['solved', 'closed'])->count();
        $waitingUserReply= $myTickets->where('status', 'waiting_user');

        return [
            'employeeStats' => [
                'total'           => $myTickets->count(),
                'open'            => $myOpenCount,
                'waiting_manager' => $myWaitingMgr,
                'solved'          => $mySolvedCount,
                'waiting_reply'   => $waitingUserReply->count(),
            ],
            'myTickets'        => $myTickets->take(10),
            'waitingUserReply' => $waitingUserReply->take(3),
        ];
    }
}
