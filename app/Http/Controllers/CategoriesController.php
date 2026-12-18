<?php

namespace App\Http\Controllers;

use App\Models\TicketCategory;
use App\Services\AuditService;
use Illuminate\Http\Request;

class CategoriesController extends Controller
{
    /** Sadece Super Admin veya BT Yöneticisi erişebilir */
    private function authorize(): void
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin() && !$user->isItManager()) {
            abort(403, 'Kategori yönetimine sadece Super Admin ve BT Yöneticisi erişebilir.');
        }
    }

    public function index()
    {
        $this->authorize();

        $categories = TicketCategory::orderBy('module')
            ->orderBy('ticket_type')
            ->orderBy('display_order')
            ->get()
            ->groupBy(['module', 'ticket_type']);

        return view('settings.categories', compact('categories'));
    }

    public function store(Request $request)
    {
        $this->authorize();

        $validated = $request->validate([
            'module'             => 'required|in:it,erp,administrative',
            'ticket_type'        => 'required|in:incident,service_request',
            'name'               => 'required|string|max:200',
            'requires_approval'  => 'nullable|boolean',
            'approval_scope'     => 'nullable|in:manager,cross_department',
            'display_order'      => 'nullable|integer|min:0',
        ]);

        $scope = ($validated['module'] === 'it' && ($validated['approval_scope'] ?? '') === 'cross_department')
            ? 'cross_department'
            : 'manager';

        $category = TicketCategory::create([
            'module'            => $validated['module'],
            'ticket_type'       => $validated['ticket_type'],
            'name'              => trim($validated['name']),
            'requires_approval' => $request->boolean('requires_approval'),
            'approval_scope'    => $scope,
            'is_active'         => true,
            'display_order'     => $validated['display_order'] ?? 99,
        ]);

        AuditService::log(
            'category.created',
            "Yeni bilet kategorisi eklendi: [{$category->module}/{$category->ticket_type}] {$category->name}",
            'system',
            'info',
            $category,
            null,
            $category->toArray()
        );

        return redirect()->route('settings.categories')->with('success', "'{$category->name}' kategorisi başarıyla eklendi.");
    }

    public function update(Request $request, TicketCategory $category)
    {
        $this->authorize();

        $validated = $request->validate([
            'name'              => 'required|string|max:200',
            'requires_approval' => 'nullable|boolean',
            'approval_scope'    => 'nullable|in:manager,cross_department',
            'is_active'         => 'nullable|boolean',
            'display_order'     => 'nullable|integer|min:0',
        ]);

        $old = $category->toArray();

        $scope = ($category->module === 'it' && ($validated['approval_scope'] ?? '') === 'cross_department')
            ? 'cross_department'
            : 'manager';

        $category->update([
            'name'              => trim($validated['name']),
            'requires_approval' => $request->boolean('requires_approval'),
            'approval_scope'    => $scope,
            'is_active'         => $request->boolean('is_active'),
            'display_order'     => $validated['display_order'] ?? $category->display_order,
        ]);

        AuditService::log(
            'category.updated',
            "Bilet kategorisi güncellendi: [{$category->module}/{$category->ticket_type}] {$category->name}",
            'system',
            'info',
            $category,
            $old,
            $category->toArray()
        );

        return redirect()->route('settings.categories')->with('success', "'{$category->name}' kategorisi güncellendi.");
    }

    public function toggleApproval(Request $request, TicketCategory $category)
    {
        $this->authorize();

        $validated = $request->validate([
            'requires_approval' => 'required|boolean',
            'approval_scope'    => 'nullable|in:manager,cross_department',
        ]);

        $old = $category->toArray();

        // Sadece BT modülü için çapraz departman onayı geçerlidir
        $scope = ($category->module === 'it' && ($validated['approval_scope'] ?? '') === 'cross_department')
            ? 'cross_department'
            : 'manager';

        $category->update([
            'requires_approval' => $validated['requires_approval'],
            'approval_scope'    => $scope,
        ]);

        $statusText = $category->requires_approval
            ? ($category->approval_scope === 'cross_department' ? 'Onay Zorunlu (Çift Aşamalı)' : 'Onay Zorunlu (Birim Yöneticisi)')
            : 'Onaysız (Doğrudan Havuza)';

        AuditService::log(
            'category.approval_changed',
            "Kategori onay kuralı güncellendi: [{$category->module}] {$category->name} -> {$statusText}",
            'system',
            'info',
            $category,
            $old,
            $category->toArray()
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'           => true,
                'requires_approval' => $category->requires_approval,
                'approval_scope'    => $category->approval_scope,
                'status_text'       => $statusText,
                'message'           => "'{$category->name}' onay kuralı güncellendi: {$statusText}",
            ]);
        }

        return back()->with('success', "'{$category->name}' onay kuralı güncellendi: {$statusText}");
    }

    public function destroy(TicketCategory $category)
    {
        $this->authorize();

        $name = $category->name;

        AuditService::log(
            'category.deleted',
            "Bilet kategorisi silindi: [{$category->module}/{$category->ticket_type}] {$name}",
            'system',
            'warning',
            null,
            $category->toArray(),
            null
        );

        $category->delete();

        return redirect()->route('settings.categories')->with('success', "'{$name}' kategorisi silindi.");
    }
}
