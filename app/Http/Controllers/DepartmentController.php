<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class DepartmentController extends Controller
{
    public function index(Request $request)
    {
        $authUser = auth()->user();
        if (!$authUser->isSuperAdmin() && !$authUser->isItManager()) {
            abort(403, 'Departman yönetimine erişim yetkiniz bulunmamaktadır.');
        }

        $search = $request->get('search');
        $status = $request->get('status', 'all');

        $query = Department::with(['manager'])->withCount(['users' => function ($q) {
            $q->where('status', true);
        }]);

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'passive') {
            $query->where('is_active', false);
        }

        if (!empty($search)) {
            $likeOp = \Illuminate\Support\Facades\DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($search, $likeOp) {
                $q->where('name', $likeOp, "%{$search}%")
                    ->orWhere('ldap_ou', $likeOp, "%{$search}%")
                    ->orWhere('code', $likeOp, "%{$search}%");
            });
        }

        $departments = $query->orderBy('name', 'asc')->paginate(20)->withQueryString();

        $stats = [
            'total' => Department::count(),
            'active' => Department::where('is_active', true)->count(),
            'passive' => Department::where('is_active', false)->count(),
            'with_manager' => Department::whereNotNull('manager_id')->count(),
        ];

        return view('departments.index', compact('departments', 'search', 'status', 'stats'));
    }

    public function edit(Department $department)
    {
        $department->load(['manager']);

        // Tüm aktif kullanıcılar (Yönetici atama dropdown'ı için)
        $allUsers = User::where('status', true)->orderBy('name', 'asc')->get();

        // Departman kullanıcıları listesi tablosu (sayfalamalı)
        $users = User::where('department_id', $department->id)
            ->orderBy('name', 'asc')
            ->paginate(15);

        return view('departments.edit', compact('department', 'allUsers', 'users'));
    }

    public function update(Request $request, Department $department)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'manager_id' => 'nullable|exists:users,id',
            'is_active' => 'nullable|boolean',
        ]);

        $oldValues = [
            'name' => $department->name,
            'manager_id' => $department->manager_id,
            'is_active' => $department->is_active,
        ];

        $newIsActive = $request->boolean('is_active');

        $updates = [
            'name' => $validated['name'],
            'manager_id' => $validated['manager_id'] ?? null,
            'is_active' => $newIsActive,
        ];

        // ldap_ou hiçbir zaman formdan değiştirilemez!
        $department->update($updates);

        // Eğer birim yöneticisi atandıysa ilgili kullanıcıya department_manager rolü ver ve tüm departman personellerine eşitle
        if ($department->manager_id) {
            $managerUser = User::find($department->manager_id);
            if ($managerUser && !$managerUser->isManager() && !$managerUser->hasRole('department_manager')) {
                $managerUser->assignRole('department_manager');
            }

            User::where('department_id', $department->id)
                ->where('id', '!=', $department->manager_id)
                ->update(['manager_id' => $department->manager_id]);
        }

        AuditService::logDepartment(
            $department,
            'department.updated',
            "Departman '{$department->name}' ve birim yöneticisi bilgileri güncellendi.",
            $oldValues,
            $updates
        );

        return redirect()->route('departments.edit', $department)->with('success', 'Departman bilgileri ve birim yöneticisi ataması başarıyla güncellendi.');
    }

    public function toggleActive(Department $department)
    {
        $oldStatus = $department->is_active;
        $department->is_active = !$department->is_active;
        $department->save();

        $statusText = $department->is_active ? 'aktif' : 'pasif';

        AuditService::logDepartment(
            $department,
            'department.status_toggle',
            "Departman '{$department->name}' durumu {$statusText} olarak değiştirildi.",
            ['is_active' => $oldStatus],
            ['is_active' => $department->is_active],
            $department->is_active ? 'info' : 'warning'
        );

        return redirect()->back()->with('success', "Departman durumu '{$statusText}' olarak güncellendi.");
    }
}
