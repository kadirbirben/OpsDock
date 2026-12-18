<?php

namespace App\Services;

use App\Models\Printer;
use App\Models\PrinterCounterAdjustment;
use App\Models\PrinterReading;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PrinterReadingService
{
    /**
     * Belirtilen filtrelerle hesaplanmış (İlk Numaratör, Son Numaratör, Kopya, Eksik Ay, Negatif Fark)
     * okumaları döndürür (SQL LAG tabanlı).
     */
    public function getCalculatedReadings(
        ?int $printerId = null, 
        ?int $year = null, 
        ?int $month = null, 
        ?string $counterType = null,
        ?string $startDate = null,
        ?string $endDate = null
    ): Collection {
        $query = PrinterReading::query()
            ->with(['printer.model', 'enteredBy'])
            ->select('printer_readings.*')
            ->selectRaw('
                LAG(value) OVER (
                    PARTITION BY printer_id, counter_type 
                    ORDER BY read_date ASC, read_at ASC, id ASC
                ) as prev_value,
                LAG(period_year) OVER (
                    PARTITION BY printer_id, counter_type 
                    ORDER BY read_date ASC, read_at ASC, id ASC
                ) as prev_year,
                LAG(period_month) OVER (
                    PARTITION BY printer_id, counter_type 
                    ORDER BY read_date ASC, read_at ASC, id ASC
                ) as prev_month,
                LAG(read_date) OVER (
                    PARTITION BY printer_id, counter_type 
                    ORDER BY read_date ASC, read_at ASC, id ASC
                ) as prev_read_date
            ');

        if ($printerId) {
            $query->where('printer_id', $printerId);
        }
        if ($counterType) {
            $query->where('counter_type', $counterType);
        }

        $allReadings = $query->orderBy('read_date', 'asc')
            ->orderBy('read_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        // Her okumaya hesaplanan alanları (kopya, eksik ay, negatiflik, adjustment) ekle
        $calculated = $allReadings->map(function ($reading) {
            $initial = $reading->prev_value !== null ? (int)$reading->prev_value : null;
            $current = (int)$reading->value;
            $rawDiff = $initial !== null ? ($current - $initial) : null;

            // Sayaç düzeltmesi / kart değişimi kontrolü
            $adjustment = PrinterCounterAdjustment::where('printer_id', $reading->printer_id)
                ->where('counter_type', $reading->counter_type)
                ->where('effective_from', '<=', $reading->read_at)
                ->latest('effective_from')
                ->first();

            $copies = $rawDiff;
            if ($adjustment && $copies !== null && $copies < 0) {
                $copies += $adjustment->offset;
            }

            // Eksik okuma var mı? (Aradaki ay okunmamışsa)
            $hasMissing = false;
            if ($reading->prev_year !== null && $reading->prev_month !== null) {
                $prevIndex = ((int)$reading->prev_year * 12) + (int)$reading->prev_month;
                $currIndex = ((int)$reading->period_year * 12) + (int)$reading->period_month;
                if (($currIndex - $prevIndex) > 1) {
                    $hasMissing = true;
                }
            }

            $isNegative = $copies !== null && $copies < 0;

            $reading->initial_value = $initial;
            $reading->copies = $copies;
            $reading->has_missing_period = $hasMissing;
            $reading->is_negative = $isNegative;

            return $reading;
        });

        // Yıl ve ay filtrelerini hesaplama tamamlandıktan sonra uygula (LAG tarihçesi bozulmasın)
        if ($year) {
            $calculated = $calculated->where('period_year', $year);
        }
        if ($month) {
            $calculated = $calculated->where('period_month', $month);
        }
        if ($startDate) {
            $calculated = $calculated->filter(function ($r) use ($startDate) {
                $rDate = is_string($r->read_date) ? $r->read_date : ($r->read_date ? $r->read_date->format('Y-m-d') : null);
                return $rDate && $rDate >= $startDate;
            });
        }
        if ($endDate) {
            $calculated = $calculated->filter(function ($r) use ($endDate) {
                $rDate = is_string($r->read_date) ? $r->read_date : ($r->read_date ? $r->read_date->format('Y-m-d') : null);
                return $rDate && $rDate <= $endDate;
            });
        }

        return $calculated->values();
    }

    /**
     * Manuel giriş ekranı için belirli yazıcı ve sayaç tipinin bir önceki ayki son değerini (İlk Numaratör) getirir.
     */
    public function getInitialCounterForPeriod(int $printerId, string $counterType, int $year, int $month): ?int
    {
        $currentIndex = ($year * 12) + $month;

        $previousReading = PrinterReading::where('printer_id', $printerId)
            ->where('counter_type', $counterType)
            ->whereRaw('(period_year * 12 + period_month) < ?', [$currentIndex])
            ->orderByRaw('(period_year * 12 + period_month) DESC')
            ->orderBy('read_date', 'desc')
            ->first();

        return $previousReading ? (int)$previousReading->value : null;
    }

    /**
     * Belirli bir tarihten önceki en son sayaç değerini getirir.
     */
    public function getInitialCounterForDate(int $printerId, string $counterType, string $date): ?int
    {
        $previousReading = PrinterReading::where('printer_id', $printerId)
            ->where('counter_type', $counterType)
            ->where('read_date', '<', $date)
            ->orderBy('read_date', 'desc')
            ->orderBy('read_at', 'desc')
            ->first();

        return $previousReading ? (int)$previousReading->value : null;
    }

    /**
     * Belirli bir tarih aralığı (Günlük / Haftalık / Özel Aralık) için özet rapor üretir.
     */
    public function getDateRangeReport(string $startDate, string $endDate): array
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();
        $daysCount = (int)$start->diffInDays($end) + 1;

        $printers = Printer::with('model')->orderBy('location')->get();
        $calculated = $this->getCalculatedReadings(null, null, null, null, $start->toDateString(), $end->toDateString());

        $deviceRows = [];
        $totalBw = 0;
        $totalColor = 0;

        foreach ($printers as $printer) {
            $pReadings = $calculated->where('printer_id', $printer->id);

            // S/B
            $bwReadings = $pReadings->where('counter_type', 'bw');
            $bwCopies = (int)$bwReadings->sum('copies');
            $bwStart = $bwReadings->sortBy('read_date')->first()?->initial_value 
                       ?? $this->getInitialCounterForDate($printer->id, 'bw', $start->toDateString());
            $bwEnd = $bwReadings->sortByDesc('read_date')->first()?->value;

            // Renkli
            $colorReadings = $pReadings->where('counter_type', 'color');
            $colorCopies = $printer->has_color ? (int)$colorReadings->sum('copies') : 0;
            $colorStart = $printer->has_color ? ($colorReadings->sortBy('read_date')->first()?->initial_value 
                          ?? $this->getInitialCounterForDate($printer->id, 'color', $start->toDateString())) : null;
            $colorEnd = $printer->has_color ? $colorReadings->sortByDesc('read_date')->first()?->value : null;

            $printerGrandTotal = $bwCopies + $colorCopies;
            $totalBw += $bwCopies;
            $totalColor += $colorCopies;

            $deviceRows[] = [
                'printer' => $printer,
                'bw_start' => $bwStart,
                'bw_end' => $bwEnd,
                'bw_copies' => $bwCopies,
                'color_start' => $colorStart,
                'color_end' => $colorEnd,
                'color_copies' => $colorCopies,
                'total_copies' => $printerGrandTotal,
                'daily_avg' => $daysCount > 0 ? round($printerGrandTotal / $daysCount, 1) : 0,
            ];
        }

        $topPrinter = collect($deviceRows)->sortByDesc('total_copies')->first();

        return [
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'days_count' => $daysCount,
            'devices' => $deviceRows,
            'top_printer' => $topPrinter,
            'total_bw' => $totalBw,
            'total_color' => $totalColor,
            'grand_total' => $totalBw + $totalColor,
            'daily_avg_total' => $daysCount > 0 ? round(($totalBw + $totalColor) / $daysCount, 1) : 0,
        ];
    }

    /**
     * Yeni bir sayaç okuması kaydeder.
     * Aynı dönemde ikinci okuma otomatik ezilmez; hata fırlatılır.
     */
    public function recordReading(
        int $printerId,
        string $counterType,
        int $year,
        int $month,
        int $value,
        string $source = 'manual',
        ?int $enteredBy = null,
        ?string $note = null,
        ?Carbon $readAt = null,
        ?string $readDate = null
    ): PrinterReading {
        $cutDay = (int)\App\Models\PrinterSetting::get('cut_day', 23);
        $daysInMonth = Carbon::create($year, $month, 1)->daysInMonth;
        $actualDay = min($cutDay, $daysInMonth);
        $readAt = $readAt ?: Carbon::create($year, $month, $actualDay, 23, 55, 0);
        $readDate = $readDate ?: $readAt->toDateString();

        $existing = PrinterReading::where('printer_id', $printerId)
            ->where('counter_type', $counterType)
            ->where('read_date', $readDate)
            ->first();

        if ($existing) {
            throw new \InvalidArgumentException(
                "Bu yazıcı için {$readDate} tarihinde zaten bir {$counterType} okuması mevcut (Mevcut Değer: {$existing->value}). Değişiklik için mevcut kaydı düzenleyiniz."
            );
        }

        return PrinterReading::create([
            'printer_id' => $printerId,
            'counter_type' => $counterType,
            'period_year' => $year,
            'period_month' => $month,
            'read_date' => $readDate,
            'read_at' => $readAt,
            'value' => $value,
            'source' => $source,
            'entered_by' => $enteredBy,
            'note' => $note,
        ]);
    }

    /**
     * Yıllık Özet Matris Tablosunu üretir (Excel 'Özet' sayfasıyla birebir aynı format).
     * Cihaz × Ay matrisi, S/B / Renkli / Cihaz Toplamı / Genel Toplam.
     */
    public function getYearlySummaryMatrix(int $year): array
    {
        $printers = Printer::with('model')->orderBy('location')->get();
        $readings = $this->getCalculatedReadings(null, $year);

        $matrix = [];
        $deviceTotals = [];
        $monthlyTotals = [
            'bw' => array_fill(1, 12, 0),
            'color' => array_fill(1, 12, 0),
            'grand' => array_fill(1, 12, 0),
        ];

        foreach ($printers as $printer) {
            // S/B Satırı
            $bwMonthly = array_fill(1, 12, null);
            $bwDetails = array_fill(1, 12, null);
            $bwYearTotal = 0;

            // Renkli Satırı
            $colorMonthly = array_fill(1, 12, null);
            $colorDetails = array_fill(1, 12, null);
            $colorYearTotal = 0;

            $printerReadings = $readings->where('printer_id', $printer->id);

            foreach ($printerReadings as $r) {
                $m = (int)$r->period_month;
                $copies = $r->is_negative ? 0 : ($r->copies ?? 0);

                $detail = [
                    'reading_id' => $r->id,
                    'value' => (int)$r->value,
                    'initial' => $r->initial_value !== null ? (int)$r->initial_value : null,
                    'copies' => $copies,
                    'source' => $r->source ?: 'manual',
                    'read_date' => is_string($r->read_date) ? $r->read_date : ($r->read_date ? $r->read_date->format('Y-m-d') : null),
                    'note' => $r->note,
                    'is_negative' => (bool)$r->is_negative,
                ];

                if ($r->isBw()) {
                    $bwMonthly[$m] = ($bwMonthly[$m] === null ? 0 : $bwMonthly[$m]) + $copies;
                    if ($bwDetails[$m] !== null) {
                        $detail['initial'] = $bwDetails[$m]['initial'] ?? $detail['initial'];
                        $detail['copies'] = $bwMonthly[$m];
                    }
                    $bwDetails[$m] = $detail;
                    $bwYearTotal += $copies;
                    $monthlyTotals['bw'][$m] += $copies;
                    $monthlyTotals['grand'][$m] += $copies;
                } elseif ($r->isColor()) {
                    $colorMonthly[$m] = ($colorMonthly[$m] === null ? 0 : $colorMonthly[$m]) + $copies;
                    if ($colorDetails[$m] !== null) {
                        $detail['initial'] = $colorDetails[$m]['initial'] ?? $detail['initial'];
                        $detail['copies'] = $colorMonthly[$m];
                    }
                    $colorDetails[$m] = $detail;
                    $colorYearTotal += $copies;
                    $monthlyTotals['color'][$m] += $copies;
                    $monthlyTotals['grand'][$m] += $copies;
                }
            }

            $baselineBw = $this->getInitialCounterForDate($printer->id, 'bw', "{$year}-01-01") 
                ?? $this->getInitialCounterForPeriod($printer->id, 'bw', $year, 1);
            $baselineColor = $printer->has_color 
                ? ($this->getInitialCounterForDate($printer->id, 'color', "{$year}-01-01") ?? $this->getInitialCounterForPeriod($printer->id, 'color', $year, 1))
                : null;

            // S/B Verisi
            $matrix[] = [
                'printer' => $printer,
                'counter_type' => 'bw',
                'label' => 'SB',
                'months' => $bwMonthly,
                'details' => $bwDetails,
                'baseline_initial' => $baselineBw,
                'year_total' => $bwYearTotal,
            ];

            // Renkli Verisi (cihaz renkliyse)
            if ($printer->has_color) {
                $matrix[] = [
                    'printer' => $printer,
                    'counter_type' => 'color',
                    'label' => 'Renkli',
                    'months' => $colorMonthly,
                    'details' => $colorDetails,
                    'baseline_initial' => $baselineColor,
                    'year_total' => $colorYearTotal,
                ];
            }

            // Cihaz Bazında Toplam (S/B + Renkli)
            $devMonthly = array_fill(1, 12, null);
            for ($m = 1; $m <= 12; $m++) {
                if ($bwMonthly[$m] !== null || $colorMonthly[$m] !== null) {
                    $devMonthly[$m] = ($bwMonthly[$m] ?? 0) + ($colorMonthly[$m] ?? 0);
                }
            }
            $deviceTotals[] = [
                'printer' => $printer,
                'months' => $devMonthly,
                'year_total' => $bwYearTotal + $colorYearTotal,
            ];
        }

        // En çok baskı alan cihaz
        $topPrinter = collect($deviceTotals)->sortByDesc('year_total')->first();

        return [
            'year' => $year,
            'rows' => $matrix,
            'device_totals' => $deviceTotals,
            'top_printer' => $topPrinter,
            'monthly_totals' => $monthlyTotals,
            'year_bw_total' => array_sum($monthlyTotals['bw']),
            'year_color_total' => array_sum($monthlyTotals['color']),
            'year_grand_total' => array_sum($monthlyTotals['grand']),
        ];
    }

    /**
     * Yıllık Kıyaslamalı (Year-over-Year / YoY) Hizmet ve Performans Analizi.
     * Cari Yıl vs Geçen Yıl renkli baskı oranları, aylık değişimler ve cihaz bazlı kırılımlar.
     */
    public function getYearOverYearComparison(int $currentYear, ?int $previousYear = null): array
    {
        $previousYear = $previousYear ?: ($currentYear - 1);

        $currMatrix = $this->getYearlySummaryMatrix($currentYear);
        $prevMatrix = $this->getYearlySummaryMatrix($previousYear);

        $monthNames = [
            1 => 'Ocak', 2 => 'Şubat', 3 => 'Mart', 4 => 'Nisan',
            5 => 'Mayıs', 6 => 'Haziran', 7 => 'Temmuz', 8 => 'Ağustos',
            9 => 'Eylül', 10 => 'Ekim', 11 => 'Kasım', 12 => 'Aralık'
        ];

        $monthlyComparison = [];
        $bestSavingMonth = null;
        $maxSavingDiff = 0;

        for ($m = 1; $m <= 12; $m++) {
            $pBw = $prevMatrix['monthly_totals']['bw'][$m] ?? 0;
            $pCol = $prevMatrix['monthly_totals']['color'][$m] ?? 0;
            $pTot = $pBw + $pCol;
            $pRatio = $pTot > 0 ? round(($pCol / $pTot) * 100, 1) : 0.0;

            $cBw = $currMatrix['monthly_totals']['bw'][$m] ?? 0;
            $cCol = $currMatrix['monthly_totals']['color'][$m] ?? 0;
            $cTot = $cBw + $cCol;
            $cRatio = $cTot > 0 ? round(($cCol / $cTot) * 100, 1) : 0.0;

            $diffRatio = ($cTot > 0 && $pTot > 0) ? round($cRatio - $pRatio, 1) : null;
            $diffCopies = $cTot - $pTot;
            $diffPct = $pTot > 0 ? round(($diffCopies / $pTot) * 100, 1) : null;

            if ($diffRatio !== null && $diffRatio < $maxSavingDiff) {
                $maxSavingDiff = $diffRatio;
                $bestSavingMonth = $monthNames[$m];
            }

            $monthlyComparison[$m] = [
                'month_num' => $m,
                'name' => $monthNames[$m],
                'short_name' => mb_substr($monthNames[$m], 0, 3),
                'prev_bw' => $pBw,
                'prev_color' => $pCol,
                'prev_total' => $pTot,
                'prev_color_ratio' => $pRatio,
                'curr_bw' => $cBw,
                'curr_color' => $cCol,
                'curr_total' => $cTot,
                'curr_color_ratio' => $cRatio,
                'diff_color_ratio' => $diffRatio,
                'diff_copies' => $diffCopies,
                'diff_pct' => $diffPct,
            ];
        }

        // Genel Yıllık Toplamlar
        $pYearBw = $prevMatrix['year_bw_total'];
        $pYearCol = $prevMatrix['year_color_total'];
        $pYearTot = $prevMatrix['year_grand_total'];
        $pYearRatio = $pYearTot > 0 ? round(($pYearCol / $pYearTot) * 100, 1) : 0.0;

        $cYearBw = $currMatrix['year_bw_total'];
        $cYearCol = $currMatrix['year_color_total'];
        $cYearTot = $currMatrix['year_grand_total'];
        $cYearRatio = $cYearTot > 0 ? round(($cYearCol / $cYearTot) * 100, 1) : 0.0;

        $yearRatioDiff = round($cYearRatio - $pYearRatio, 1);
        $yearCopiesDiff = $cYearTot - $pYearTot;
        $yearCopiesPct = $pYearTot > 0 ? round(($yearCopiesDiff / $pYearTot) * 100, 1) : null;

        // Cihaz / Lokasyon Bazlı Kıyaslama
        $deviceComparison = [];
        $printers = \App\Models\Printer::where('status', 'active')->orderBy('location')->get();

        foreach ($printers as $printer) {
            $pDev = collect($prevMatrix['rows'])->where('printer.id', $printer->id)->keyBy('counter_type');
            $cDev = collect($currMatrix['rows'])->where('printer.id', $printer->id)->keyBy('counter_type');

            $pDevBw = isset($pDev['bw']) ? $pDev['bw']['year_total'] : 0;
            $pDevCol = isset($pDev['color']) ? $pDev['color']['year_total'] : 0;
            $pDevTot = $pDevBw + $pDevCol;
            $pDevRatio = $pDevTot > 0 ? round(($pDevCol / $pDevTot) * 100, 1) : 0.0;

            $cDevBw = isset($cDev['bw']) ? $cDev['bw']['year_total'] : 0;
            $cDevCol = isset($cDev['color']) ? $cDev['color']['year_total'] : 0;
            $cDevTot = $cDevBw + $cDevCol;
            $cDevRatio = $cDevTot > 0 ? round(($cDevCol / $cDevTot) * 100, 1) : 0.0;

            $devDiffCopies = $cDevTot - $pDevTot;
            $devDiffRatio = ($cDevTot > 0 && $pDevTot > 0) ? round($cDevRatio - $pDevRatio, 1) : null;

            $deviceComparison[] = [
                'printer' => $printer,
                'prev_bw' => $pDevBw,
                'prev_color' => $pDevCol,
                'prev_total' => $pDevTot,
                'prev_color_ratio' => $pDevRatio,
                'curr_bw' => $cDevBw,
                'curr_color' => $cDevCol,
                'curr_total' => $cDevTot,
                'curr_color_ratio' => $cDevRatio,
                'diff_copies' => $devDiffCopies,
                'diff_color_ratio' => $devDiffRatio,
            ];
        }

        // Dinamik Yönetici & Denetçi Analiz Özeti
        $summaryText = $this->generateYoYSummaryText(
            $currentYear, $previousYear, 
            $cYearTot, $pYearTot, 
            $cYearRatio, $pYearRatio, 
            $yearRatioDiff, $bestSavingMonth, $maxSavingDiff
        );

        return [
            'current_year' => $currentYear,
            'previous_year' => $previousYear,
            'months' => $monthlyComparison,
            'totals' => [
                'prev_bw' => $pYearBw,
                'prev_color' => $pYearCol,
                'prev_total' => $pYearTot,
                'prev_color_ratio' => $pYearRatio,
                'curr_bw' => $cYearBw,
                'curr_color' => $cYearCol,
                'curr_total' => $cYearTot,
                'curr_color_ratio' => $cYearRatio,
                'diff_color_ratio' => $yearRatioDiff,
                'diff_copies' => $yearCopiesDiff,
                'diff_pct' => $yearCopiesPct,
            ],
            'devices' => $deviceComparison,
            'summary_text' => $summaryText,
            'best_saving_month' => $bestSavingMonth,
            'max_saving_diff' => $maxSavingDiff,
        ];
    }

    private function generateYoYSummaryText(
        int $currYear, int $prevYear, 
        int $currTot, int $prevTot, 
        float $currRatio, float $prevRatio, 
        float $ratioDiff, ?string $bestMonth, float $maxDiff
    ): string {
        $currTotFmt = number_format($currTot, 0, ',', '.');
        $prevTotFmt = number_format($prevTot, 0, ',', '.');
        
        $ratioTrendText = $ratioDiff <= 0 
            ? "%{$prevRatio} seviyesinden %{$currRatio} seviyesine düşürülerek %" . abs($ratioDiff) . " puanlık kurumsal optimizasyon ve tasarruf sağlanmıştır."
            : "%{$prevRatio} seviyesinden %{$currRatio} seviyesine değişmiştir (%+{$ratioDiff} puan).";

        $monthHighlight = $bestMonth 
            ? "Yıl genelinde en belirgin renkli baskı optimizasyonu {$bestMonth} ayında (%" . abs($maxDiff) . " puan iyileşme) kaydedilmiştir." 
            : "";

        return "{$currYear} yılı inceleme döneminde şirket genelinde toplam {$currTotFmt} sayfa baskı üretilmiştir (Önceki yıl {$prevYear}: {$prevTotFmt} sayfa). Şirketin renkli baskı optimizasyon hedefleri doğrultusunda, renkli baskı kullanım oranı {$ratioTrendText} {$monthHighlight} Bu analitik matris, tersane genelindeki kâğıt ve toner kullanımının doğrusal gelişimini ve kurumsal kaynakların etkin yönetimini kanıtlamaktadır.";
    }

    /**
     * Kurumsal Renkli Baskı Hedefi (%30 Tavan) ve Gerçekleşme Analizi
     */
    public function getYearlyTargetAnalysis(int $year, float $targetColorRatio = 30.0): array
    {
        $matrix = $this->getYearlySummaryMatrix($year);

        $monthNames = [
            1 => 'Ocak', 2 => 'Şubat', 3 => 'Mart', 4 => 'Nisan',
            5 => 'Mayıs', 6 => 'Haziran', 7 => 'Temmuz', 8 => 'Ağustos',
            9 => 'Eylül', 10 => 'Ekim', 11 => 'Kasım', 12 => 'Aralık'
        ];

        $monthlyData = [];
        $compliantMonthsCount = 0;
        $activeMonthsCount = 0;

        for ($m = 1; $m <= 12; $m++) {
            $bw = $matrix['monthly_totals']['bw'][$m] ?? 0;
            $color = $matrix['monthly_totals']['color'][$m] ?? 0;
            $total = $bw + $color;
            $colorRatio = $total > 0 ? round(($color / $total) * 100, 1) : 0.0;
            $targetColorCopies = (int)round($total * ($targetColorRatio / 100));
            $copyDeviation = $color - $targetColorCopies;
            $ratioDeviation = $total > 0 ? round($colorRatio - $targetColorRatio, 1) : 0.0;
            $isCompliant = ($total > 0) && ($colorRatio <= $targetColorRatio);

            if ($total > 0) {
                $activeMonthsCount++;
                if ($isCompliant) {
                    $compliantMonthsCount++;
                }
            }

            $monthlyData[$m] = [
                'month_num' => $m,
                'name' => $monthNames[$m],
                'short_name' => mb_substr($monthNames[$m], 0, 3),
                'bw' => $bw,
                'color' => $color,
                'total' => $total,
                'color_ratio' => $colorRatio,
                'target_color_ratio' => $targetColorRatio,
                'target_color_copies' => $targetColorCopies,
                'copy_deviation' => $copyDeviation,
                'ratio_deviation' => $ratioDeviation,
                'is_compliant' => $isCompliant,
                'status' => $total === 0 ? 'inactive' : ($isCompliant ? 'compliant' : 'overshoot'),
            ];
        }

        // Genel Yıllık Toplamlar
        $yearBw = $matrix['year_bw_total'];
        $yearColor = $matrix['year_color_total'];
        $yearTotal = $matrix['year_grand_total'];
        $yearColorRatio = $yearTotal > 0 ? round(($yearColor / $yearTotal) * 100, 1) : 0.0;
        $yearTargetColorCopies = (int)round($yearTotal * ($targetColorRatio / 100));
        $yearCopyDeviation = $yearColor - $yearTargetColorCopies;
        $yearRatioDeviation = $yearTotal > 0 ? round($yearColorRatio - $targetColorRatio, 1) : 0.0;
        $yearIsCompliant = ($yearTotal > 0) && ($yearColorRatio <= $targetColorRatio);

        // Cihaz ve Lokasyon Bazlı Hedef Analizi
        $deviceData = [];
        $printers = \App\Models\Printer::where('status', 'active')->orderBy('location')->get();

        foreach ($printers as $printer) {
            $devRows = collect($matrix['rows'])->where('printer.id', $printer->id)->keyBy('counter_type');
            $devBw = isset($devRows['bw']) ? $devRows['bw']['year_total'] : 0;
            $devCol = isset($devRows['color']) ? $devRows['color']['year_total'] : 0;
            $devTot = $devBw + $devCol;
            $devRatio = $devTot > 0 ? round(($devCol / $devTot) * 100, 1) : 0.0;
            $devTargetCol = (int)round($devTot * ($targetColorRatio / 100));
            $devCopyDev = $devCol - $devTargetCol;
            $devRatioDev = $devTot > 0 ? round($devRatio - $targetColorRatio, 1) : 0.0;
            $devCompliant = ($devTot > 0) && ($devRatio <= $targetColorRatio);

            $deviceData[] = [
                'printer' => $printer,
                'bw' => $devBw,
                'color' => $devCol,
                'total' => $devTot,
                'color_ratio' => $devRatio,
                'target_color_copies' => $devTargetCol,
                'copy_deviation' => $devCopyDev,
                'ratio_deviation' => $devRatioDev,
                'is_compliant' => $devCompliant,
                'status' => $devTot === 0 ? 'inactive' : ($devCompliant ? 'compliant' : 'overshoot'),
            ];
        }

        // Açıklayıcı & Bilgilendirici Yönetim Özeti Paragrafı
        $summaryText = $this->generateTargetSummaryText(
            $year, $targetColorRatio,
            $yearTotal, $yearBw, $yearColor, $yearColorRatio,
            $yearTargetColorCopies, $yearCopyDeviation, $yearRatioDeviation,
            $compliantMonthsCount, $activeMonthsCount
        );

        return [
            'year' => $year,
            'target_color_ratio' => $targetColorRatio,
            'months' => $monthlyData,
            'totals' => [
                'bw' => $yearBw,
                'color' => $yearColor,
                'total' => $yearTotal,
                'color_ratio' => $yearColorRatio,
                'target_color_ratio' => $targetColorRatio,
                'target_color_copies' => $yearTargetColorCopies,
                'copy_deviation' => $yearCopyDeviation,
                'ratio_deviation' => $yearRatioDeviation,
                'is_compliant' => $yearIsCompliant,
                'compliant_months' => $compliantMonthsCount,
                'active_months' => $activeMonthsCount,
            ],
            'devices' => $deviceData,
            'summary_text' => $summaryText,
        ];
    }

    private function generateTargetSummaryText(
        int $year, float $targetRatio,
        int $tot, int $bw, int $color, float $actualRatio,
        int $targetCopies, int $copyDev, float $ratioDev,
        int $compliantMonths, int $activeMonths
    ): string {
        $totFmt = number_format($tot, 0, ',', '.');
        $colorFmt = number_format($color, 0, ',', '.');
        $targetFmt = number_format($targetCopies, 0, ',', '.');
        $devFmt = number_format(abs($copyDev), 0, ',', '.');

        $statusText = $copyDev <= 0
            ? "Yıl genelinde renkli çıktı payı %{$actualRatio} olarak gerçekleşmiş ve kurumsal %{$targetRatio} tavan hedefinin altında kalınarak hedeflenen bütçe disiplini başarıyla sağlanmıştır (Tavan toleransına göre {$devFmt} sayfa tasarruf)."
            : "Yıl genelinde renkli çıktı payı %{$actualRatio} olarak gerçekleşmiş; kurumsal %{$targetRatio} tavan hedefi {$devFmt} sayfa (+%{$ratioDev} puan) aşılmıştır.";

        return "Bu rapor, şirketimizin genel baskı maliyetlerini ve toner sarfiyatını optimize etmek amacıyla belirlediği 'Toplam çıktının en fazla %{$targetRatio}'u renkli olabilir' kurumsal politikası doğrultusunda hazırlanmıştır. {$year} çalışma döneminde tersane genelinde toplam {$totFmt} sayfa baskı üretilmiş olup, bunun {$colorFmt} sayfası renkli çıktılardan oluşmaktadır. {$statusText} Yılın aktif {$activeMonths} ayından {$compliantMonths} tanesinde %{$targetRatio} hedef tavanına tam uyum sağlanmıştır. Raporu teslim alan ve onaylayan yönetim organları, bu analitik göstergeler doğrultusunda renkli baskı yoğunluğu hedefin üzerinde kalan birimler için farkındalık ve optimizasyon aksiyonları planlayabilir.";
    }
}
