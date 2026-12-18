<?php

namespace App\Http\Controllers;

use App\Models\PrinterReading;
use App\Services\Printer\PrinterReportExcelService;
use App\Services\PrinterReadingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrinterReportController extends Controller
{
    public function __construct(
        protected PrinterReadingService $readingService,
        protected PrinterReportExcelService $excelService
    ) {}

    /**
     * Gelişmiş Çok Dönemli Sayaç Takip Raporu
     * (Günlük / Haftalık / Aylık Kesim / Yıllık Matris / Özel Tarih Aralığı)
     */
    public function index(Request $request)
    {
        $periodType = $request->input('period_type', 'yearly');
        $year = (int)$request->input('year', date('Y'));
        $month = (int)$request->input('month', date('n'));
        $date = $request->input('date', date('Y-m-d'));
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $availableYears = PrinterReading::select('period_year')
            ->distinct()
            ->orderByDesc('period_year')
            ->pluck('period_year')
            ->toArray();

        if (empty($availableYears)) {
            $availableYears = [(int)date('Y')];
        }

        $yearlyReport = null;
        $rangeReport = null;
        $yoyReport = null;
        $targetReport = null;
        $prevYear = (int)$request->input('prev_year', $year - 1);

        if ($periodType === 'target') {
            $targetReport = $this->readingService->getYearlyTargetAnalysis($year, 30.0);
            $report = $targetReport;
        } elseif ($periodType === 'yoy') {
            $yoyReport = $this->readingService->getYearOverYearComparison($year, $prevYear);
            $report = $yoyReport;
        } elseif ($periodType === 'custom') {
            $startDate = $startDate ?: Carbon::now()->startOfMonth()->toDateString();
            $endDate = $endDate ?: date('Y-m-d');
            $rangeReport = $this->readingService->getDateRangeReport($startDate, $endDate);
            $report = $rangeReport;
        } elseif ($periodType === 'daily') {
            $rangeReport = $this->readingService->getDateRangeReport($date, $date);
            $report = $rangeReport;
        } elseif ($periodType === 'weekly') {
            $carbonDate = Carbon::parse($date);
            $wStart = (clone $carbonDate)->startOfWeek()->toDateString();
            $wEnd = (clone $carbonDate)->endOfWeek()->toDateString();
            $rangeReport = $this->readingService->getDateRangeReport($wStart, $wEnd);
            $report = $rangeReport;
        } elseif ($periodType === 'monthly') {
            $cutDay = (int)\App\Models\PrinterSetting::get('cut_day', 23);
            $actualDay = min($cutDay, Carbon::create($year, $month, 1)->daysInMonth);
            $mCarbon = Carbon::create($year, $month, $actualDay);
            $mStart = (clone $mCarbon)->subMonth()->addDay()->toDateString();
            $mEnd = $mCarbon->toDateString();
            $rangeReport = $this->readingService->getDateRangeReport($mStart, $mEnd);
            $report = $rangeReport;
        } else {
            $periodType = 'yearly';
            $yearlyReport = $this->readingService->getYearlySummaryMatrix($year);
            $report = $yearlyReport;
        }

        $months = [
            1 => 'Ocak', 2 => 'Şubat', 3 => 'Mart', 4 => 'Nisan',
            5 => 'Mayıs', 6 => 'Haziran', 7 => 'Temmuz', 8 => 'Ağustos',
            9 => 'Eylül', 10 => 'Ekim', 11 => 'Kasım', 12 => 'Aralık',
        ];

        return view('printers.reports.index', compact(
            'report',
            'yearlyReport',
            'rangeReport',
            'yoyReport',
            'targetReport',
            'periodType',
            'year',
            'prevYear',
            'month',
            'months',
            'date',
            'startDate',
            'endDate',
            'availableYears'
        ));
    }

    /**
     * Excel Rapor İndirme (Döneme Göre Yıllık 3 Sayfalı veya Aralık Raporu)
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $periodType = $request->input('period_type', 'yearly');
        $year = (int)$request->input('year', date('Y'));
        $month = (int)$request->input('month', date('n'));
        $date = $request->input('date', date('Y-m-d'));
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $prevYear = (int)$request->input('prev_year', $year - 1);

        if ($periodType === 'target') {
            $targetReport = $this->readingService->getYearlyTargetAnalysis($year, 30.0);
            $spreadsheet = $this->excelService->buildTargetAnalysisSpreadsheet($targetReport);
            $filename = "OpsDock_Hedef_Analizi_{$year}_" . now()->format('Ymd_His') . ".xlsx";
        } elseif ($periodType === 'yoy') {
            $yoyReport = $this->readingService->getYearOverYearComparison($year, $prevYear);
            $spreadsheet = $this->excelService->buildYoYSpreadsheet($yoyReport);
            $filename = "OpsDock_Yillik_Kiyaslama_{$prevYear}_{$year}_" . now()->format('Ymd_His') . ".xlsx";
        } elseif ($periodType === 'yearly') {
            $report = $this->readingService->getYearlySummaryMatrix($year);
            $readings = $this->readingService->getCalculatedReadings(null, $year);
            $spreadsheet = $this->excelService->buildYearlySpreadsheet($year, $report, $readings);
            $filename = "OpsDock_Sayac_Raporu_{$year}_" . now()->format('Ymd_His') . ".xlsx";
        } else {
            if ($periodType === 'daily') {
                $rStart = $rEnd = $date;
                $title = "Gunluk Sayac Raporu ({$date})";
            } elseif ($periodType === 'weekly') {
                $cDate = Carbon::parse($date);
                $rStart = (clone $cDate)->startOfWeek()->toDateString();
                $rEnd = (clone $cDate)->endOfWeek()->toDateString();
                $title = "Haftalik Sayac Raporu ({$rStart} - {$rEnd})";
            } elseif ($periodType === 'monthly') {
                $cutDay = (int)\App\Models\PrinterSetting::get('cut_day', 23);
                $actualDay = min($cutDay, Carbon::create($year, $month, 1)->daysInMonth);
                $mCarbon = Carbon::create($year, $month, $actualDay);
                $rStart = (clone $mCarbon)->subMonth()->addDay()->toDateString();
                $rEnd = $mCarbon->toDateString();
                $title = "Aylik Sayac Kesim Raporu ({$year}-{$month})";
            } else {
                $rStart = $startDate ?: Carbon::now()->subDays(30)->toDateString();
                $rEnd = $endDate ?: date('Y-m-d');
                $title = "Ozel Aralik Sayac Raporu ({$rStart} - {$rEnd})";
            }

            $rangeReport = $this->readingService->getDateRangeReport($rStart, $rEnd);
            $spreadsheet = $this->excelService->buildPeriodSpreadsheet($title, $rangeReport);
            $filename = "OpsDock_Sayac_Raporu_{$rStart}_{$rEnd}_" . now()->format('Ymd_His') . ".xlsx";
        }

        return new StreamedResponse(
            function () use ($spreadsheet) {
                $writer = new Xlsx($spreadsheet);
                $writer->save('php://output');
            },
            200,
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                'Cache-Control' => 'max-age=0',
            ]
        );
    }

    /**
     * Yazdırılabilir PDF / HTML Rapor Görünümü.
     */
    public function exportPdf(Request $request)
    {
        $periodType = $request->input('period_type', 'yearly');
        $year = (int)$request->input('year', date('Y'));
        $prevYear = (int)$request->input('prev_year', $year - 1);

        if ($periodType === 'target') {
            $targetReport = $this->readingService->getYearlyTargetAnalysis($year, 30.0);
            return view('printers.reports.pdf_target', compact('targetReport', 'year'));
        } elseif ($periodType === 'yoy') {
            $yoyReport = $this->readingService->getYearOverYearComparison($year, $prevYear);
            return view('printers.reports.pdf_yoy', compact('yoyReport', 'year', 'prevYear'));
        }

        $report = $this->readingService->getYearlySummaryMatrix($year);

        return view('printers.reports.pdf', compact('report', 'year'));
    }

    /**
     * Anlık Canlı SNMP Okuması Yap ve Raporu Yenile
     */
    public function pollLive(Request $request, \App\Services\Printer\PrinterPollingService $pollingService)
    {
        $user = auth()->user();
        if (!$user || !$user->canWritePrinterReadings()) {
            abort(403, 'Canlı SNMP sorgulama yetkiniz bulunmamaktadır.');
        }

        $year = (int)$request->input('year', date('Y'));
        $month = (int)$request->input('month', date('n'));

        $summary = $pollingService->pollAllActive($year, $month, force: true);

        $success = $summary['success'] ?? 0;
        $failed = $summary['failed'] ?? 0;
        $total = $summary['total'] ?? 0;

        $msg = "⚡ Canlı SNMP sorgulaması tamamlandı: {$total} aktif cihazdan {$success} tanesi anında okundu";
        if ($failed > 0) {
            $msg .= ", {$failed} cihaza ulaşılamadı (cihaz kapalı veya ağda yok)";
        }
        $msg .= ". Rapor güncel sayaçlarla yenilendi.";

        return redirect()->route('printers.reports.index', $request->only(['period_type', 'year', 'start_date', 'end_date']))
            ->with('success', $msg);
    }
}
