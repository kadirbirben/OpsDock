<?php

namespace App\Http\Controllers;

use App\Models\PrinterModel;
use App\Services\AuditService;
use Illuminate\Http\Request;

class PrinterModelController extends Controller
{
    protected function authorizeManage(): void
    {
        $user = auth()->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isItManager() && !$user->isItStaff() && !$user->hasPermissionTo('printer.manage'))) {
            abort(403, 'Yazıcı modellerini yönetme yetkiniz bulunmamaktadır.');
        }
    }

    public function index()
    {
        $this->authorizeManage();
        $models = PrinterModel::withCount('printers')->orderBy('name')->get();
        return view('printers.models.index', compact('models'));
    }

    public function store(Request $request)
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:printer_models,name',
            'manufacturer' => 'required|string|max:100',
            'oid_total_bw' => 'nullable|string|max:255',
            'oid_total_color' => 'nullable|string|max:255',
            'oid_serial' => 'nullable|string|max:255',
        ]);

        $model = PrinterModel::create($validated);
        AuditService::log('printer.model.create', "Yeni yazıcı modeli eklendi: {$model->name} ({$model->manufacturer})", 'printer', 'info', $model);

        return back()->with('success', "{$model->name} modeli başarıyla eklendi.");
    }

    public function update(Request $request, PrinterModel $model)
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'name' => "required|string|max:100|unique:printer_models,name,{$model->id}",
            'manufacturer' => 'required|string|max:100',
            'oid_total_bw' => 'nullable|string|max:255',
            'oid_total_color' => 'nullable|string|max:255',
            'oid_serial' => 'nullable|string|max:255',
        ]);

        $model->update($validated);
        AuditService::log('printer.model.update', "Yazıcı modeli güncellendi: {$model->name}", 'printer', 'info', $model);

        return back()->with('success', "{$model->name} modeli başarıyla güncellendi.");
    }

    public function destroy(PrinterModel $model)
    {
        $this->authorizeManage();

        if ($model->printers()->exists()) {
            return back()->with('error', 'Bu modele bağlı yazıcılar olduğu için silinemez.');
        }

        $name = $model->name;
        $model->delete();
        AuditService::log('printer.model.delete', "Yazıcı modeli silindi: {$name}");

        return back()->with('success', "{$name} modeli silindi.");
    }
}
