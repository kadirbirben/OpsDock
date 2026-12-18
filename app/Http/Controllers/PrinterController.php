<?php

namespace App\Http\Controllers;

use App\Models\Printer;
use App\Models\PrinterModel;
use App\Models\PrinterReading;
use App\Services\AuditService;
use App\Services\PrinterReadingService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PrinterController extends Controller
{
    protected function authorizeView(): void
    {
        $user = auth()->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isItManager() && !$user->isItStaff() && !$user->hasPermissionTo('printer.view'))) {
            abort(403, 'Yazıcı sayaç takip modülüne erişim yetkiniz bulunmamaktadır.');
        }
    }

    protected function authorizeManage(): void
    {
        $user = auth()->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isItManager() && !$user->isItStaff() && !$user->hasPermissionTo('printer.manage'))) {
            abort(403, 'Yazıcıları düzenleme ve yönetme yetkiniz bulunmamaktadır.');
        }
    }

    public function index(Request $request, PrinterReadingService $readingService)
    {
        $this->authorizeView();

        $search = trim($request->get('search', ''));
        $status = $request->get('status', 'all');
        $modelId = $request->get('model_id');

        $query = Printer::with(['model', 'pollLogs' => function ($q) {
            $q->latest('polled_at')->limit(1);
        }]);

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('location', 'ilike', "%{$search}%")
                    ->orWhere('serial_no', 'ilike', "%{$search}%")
                    ->orWhere('ip_address', 'ilike', "%{$search}%")
                    ->orWhere('inventory_no', 'ilike', "%{$search}%");
            });
        }

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($modelId) {
            $query->where('model_id', $modelId);
        }

        $printers = $query->orderBy('location')->paginate(20)->withQueryString();

        // İstatistikler
        $currentMonth = (int)date('n');
        $currentYear = (int)date('Y');

        $stats = [
            'total' => Printer::count(),
            'active' => Printer::where('status', 'active')->count(),
            'retired' => Printer::where('status', 'retired')->count(),
            'color' => Printer::where('has_color', true)->count(),
            'this_month_read' => PrinterReading::where('period_year', $currentYear)
                ->where('period_month', $currentMonth)
                ->distinct('printer_id')
                ->count('printer_id'),
        ];

        // Her yazıcı için son okuma değerlerini al
        foreach ($printers as $printer) {
            $lastBw = $printer->readings()->where('counter_type', 'bw')->latest('period_year')->latest('period_month')->first();
            $lastColor = $printer->readings()->where('counter_type', 'color')->latest('period_year')->latest('period_month')->first();
            $printer->last_bw = $lastBw;
            $printer->last_color = $lastColor;
            $printer->latest_poll = $printer->pollLogs->first();
        }

        $models = PrinterModel::orderBy('name')->get();

        return view('printers.index', compact('printers', 'stats', 'models', 'search', 'status', 'modelId'));
    }

    public function store(Request $request)
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'location' => 'required|string|max:255',
            'model_id' => 'required|exists:printer_models,id',
            'serial_no' => 'required|string|max:100|unique:printers,serial_no',
            'ip_address' => 'nullable|string|max:50',
            'snmp_community' => 'nullable|string|max:100',
            'has_color' => 'nullable|boolean',
            'monthly_rent' => 'nullable|numeric|min:0',
            'rent_currency' => 'nullable|string|max:10',
            'inventory_no' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'installed_at' => 'nullable|date',
            'initial_bw' => 'nullable|integer|min:0',
            'initial_color' => 'nullable|integer|min:0',
        ]);

        $model = PrinterModel::findOrFail($validated['model_id']);
        $hasColor = $request->boolean('has_color') || ($model->oid_total_color !== null);

        $printer = Printer::create([
            'location' => $validated['location'],
            'model_id' => $validated['model_id'],
            'serial_no' => trim($validated['serial_no']),
            'ip_address' => !empty($validated['ip_address']) ? trim($validated['ip_address']) : null,
            'snmp_version' => 'v2c',
            'snmp_community' => !empty($validated['snmp_community']) ? $validated['snmp_community'] : 'public',
            'has_color' => $hasColor,
            'status' => 'active',
            'monthly_rent' => $validated['monthly_rent'] ?? null,
            'rent_currency' => $validated['rent_currency'] ?? 'EUR',
            'inventory_no' => $validated['inventory_no'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'installed_at' => !empty($validated['installed_at']) ? Carbon::parse($validated['installed_at']) : now(),
        ]);

        // İlk numaratör girildiyse başlangıç okuması olarak kaydet
        $currentYear = (int)date('Y');
        $currentMonth = (int)date('n');

        if (!empty($validated['initial_bw'])) {
            PrinterReading::create([
                'printer_id' => $printer->id,
                'counter_type' => 'bw',
                'period_year' => $currentYear,
                'period_month' => $currentMonth,
                'read_at' => now(),
                'value' => (int)$validated['initial_bw'],
                'source' => 'manual',
                'entered_by' => auth()->id(),
                'note' => 'Cihaz ekleme başlangıç sayacı',
            ]);
        }

        if ($hasColor && !empty($validated['initial_color'])) {
            PrinterReading::create([
                'printer_id' => $printer->id,
                'counter_type' => 'color',
                'period_year' => $currentYear,
                'period_month' => $currentMonth,
                'read_at' => now(),
                'value' => (int)$validated['initial_color'],
                'source' => 'manual',
                'entered_by' => auth()->id(),
                'note' => 'Cihaz ekleme başlangıç sayacı',
            ]);
        }

        AuditService::log('printer.create', "Yeni yazıcı eklendi: {$printer->location} ({$printer->serial_no})", 'printer', 'info', $printer);

        return redirect()->route('printers.index')->with('success', "{$printer->location} yazıcısı başarıyla eklendi.");
    }

    public function show(Printer $printer, PrinterReadingService $readingService)
    {
        $this->authorizeView();

        $printer->load(['model', 'pollLogs' => function ($q) {
            $q->latest('polled_at')->limit(50);
        }]);

        $year = (int)request('year', date('Y'));

        // Cihazın okuma geçmişi ve hesaplanmış kopyaları
        $readings = $readingService->getCalculatedReadings($printer->id, $year);

        // 12 aylık grafik verisi
        $monthlyBw = array_fill(1, 12, 0);
        $monthlyColor = array_fill(1, 12, 0);

        foreach ($readings as $r) {
            $m = (int)$r->period_month;
            $copies = ($r->copies && !$r->is_negative) ? $r->copies : 0;
            if ($r->isBw()) {
                $monthlyBw[$m] = $copies;
            } elseif ($r->isColor()) {
                $monthlyColor[$m] = $copies;
            }
        }

        $allReadings = $readingService->getCalculatedReadings($printer->id);

        return view('printers.show', compact('printer', 'year', 'readings', 'allReadings', 'monthlyBw', 'monthlyColor'));
    }

    public function update(Request $request, Printer $printer)
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'location' => 'required|string|max:255',
            'model_id' => 'required|exists:printer_models,id',
            'serial_no' => "required|string|max:100|unique:printers,serial_no,{$printer->id}",
            'ip_address' => 'nullable|string|max:50',
            'snmp_community' => 'nullable|string|max:100',
            'has_color' => 'nullable|boolean',
            'status' => 'required|in:active,passive,retired',
            'monthly_rent' => 'nullable|numeric|min:0',
            'rent_currency' => 'nullable|string|max:10',
            'inventory_no' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $data = [
            'location' => $validated['location'],
            'model_id' => $validated['model_id'],
            'serial_no' => trim($validated['serial_no']),
            'ip_address' => !empty($validated['ip_address']) ? trim($validated['ip_address']) : null,
            'has_color' => $request->boolean('has_color'),
            'status' => $validated['status'],
            'monthly_rent' => $validated['monthly_rent'] ?? null,
            'rent_currency' => $validated['rent_currency'] ?? 'EUR',
            'inventory_no' => $validated['inventory_no'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ];

        if (!empty($validated['snmp_community'])) {
            $data['snmp_community'] = $validated['snmp_community'];
        }

        if ($validated['status'] === 'retired' && $printer->status !== 'retired') {
            $data['retired_at'] = now();
        } elseif ($validated['status'] === 'active' && $printer->status === 'retired') {
            $data['retired_at'] = null;
        }

        $printer->update($data);

        AuditService::log('printer.update', "Yazıcı güncellendi: {$printer->location} ({$printer->serial_no})", 'printer', 'info', $printer);

        return back()->with('success', 'Yazıcı bilgileri başarıyla güncellendi.');
    }

    public function retire(Printer $printer)
    {
        $this->authorizeManage();

        $printer->update([
            'status' => 'retired',
            'retired_at' => now(),
        ]);

        AuditService::log('printer.retire', "Yazıcı iade edildi / arşive alındı: {$printer->location} ({$printer->serial_no})", 'printer', 'info', $printer);

        return back()->with('success', "{$printer->location} ({$printer->serial_no}) cihazı 'İade Edildi' durumuna alındı. Geçmiş sayaç kayıtları korunmaktadır.");
    }

    public function pollNow(Printer $printer, \App\Services\Printer\PrinterPollingService $pollingService)
    {
        $this->authorizeManage();

        if (empty($printer->ip_address)) {
            return back()->with('error', 'Bu yazıcının IP adresi tanımlı olmadığı için SNMP sorgusu yapılamaz.');
        }

        @set_time_limit(60);

        $result = $pollingService->pollPrinter($printer, (int)date('Y'), (int)date('n'));

        if ($result->success) {
            $msg = "SNMP sorgusu başarılı! S/B Sayaç: " . number_format($result->bwCounter, 0, ',', '.');
            if ($result->colorCounter !== null) {
                $msg .= ", Renkli Sayaç: " . number_format($result->colorCounter, 0, ',', '.');
            }
            $msg .= " ({$result->durationMs}ms)";
            return back()->with('success', $msg);
        } else {
            return back()->with('error', "SNMP Okuma Hatası: {$result->errorMessage}");
        }
    }
}
