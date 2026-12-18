<?php

namespace App\Http\Controllers;

use App\Enums\ServiceModule;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class ReportController extends Controller
{
    /**
     * Raporlama Ana Ekranı
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $allowedModules = $this->getAllowedModules($user);

        // Varsayılan modülü belirle
        $selectedModule = $request->query('module');
        if (!$selectedModule || !in_array($selectedModule, array_keys($allowedModules))) {
            $selectedModule = array_key_first($allowedModules) ?? 'it';
        }

        // Dönem belirle (month=0: Yıllık Rapor, month=1..12: Sadece Seçilen Ay)
        $year = (int) ($request->query('year', now()->year));
        $month = $request->has('month') ? (int) $request->query('month') : (int) now()->month;

        $data = $this->buildReportData($selectedModule, $year, $month, $user);
        $data['allowedModules'] = $allowedModules;
        $data['selectedModule'] = $selectedModule;
        $data['selectedYear'] = $year;
        $data['selectedMonth'] = $month;

        return view('reports.index', $data);
    }

    /**
     * PDF İndirme (Vektörel A4 Edge Headless)
     */
    public function exportPdf(Request $request)
    {
        $user = auth()->user();
        $allowedModules = $this->getAllowedModules($user);
        $selectedModule = $request->query('module', 'it');
        if (!in_array($selectedModule, array_keys($allowedModules))) {
            abort(403, 'Bu departmanın raporunu alma yetkiniz bulunmuyor.');
        }

        $year = (int) ($request->query('year', now()->year));
        $month = $request->has('month') ? (int) $request->query('month') : (int) now()->month;

        $data = $this->buildReportData($selectedModule, $year, $month, $user);
        $data['isPrint'] = true;

        $html = view('reports.print', $data)->render();

        $tempDir = storage_path('app/reports_temp');
        if (!File::exists($tempDir)) {
            File::makeDirectory($tempDir, 0755, true);
        }

        $uniqueId = uniqid('rpr_', true);
        $tempHtmlPath = $tempDir . DIRECTORY_SEPARATOR . "{$uniqueId}.html";
        $tempPdfPath = $tempDir . DIRECTORY_SEPARATOR . "{$uniqueId}.pdf";

        File::put($tempHtmlPath, $html);

        $edgePaths = [
            'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
            'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
        ];

        $edgeExe = null;
        foreach ($edgePaths as $path) {
            if (file_exists($path)) {
                $edgeExe = $path;
                break;
            }
        }

        $periodSlug = $month === 0 ? "{$year}_YILLIK" : "{$year}_{$month}";
        $filename = "OpsDock_Faaliyet_Raporu_" . strtoupper($selectedModule) . "_{$periodSlug}.pdf";

        if ($edgeExe) {
            $cmd = [
                $edgeExe,
                '--headless',
                '--disable-gpu',
                '--no-pdf-header-footer',
                '--run-all-compositor-stages-before-draw',
                "--print-to-pdf={$tempPdfPath}",
                $tempHtmlPath,
            ];

            $process = new Process($cmd);
            $process->setTimeout(30);
            $process->run();

            if (file_exists($tempPdfPath)) {
                @unlink($tempHtmlPath);
                return response()->download($tempPdfPath, $filename)->deleteFileAfterSend(true);
            }
        }

        @unlink($tempHtmlPath);
        return response($html);
    }

    /**
     * Word (.doc / .docx Uyumlu) Düzenlenebilir Çıktı
     */
    public function exportWord(Request $request)
    {
        $user = auth()->user();
        $allowedModules = $this->getAllowedModules($user);
        $selectedModule = $request->query('module', 'it');
        if (!in_array($selectedModule, array_keys($allowedModules))) {
            abort(403, 'Bu departmanın raporunu alma yetkiniz bulunmuyor.');
        }

        $year = (int) ($request->query('year', now()->year));
        $month = $request->has('month') ? (int) $request->query('month') : (int) now()->month;

        $data = $this->buildReportData($selectedModule, $year, $month, $user);
        $data['isWord'] = true;

        $html = view('reports.word', $data)->render();
        $periodSlug = $month === 0 ? "{$year}_YILLIK" : "{$year}_{$month}";
        $filename = "OpsDock_Faaliyet_Raporu_" . strtoupper($selectedModule) . "_{$periodSlug}.doc";

        return response($html, 200, [
            'Content-Type' => 'application/msword; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * Excel (.xls) Tablo ve Veri Analizi Çıktısı
     */
    public function exportExcel(Request $request)
    {
        $user = auth()->user();
        $allowedModules = $this->getAllowedModules($user);
        $selectedModule = $request->query('module', 'it');
        if (!in_array($selectedModule, array_keys($allowedModules))) {
            abort(403, 'Bu departmanın raporunu alma yetkiniz bulunmuyor.');
        }

        $year = (int) ($request->query('year', now()->year));
        $month = $request->has('month') ? (int) $request->query('month') : (int) now()->month;

        $data = $this->buildReportData($selectedModule, $year, $month, $user);

        $html = view('reports.excel', $data)->render();
        $periodSlug = $month === 0 ? "{$year}_YILLIK" : "{$year}_{$month}";
        $filename = "OpsDock_Faaliyet_Raporu_" . strtoupper($selectedModule) . "_{$periodSlug}.xls";

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * Kullanıcının Rapor Alabileceği Departmanları Listeler
     */
    private function getAllowedModules($user): array
    {
        if (!$user) {
            return [];
        }

        // Yalnızca Super Admin tüm modülleri konsolide alabilir
        if ($user->isSuperAdmin()) {
            return [
                'all' => 'Tüm Hizmet Masası (Genel Konsolide)',
                'it' => 'Bilgi Teknolojileri (BT)',
                'erp' => 'Kurumsal ERP & Yazılım Çözümleri',
                'administrative' => 'İdari İşler & Tesis Hizmetleri',
            ];
        }

        $list = [];

        if ($user->canManageModule('it')) {
            $list['it'] = 'Bilgi Teknolojileri (BT)';
        }
        if ($user->canManageModule('erp')) {
            $list['erp'] = 'Kurumsal ERP & Yazılım Çözümleri';
        }
        if ($user->canManageModule('administrative')) {
            $list['administrative'] = 'İdari İşler & Tesis Hizmetleri';
        }

        if (empty($list)) {
            // Eğer kullanıcı servis ekibi değil ama birim müdürü ise (Örn: Kalite, Dizayn, Üretim Müdürü):
            if ($user->isManager()) {
                $deptName = $user->department?->name ?? 'Birim';
                return [
                    'all' => "Tüm Hizmet Masaları ({$deptName} İcmali)",
                    'it' => "Bilgi Teknolojileri ({$deptName})",
                    'erp' => "Kurumsal ERP ({$deptName})",
                    'administrative' => "İdari İşler ({$deptName})",
                ];
            }
        }

        return $list;
    }

    /**
     * Raporlama Verilerini Hesaplar
     */
    private function buildReportData(string $module, int $year, int $month, $user = null): array
    {
        $monthsTr = [
            1 => 'Ocak', 2 => 'Şubat', 3 => 'Mart', 4 => 'Nisan',
            5 => 'Mayıs', 6 => 'Haziran', 7 => 'Temmuz', 8 => 'Ağustos',
            9 => 'Eylül', 10 => 'Ekim', 11 => 'Kasım', 12 => 'Aralık',
        ];

        $isAnnual = ($month === 0);
        $periodLabel = $isAnnual
            ? "{$year} Yılı Genel (Yıllık Rapor)"
            : (($monthsTr[$month] ?? $month) . ' ' . $year);
        $reportPeriodCode = $isAnnual
            ? ($year . '/YILLIK')
            : ($year . '/' . str_pad($month, 2, '0', STR_PAD_LEFT));

        $query = Ticket::query()->with(['requester', 'department']);

        // 📅 DÖNEM FİLTRESİ: Özel ay seçildiğinde SADECE o ay; Yıllık (0) seçildiğinde o yılın tamamı
        $query->whereYear('created_at', $year);
        if (!$isAnnual && $month >= 1 && $month <= 12) {
            $query->whereMonth('created_at', $month);
        }

        // 🛡️ BİRİM YÖNETİCİSİ VE MODÜL İZOLASYONU
        $isServiceStaff = $user && (
            $user->isSuperAdmin() ||
            ($module !== 'all' && $user->canManageModule($module))
        );

        $isScopedToDept = false;
        $managerDeptName = null;

        if ($user && !$isServiceStaff && $user->isManager()) {
            $isScopedToDept = true;
            $deptIds = Department::where('manager_id', $user->id)
                ->pluck('id')
                ->push($user->department_id)
                ->filter()
                ->unique()
                ->toArray();

            $reportUserIds = User::where('manager_id', $user->id)
                ->pluck('id')
                ->push($user->id)
                ->filter()
                ->unique()
                ->toArray();

            $query->where(function ($q) use ($deptIds, $reportUserIds) {
                $q->whereIn('department_id', $deptIds)
                  ->orWhereIn('requester_id', $reportUserIds)
                  ->orWhereIn('target_department_id', $deptIds);
            });

            $managerDeptName = $user->department?->name ?? 'Birim';
        }

        if ($module !== 'all') {
            $query->where('module', $module);
        }

        $allTickets = $query->latest()->get();

        $totalCount = $allTickets->count();
        $solvedCount = $allTickets->filter(fn($t) => in_array($t->status, ['solved', 'closed']))->count();
        $activeCount = $allTickets->filter(fn($t) => in_array($t->status, ['new', 'assigned', 'in_progress', 'in_repair', 'waiting_user', 'waiting_manager']))->count();
        $cancelledCount = $allTickets->filter(fn($t) => in_array($t->status, ['cancelled', 'rejected']))->count();

        $successRate = $totalCount > 0 ? round(($solvedCount / $totalCount) * 100, 1) : 0;

        $categoriesMap = [];
        foreach ($allTickets as $t) {
            $catName = trim($t->category ?: 'Diğer Destek ve Hizmet Talepleri');
            if (!isset($categoriesMap[$catName])) {
                $categoriesMap[$catName] = 0;
            }
            $categoriesMap[$catName]++;
        }

        arsort($categoriesMap);

        $categories = [];
        foreach ($categoriesMap as $name => $count) {
            $categories[] = [
                'name' => $name,
                'count' => $count,
                'percentage' => $totalCount > 0 ? round(($count / $totalCount) * 100, 1) : 0,
            ];
        }

        $meta = match ($module) {
            'erp' => [
                'title' => 'KURUMSAL ERP & YAZILIM ÇÖZÜMLERİ FAALİYET RAPORU',
                'subtitle' => 'Kurumsal Bilgi Sistemleri & ERP Uygulama Müdürlüğü',
                'reportNo' => 'YS-ERP-' . $reportPeriodCode,
                'shortName' => 'Kurumsal ERP',
            ],
            'administrative' => [
                'title' => 'İDARİ İŞLER & TESİS HİZMETLERİ FAALİYET RAPORU',
                'subtitle' => 'İdari İşler, Ulaşım ve Tesis Yönetimi Müdürlüğü',
                'reportNo' => 'YS-ADM-' . $reportPeriodCode,
                'shortName' => 'İdari İşler',
            ],
            'all' => [
                'title' => 'HİZMET MASASI GENEL KONSOLİDE FAALİYET RAPORU',
                'subtitle' => 'Tersane Geneli Tüm Departmanlar İcmali',
                'reportNo' => 'YS-ALL-' . $reportPeriodCode,
                'shortName' => 'Tüm Hizmet Masası',
            ],
            default => [
                'title' => 'BİLGİ TEKNOLOJİLERİ (BT) FAALİYET & HİZMET RAPORU',
                'subtitle' => 'Bilgi Teknolojileri ve Kurumsal Sistemler Direktörlüğü',
                'reportNo' => 'YS-BT-' . $reportPeriodCode,
                'shortName' => 'Bilgi Teknolojileri',
            ],
        };

        if ($isScopedToDept) {
            $meta['title'] .= " - {$managerDeptName}";
            $meta['subtitle'] = "{$managerDeptName} Departmanı • Talep & Hizmet İcmali";
        }

        $logoPath = public_path('assets/img/logo.svg');
        $logoDataUri = '';
        if (file_exists($logoPath)) {
            $logoDataUri = 'data:image/svg+xml;base64,' . base64_encode(file_get_contents($logoPath));
        }

        return [
            'meta' => $meta,
            'periodLabel' => $periodLabel,
            'isAnnual' => $isAnnual,
            'reportDate' => now()->format('d.m.Y H:i'),
            'totalCount' => $totalCount,
            'solvedCount' => $solvedCount,
            'activeCount' => $activeCount,
            'cancelledCount' => $cancelledCount,
            'successRate' => $successRate,
            'categories' => $categories,
            'recentTickets' => $allTickets->take(50),
            'logoDataUri' => $logoDataUri,
        ];
    }
}
