<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use App\Services\AuditService;
use App\Services\LdapService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $authUser = auth()->user();

        // 🛡️ Sadece BT Ekibi, BT Yöneticisi ve Super Admin kullanıcı rehberini görebilir
        if (!$authUser->isItStaff() && !$authUser->isSuperAdmin()) {
            abort(403, 'Kullanıcı dizin rehberine erişim yetkiniz bulunmamaktadır.');
        }

        $search = $request->get('search');
        $departmentId = $request->get('department_id');
        $status = $request->get('status', 'active'); // 'active' (varsayılan), 'passive', 'all'

        $usersQuery = User::with(['roles', 'department.manager', 'manager'])
            ->withCount(['assignedAssets', 'ifsCustodyItems']);

        if ($status === 'active') {
            $usersQuery->where('status', true)
                ->where(function ($q) {
                    $q->whereNull('department_id')
                      ->orWhereHas('department', function ($dq) {
                          $dq->where('is_active', true);
                      });
                });
        } elseif ($status === 'passive') {
            $usersQuery->where(function ($q) {
                $q->where('status', false)
                  ->orWhereHas('department', function ($dq) {
                      $dq->where('is_active', false);
                  });
            });
        }

        if ($search) {
            $likeOp = \Illuminate\Support\Facades\DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $usersQuery->where(function ($q) use ($search, $likeOp) {
                $q->where('name', $likeOp, "%{$search}%")
                    ->orWhere('surname', $likeOp, "%{$search}%")
                    ->orWhere('username', $likeOp, "%{$search}%")
                    ->orWhere('email', $likeOp, "%{$search}%")
                    ->orWhere('title', $likeOp, "%{$search}%");
            });
        }

        if ($departmentId) {
            $usersQuery->where('department_id', $departmentId);
        }

        $users = $usersQuery->orderBy('name')->paginate(15)->withQueryString();

        // Tekil (Deduplicated) Gerçek Zimmet Sayısını Hesapla (BT ve IFS Çift Sayımını Önler)
        $userIds = $users->pluck('id')->all();
        $userEmails = $users->pluck('email')->filter()->map(fn($e) => strtolower(trim($e)))->all();

        if (!empty($userIds)) {
            $userAssets = \App\Models\Asset::where(function ($q) use ($userIds, $userEmails) {
                    $q->whereIn('assigned_user_id', $userIds);
                    if (!empty($userEmails)) {
                        $q->orWhereIn(\Illuminate\Support\Facades\DB::raw('LOWER(assigned_email)'), $userEmails);
                    }
                })
                ->where('status', 'assigned')
                ->get();

            $userIfsItems = \App\Models\IfsCustodyItem::where(function ($q) use ($userIds, $userEmails) {
                    $q->whereIn('matched_user_id', $userIds);
                    if (!empty($userEmails)) {
                        $q->orWhereIn(\Illuminate\Support\Facades\DB::raw('LOWER(email)'), $userEmails);
                    }
                })
                ->where('status', 'active')
                ->get();

            foreach ($users as $u) {
                $uEmail = strtolower(trim((string)$u->email));
                $uAssets = $userAssets->filter(function ($a) use ($u, $uEmail) {
                    return $a->assigned_user_id == $u->id
                        || (!empty($uEmail) && strtolower(trim((string)$a->assigned_email)) === $uEmail);
                });

                $uIfs = $userIfsItems->filter(function ($i) use ($u, $uEmail) {
                    return $i->matched_user_id == $u->id
                        || (!empty($uEmail) && strtolower(trim((string)$i->email)) === $uEmail);
                });

                $itCodes = $uAssets->pluck('asset_tag')
                    ->merge($uAssets->pluck('ifs_mch_code'))
                    ->map(fn($v) => strtoupper(trim((string)$v)))
                    ->filter()
                    ->unique()
                    ->toArray();

                $otherIfs = $uIfs->reject(function ($item) use ($itCodes) {
                    return in_array(strtoupper(trim((string)$item->item_code)), $itCodes);
                });

                $u->it_custody_count = $uAssets->count();
                $u->other_ifs_count = $otherIfs->count();
                $u->unique_custody_count = $uAssets->count() + $otherIfs->count();
            }
        }

        // Dropdown filtresi için departmanlar
        $departments = Department::withCount(['users' => function ($q) {
                $q->where('status', true);
            }])
            ->orderBy('name')
            ->get();

        $activeUsersCount = User::where('status', true)
            ->where(function ($q) {
                $q->whereNull('department_id')
                  ->orWhereHas('department', fn($dq) => $dq->where('is_active', true));
            })->count();

        $passiveUsersCount = User::where(function ($q) {
                $q->where('status', false)
                  ->orWhereHas('department', fn($dq) => $dq->where('is_active', false));
            })->count();

        $totalUsersCount = User::count();

        $ldapUsersCount = User::where('status', true)
            ->where('is_ldap_user', true)
            ->where(function ($q) {
                $q->whereNull('department_id')
                  ->orWhereHas('department', fn($dq) => $dq->where('is_active', true));
            })->count();

        $managersCount = User::where('status', true)
            ->whereHas('roles', fn($r) => $r->whereIn('name', ['department_manager', 'it_manager']))
            ->count();

        $stats = [
            'total_users' => $totalUsersCount,
            'active_users' => $activeUsersCount,
            'passive_users' => $passiveUsersCount,
            'ldap_users' => $ldapUsersCount,
            'managers_count' => $managersCount,
        ];

        return view('users.index', compact('users', 'departments', 'stats', 'search', 'departmentId', 'status'));
    }

    public function create()
    {
        $authUser = auth()->user();
        if (!$authUser->isSuperAdmin() && !$authUser->isItManager()) {
            abort(403, 'Kullanıcı ekleme yetkiniz bulunmamaktadır.');
        }

        $departments = Department::where('is_active', true)->orderBy('name')->get();
        $managers = User::where('status', true)->orderBy('name')->get();

        return view('users.create', compact('departments', 'managers'));
    }

    public function store(Request $request)
    {
        $authUser = auth()->user();
        if (!$authUser->isSuperAdmin() && !$authUser->isItManager()) {
            abort(403, 'Kullanıcı ekleme yetkiniz bulunmamaktadır.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'surname' => 'nullable|string|max:100',
            'username' => 'required|string|max:50|unique:users,username',
            'email' => 'required|email|max:150|unique:users,email',
            'is_custom_email' => 'nullable|boolean',
            'phone' => 'nullable|string|max:50',
            'title' => 'nullable|string|max:100',
            'department_id' => 'nullable|exists:departments,id',
            'manager_id' => 'nullable|exists:users,id',
            'password' => 'required|string|min:6',
            'can_handle_tickets' => 'nullable|boolean',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'surname' => $validated['surname'] ?? null,
            'username' => strtolower($validated['username']),
            'email' => strtolower($validated['email']),
            'is_custom_email' => $request->boolean('is_custom_email'),
            'phone' => $validated['phone'] ?? null,
            'title' => $validated['title'] ?? null,
            'department_id' => $validated['department_id'] ?? null,
            'manager_id' => $validated['manager_id'] ?? null,
            'password' => bcrypt($validated['password']),
            'status' => true,
            'can_handle_tickets' => $request->has('can_handle_tickets') ? $request->boolean('can_handle_tickets') : true,
            'is_ldap_user' => false,
        ]);

        $user->assignRole('user');

        AuditService::logUser(
            $user,
            'user.created',
            "Yeni kullanıcı '{$user->full_name}' ({$user->username}) sisteme eklendi.",
            null,
            $user->toArray()
        );

        return redirect()->route('users.index')->with('success', "Kullanıcı {$user->full_name} başarıyla eklendi.");
    }

    public function edit(User $user)
    {
        $authUser = auth()->user();
        if (!$authUser->isSuperAdmin() && !$authUser->isItManager()) {
            abort(403, 'Kullanıcı düzenleme yetkiniz bulunmamaktadır.');
        }

        $user->load([
            'department',
            'manager',
            'directReports',
            'tickets' => fn($q) => $q->latest()->take(10)->with('department'),
            'assignedAssets.category',
            'ifsCustodyItems'
        ]);
        $departments = Department::where('is_active', true)->orderBy('name')->get();

        // Sadece onay yetkisi olan gerçek yöneticiler ve amirler (Ast personeller ve kendisi hariç)
        $excludeIds = array_merge([$user->id], $user->directReports->pluck('id')->toArray());
        $managers = User::whereNotIn('id', $excludeIds)
            ->where('status', true)
            ->where(function ($q) {
                $q->whereHas('roles', fn($r) => $r->whereIn('name', ['department_manager', 'it_manager', 'super_admin']))
                  ->orWhereIn('id', Department::whereNotNull('manager_id')->pluck('manager_id'));
            })
            ->orderBy('name')
            ->get();

        return view('users.edit', compact('user', 'departments', 'managers'));
    }

    public function update(Request $request, User $user)
    {
        $authUser = auth()->user();
        if (!$authUser->isSuperAdmin() && !$authUser->isItManager()) {
            abort(403, 'Kullanıcı düzenleme yetkiniz bulunmamaktadır.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'surname' => 'nullable|string|max:100',
            'email' => 'required|email|max:150|unique:users,email,' . $user->id,
            'is_custom_email' => 'nullable|boolean',
            'phone' => 'nullable|string|max:50',
            'title' => 'nullable|string|max:100',
            'department_id' => 'nullable|exists:departments,id',
            'manager_id' => 'nullable|exists:users,id',
            'status' => 'nullable|boolean',
            'can_handle_tickets' => 'nullable|boolean',
            'password' => 'nullable|string|min:6',
        ]);

        $oldValues = [
            'name' => $user->name,
            'surname' => $user->surname,
            'email' => $user->email,
            'is_custom_email' => $user->is_custom_email,
            'phone' => $user->phone,
            'title' => $user->title,
            'department_id' => $user->department_id,
            'manager_id' => $user->manager_id,
            'status' => $user->status,
            'can_handle_tickets' => $user->can_handle_tickets,
        ];

        $newStatus = $request->boolean('status');

        // Admin kendi hesabını pasife alamaz
        if ($user->id === $authUser->id) {
            $newStatus = true;
        }

        // can_handle_tickets: Hizmet biriminde değilse mevcut değerini koru, formda yok diye false yapma!
        $newCanHandleTickets = $user->isInServiceDepartment()
            ? ($request->has('can_handle_tickets') ? $request->boolean('can_handle_tickets') : false)
            : ($user->can_handle_tickets ?? true);

        // Active Directory kullanıcısı ise departmanı AD belirler, formdan değiştirilemez
        $newDeptId = $user->is_ldap_user ? $user->department_id : ($validated['department_id'] ?? null);

        // Birim yöneticisi ise onay amirine tabi değildir, manager_id null kalır
        $newManagerId = $user->isManager() ? null : ($validated['manager_id'] ?? null);

        $updates = [
            'name' => $validated['name'],
            'surname' => $validated['surname'] ?? null,
            'email' => strtolower($validated['email']),
            'is_custom_email' => $request->boolean('is_custom_email'),
            'phone' => $validated['phone'] ?? null,
            'title' => $validated['title'] ?? null,
            'department_id' => $newDeptId,
            'manager_id' => $newManagerId,
            'status' => $newStatus,
            'can_handle_tickets' => $newCanHandleTickets,
        ];

        if (!empty($validated['password'])) {
            $updates['password'] = bcrypt($validated['password']);
        }

        $user->update($updates);

        AuditService::logUser(
            $user,
            'user.updated',
            "Kullanıcı '{$user->full_name}' ({$user->username}) bilgileri güncellendi.",
            $oldValues,
            $updates
        );

        return redirect()->route('users.edit', $user)->with('success', 'Kullanıcı bilgileri ve e-posta kilit tercihi başarıyla kaydedildi.');
    }

    public function syncLdap(LdapService $ldapService)
    {
        $authUser = auth()->user();
        if (!$authUser->isSuperAdmin() && !$authUser->isItManager()) {
            abort(403, 'Active Directory senkronizasyon yetkiniz bulunmamaktadır.');
        }

        $result = $ldapService->syncAllUsers();

        if ($result['status']) {
            return redirect()->back()->with('success', $result['message']);
        }

        return redirect()->back()->with('error', $result['message']);
    }

    /**
     * Kullanıcıyı Aktif veya Pasif duruma getirir (Toggle).
     */
    public function toggleActive(User $user)
    {
        $authUser = auth()->user();
        if (!$authUser->isSuperAdmin() && !$authUser->isItManager()) {
            abort(403, 'Bu işlem için yetkiniz bulunmamaktadır.');
        }

        if ($user->id === $authUser->id) {
            return back()->with('error', 'Kendi yönetici hesabınızı pasife alamazsınız.');
        }

        $oldStatus = $user->status;
        $newStatus = !$user->status;
        $user->update(['status' => $newStatus]);

        $statusText = $newStatus ? 'Aktif' : 'Pasif';

        AuditService::logUser(
            $user,
            'user.status_toggle',
            "Kullanıcı '{$user->full_name}' ({$user->username}) durumu {$statusText} olarak değiştirildi.",
            ['status' => $oldStatus],
            ['status' => $newStatus],
            $newStatus ? 'info' : 'warning'
        );

        return back()->with('success', "{$user->full_name} ({$user->username}) hesabı başarıyla {$statusText} duruma getirildi.");
    }
}
