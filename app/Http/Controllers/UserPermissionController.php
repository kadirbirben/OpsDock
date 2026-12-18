<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class UserPermissionController extends Controller
{
    /**
     * Yalnızca Sistem Yöneticisi (Super Admin) erişebilir.
     */
    public function __construct()
    {
        // Middleware or manual check in methods
    }

    private function authorizeSuperAdmin(): void
    {
        $authUser = auth()->user();
        if (!$authUser || !$authUser->isSuperAdmin()) {
            abort(403, 'Bu yetkilendirme paneline yalnızca Sistem Yöneticisi (Super Admin) erişebilir.');
        }
    }

    /**
     * Kullanıcı Yetkilendirme Paneli Ana Ekranı
     */
    public function index(Request $request)
    {
        $this->authorizeSuperAdmin();

        $search = trim($request->get('search', ''));
        $departmentId = $request->get('department_id');
        $roleFilter = $request->get('role');
        $resolverFilter = $request->get('resolver'); // 'all', 'yes', 'no'

        // 1. Rol Tanımları (super_admin hariç, sadece atanabilir roller)
        $assignableRoles = [
            'it_manager' => [
                'name' => 'BT Yöneticisi',
                'color' => '#7c3aed',
                'bg' => '#ede9fe',
                'border' => '#c4b5fd',
                'icon' => 'bi-cpu-fill',
                'dept' => 'Bilgi Teknolojileri',
                'desc' => 'Tüm BT talepleri, envanter, sözleşmeler ve sistem yönetimi tam yetkisi.'
            ],
            'it_specialist' => [
                'name' => 'BT Destek Uzmanı',
                'color' => '#2563eb',
                'bg' => '#dbeafe',
                'border' => '#93c5fd',
                'icon' => 'bi-pc-display',
                'dept' => 'Bilgi Teknolojileri',
                'desc' => 'BT taleplerini yanıtlama, envanter havuzu ve zimmet işlemleri.'
            ],
            'erp_manager' => [
                'name' => 'ERP & IFS Yöneticisi',
                'color' => '#059669',
                'bg' => '#d1fae5',
                'border' => '#6ee7b7',
                'icon' => 'bi-database-fill-gear',
                'dept' => 'ERP Sistemleri',
                'desc' => 'IFS ERP entegrasyonu, ERP talep onay ve uzman havuzu yönetimi.'
            ],
            'erp_specialist' => [
                'name' => 'ERP / IFS Uzmanı',
                'color' => '#0d9488',
                'bg' => '#ccfbf1',
                'border' => '#5eead4',
                'icon' => 'bi-database-gear',
                'dept' => 'ERP Sistemleri',
                'desc' => 'IFS destek taleplerini yanıtlama ve çözüm operasyonları.'
            ],
            'administrative_manager' => [
                'name' => 'İdari İşler Müdürü',
                'color' => '#d97706',
                'bg' => '#fef3c7',
                'border' => '#fcd34d',
                'icon' => 'bi-building-fill-gear',
                'dept' => 'İdari İşler',
                'desc' => 'İdari işler onay zinciri ve departman koordinasyonu.'
            ],
            'administrative_specialist' => [
                'name' => 'İdari İşler Uzmanı',
                'color' => '#b45309',
                'bg' => '#ffedd5',
                'border' => '#fdba74',
                'icon' => 'bi-building-gear',
                'dept' => 'İdari İşler',
                'desc' => 'Saha, bina, ulaşım ve idari talep operasyonları.'
            ],
            'department_manager' => [
                'name' => 'Birim / Departman Amiri',
                'color' => '#9333ea',
                'bg' => '#fae8ff',
                'border' => '#f0abfc',
                'icon' => 'bi-diagram-3-fill',
                'dept' => 'Departman Yönetimi',
                'desc' => 'Birim personelinin taleplerini 1. ve 2. aşamada onaylama yetkisi.'
            ],
            'user' => [
                'name' => 'Standart Personel',
                'color' => '#475569',
                'bg' => '#f1f5f9',
                'border' => '#cbd5e1',
                'icon' => 'bi-person',
                'dept' => 'Tersane Geneli',
                'desc' => 'Destek talebi açma, kendi taleplerini ve zimmetlerini takip etme.'
            ],
        ];

        // 2. İstatistik Sayaçları (Aktif Çalışanlar)
        $activeQuery = User::where('status', true);
        $stats = [
            'total'          => (clone $activeQuery)->count(),
            'it_team'        => (clone $activeQuery)->where(function($q) {
                $q->whereHas('roles', fn($rq) => $rq->whereIn('name', ['it_manager', 'it_specialist']))
                  ->orWhere('dn', 'ilike', '%ou=it,%');
            })->count(),
            'erp_team'       => (clone $activeQuery)->where(function($q) {
                $q->whereHas('roles', fn($rq) => $rq->whereIn('name', ['erp_manager', 'erp_specialist']))
                  ->orWhere('dn', 'ilike', '%ou=erp%');
            })->count(),
            'admin_team'     => (clone $activeQuery)->where(function($q) {
                $q->whereHas('roles', fn($rq) => $rq->whereIn('name', ['administrative_manager', 'administrative_specialist']))
                  ->orWhere('dn', 'ilike', '%ou=administrative%');
            })->count(),
            'dept_managers'  => (clone $activeQuery)->whereHas('roles', fn($q) => $q->where('name', 'department_manager'))->count(),
            'standard_users' => (clone $activeQuery)->where(function($q) {
                $q->whereDoesntHave('roles', fn($rq) => $rq->whereIn('name', [
                    'it_manager', 'it_specialist', 'erp_manager', 'erp_specialist',
                    'administrative_manager', 'administrative_specialist', 'department_manager', 'super_admin'
                ]))->orWhereHas('roles', fn($rq) => $rq->where('name', 'user'));
            })->count(),
            'resolvers'      => (clone $activeQuery)->whereHas('roles', fn($q) => $q->whereIn('name', [
                'it_manager', 'it_specialist', 'erp_manager', 'erp_specialist',
                'administrative_manager', 'administrative_specialist'
            ]))->where('can_handle_tickets', true)->count(),
        ];

        // 3. Kullanıcı Sorgusu
        $query = User::with(['roles', 'department', 'manager'])
            ->where('username', '!=', 'admin'); // admin hesabı her zaman tekil süper admindir

        if ($search !== '') {
            $query->where(function($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                  ->orWhere('surname', 'ilike', "%{$search}%")
                  ->orWhere('username', 'ilike', "%{$search}%")
                  ->orWhere('email', 'ilike', "%{$search}%")
                  ->orWhere('employee_no', 'ilike', "%{$search}%")
                  ->orWhere('title', 'ilike', "%{$search}%");
            });
        }

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        if ($roleFilter) {
            if ($roleFilter === 'user') {
                $query->where(function($q) {
                    $q->whereDoesntHave('roles', fn($rq) => $rq->whereIn('name', [
                        'it_manager', 'it_specialist', 'erp_manager', 'erp_specialist',
                        'administrative_manager', 'administrative_specialist', 'department_manager', 'super_admin'
                    ]))->orWhereHas('roles', fn($rq) => $rq->where('name', 'user'));
                });
            } else {
                $query->whereHas('roles', fn($q) => $q->where('name', $roleFilter));
            }
        }

        if ($resolverFilter === 'yes') {
            $query->where('can_handle_tickets', true);
        } elseif ($resolverFilter === 'no') {
            $query->where('can_handle_tickets', false);
        }

        $users = $query->orderBy('name')
            ->orderBy('surname')
            ->paginate(50)
            ->withQueryString();

        $departments = Department::where('is_active', true)->orderBy('name')->get();

        return view('settings.user_permissions.index', compact(
            'users',
            'departments',
            'assignableRoles',
            'stats',
            'search',
            'departmentId',
            'roleFilter',
            'resolverFilter'
        ));
    }

    /**
     * Kullanıcının Rolünü Güncelle (AJAX veya Form)
     */
    public function updateRole(Request $request, User $user)
    {
        $this->authorizeSuperAdmin();

        if ($user->username === 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Yerel acil durum Sistem Yöneticisi (admin) hesabı değiştirilemez.'
            ], 422);
        }

        $allowedRoles = [
            'it_manager',
            'it_specialist',
            'erp_manager',
            'erp_specialist',
            'administrative_manager',
            'administrative_specialist',
            'department_manager',
            'user',
        ];

        $validated = $request->validate([
            'role' => 'required|in:' . implode(',', $allowedRoles),
        ]);

        $newRole = $validated['role'];
        $oldRole = $user->roles->first()?->name ?? 'user';

        $serviceRoles = ['it_manager', 'it_specialist', 'erp_manager', 'erp_specialist', 'administrative_manager', 'administrative_specialist'];
        $isServiceRole = in_array($newRole, $serviceRoles, true);

        // Servis rolüne atandıysa otomatik olarak çözücü yap; standart veya birim amiri ise çözücülükten çıkar
        if ($isServiceRole) {
            $user->can_handle_tickets = true;
        } else {
            $user->can_handle_tickets = false;
        }
        $user->save();

        // Rolleri güncelle: seçilen ana rol + temel 'user' rolü
        if ($newRole === 'user') {
            $user->syncRoles(['user']);
        } else {
            $user->syncRoles([$newRole, 'user']);
        }

        AuditService::logUser(
            $user,
            'permission.role_updated',
            "Kullanıcı '{$user->full_name}' rolü Süper Admin tarafından '{$oldRole}' -> '{$newRole}' olarak güncellendi."
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "'{$user->full_name}' kullanıcısının rolü başarıyla güncellendi.",
                'new_role' => $newRole,
                'badge' => $user->role_badge,
                'is_service_role' => $isServiceRole,
                'can_handle_tickets' => $user->can_handle_tickets,
            ]);
        }

        return back()->with('success', "'{$user->full_name}' kullanıcısının rolü güncellendi.");
    }

    /**
     * Talep Çözücü (can_handle_tickets) Anahtarını Aç / Kapat
     */
    public function toggleTickets(Request $request, User $user)
    {
        $this->authorizeSuperAdmin();

        $serviceRoles = ['it_manager', 'it_specialist', 'erp_manager', 'erp_specialist', 'administrative_manager', 'administrative_specialist'];
        if (!$user->hasAnyRole($serviceRoles)) {
            return response()->json([
                'success' => false,
                'message' => 'Yalnızca BT, ERP veya İdari İşler uzmanları bilet çözücü havuzuna dahil edilebilir.'
            ], 422);
        }

        $user->can_handle_tickets = !$user->can_handle_tickets;
        $user->save();

        AuditService::logUser(
            $user,
            'permission.resolver_toggled',
            "Kullanıcı '{$user->full_name}' talep çözücü durumu: " . ($user->can_handle_tickets ? 'Açık' : 'Kapalı')
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'can_handle_tickets' => $user->can_handle_tickets,
                'message' => "'{$user->full_name}' talep çözücü durumu güncellendi: " . ($user->can_handle_tickets ? 'AÇIK' : 'KAPALI'),
            ]);
        }

        return back()->with('success', 'Talep çözücü durumu güncellendi.');
    }

    /**
     * Toplu Rol Atama (Seçilen birden fazla kullanıcıya tek tıkla rol ata)
     */
    public function bulkAssign(Request $request)
    {
        $this->authorizeSuperAdmin();

        $allowedRoles = [
            'it_manager',
            'it_specialist',
            'erp_manager',
            'erp_specialist',
            'administrative_manager',
            'administrative_specialist',
            'department_manager',
            'user',
        ];

        $validated = $request->validate([
            'user_ids'   => 'required|array|min:1',
            'user_ids.*' => 'exists:users,id',
            'role'       => 'required|in:' . implode(',', $allowedRoles),
        ]);

        $users = User::whereIn('id', $validated['user_ids'])
            ->where('username', '!=', 'admin')
            ->get();

        $count = 0;
        foreach ($users as $u) {
            if ($validated['role'] === 'user') {
                $u->syncRoles(['user']);
            } else {
                $u->syncRoles([$validated['role'], 'user']);
            }
            $count++;
        }

        AuditService::logSystem(
            'permission.bulk_assigned',
            "Süper Admin tarafından {$count} personele toplu '{$validated['role']}' rolü atandı."
        );

        return back()->with('success', "Seçilen {$count} personelin sistem rolü başarıyla güncellendi.");
    }
}
