<?php

namespace App\Http\Controllers;

use App\Models\Printer;
use App\Models\PrinterCounterAdjustment;
use App\Models\PrinterReading;
use App\Services\AuditService;
use App\Services\PrinterReadingService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PrinterReadingController extends Controller
{
    protected function authorizeWrite(): void
    {
        $user = auth()->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isItManager() && !$user->isItStaff() && !$user->hasPermissionTo('printer.reading.write'))) {
            abort(403, 'Sayaç okuması girme ve düzenleme yetkiniz bulunmamaktadır.');
        }
    }

    protected function authorizeView(): void
    {
        $user = auth()->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isItManager() && !$user->isItStaff() && !$user->hasPermissionTo('printer.view'))) {
            abort(403, 'Yazıcı sayaç takip modülüne erişim yetkiniz bulunmamaktadır.');
        }
    }

    /**
     * Toplu Sayaç Giriş Ekranı (Tarih ve Dönem Bazlı)
     */
    public function entry(Request $request, PrinterReadingService $service)
    {
        $this->authorizeView();

        // Tarih parametresi kontrolü (Günlük kesinlik ve esnek tarih desteği)
        $dateParam = $request->get('date');
        if ($dateParam) {
            $selectedDate = Carbon::parse($dateParam)->format('Y-m-d');
            $carbon = Carbon::parse($selectedDate);
            $year = (int)$carbon->year;
            $month = (int)$carbon->month;
        } elseif ($request->has('year') || $request->has('month')) {
            $year = (int)$request->get('year', date('Y'));
            $month = (int)$request->get('month', date('n'));
            $cutDay = (int)\App\Models\PrinterSetting::get('cut_day', 23);
            $actualDay = min($cutDay, Carbon::create($year, $month, 1)->daysInMonth);
            $selectedDate = Carbon::create($year, $month, $actualDay)->format('Y-m-d');
        } else {
            $selectedDate = date('Y-m-d');
            $year = (int)date('Y');
            $month = (int)date('n');
        }

        // Yalnızca aktif yazıcılar (iade edilenler normal girişte gelmez)
        $printers = Printer::with('model')
            ->where('status', 'active')
            ->orderBy('location')
            ->get();

        // Seçili tarih / dönem için mevcut okumalar
        $existingReadings = PrinterReading::where('read_date', $selectedDate)
            ->get()
            ->keyBy(fn ($r) => "{$r->printer_id}_{$r->counter_type}");

        // Her yazıcı ve sayaç tipi için seçilen tarihten önceki en son sayacı (İlk Numaratör) bul
        $rows = [];
        $printerItems = [];
        foreach ($printers as $printer) {
            // S/B
            $bwKey = "{$printer->id}_bw";
            $bwExisting = $existingReadings[$bwKey] ?? null;
            $bwInitial = $service->getInitialCounterForDate($printer->id, 'bw', $selectedDate);

            $rows[] = [
                'printer' => $printer,
                'counter_type' => 'bw',
                'label' => 'S/B',
                'initial' => $bwInitial,
                'existing' => $bwExisting,
                'current' => $bwExisting ? $bwExisting->value : null,
                'copies' => ($bwExisting && $bwInitial !== null) ? ($bwExisting->value - $bwInitial) : null,
                'note' => $bwExisting ? $bwExisting->note : null,
                'source' => $bwExisting ? $bwExisting->source : 'manual',
            ];

            // Renkli (varsa)
            $colorKey = "{$printer->id}_color";
            $colorExisting = $printer->has_color ? ($existingReadings[$colorKey] ?? null) : null;
            $colorInitial = $printer->has_color ? $service->getInitialCounterForDate($printer->id, 'color', $selectedDate) : null;

            if ($printer->has_color) {
                $rows[] = [
                    'printer' => $printer,
                    'counter_type' => 'color',
                    'label' => 'Renkli',
                    'initial' => $colorInitial,
                    'existing' => $colorExisting,
                    'current' => $colorExisting ? $colorExisting->value : null,
                    'copies' => ($colorExisting && $colorInitial !== null) ? ($colorExisting->value - $colorInitial) : null,
                    'note' => $colorExisting ? $colorExisting->note : null,
                    'source' => $colorExisting ? $colorExisting->source : 'manual',
                ];
            }

            $printerItems[] = [
                'printer' => $printer,
                'bw' => [
                    'key' => $bwKey,
                    'initial' => $bwInitial,
                    'existing' => $bwExisting,
                    'current' => $bwExisting ? $bwExisting->value : null,
                    'copies' => ($bwExisting && $bwInitial !== null) ? ($bwExisting->value - $bwInitial) : null,
                    'note' => $bwExisting ? $bwExisting->note : null,
                    'source' => $bwExisting ? $bwExisting->source : 'manual',
                ],
                'color' => $printer->has_color ? [
                    'key' => $colorKey,
                    'initial' => $colorInitial,
                    'existing' => $colorExisting,
                    'current' => $colorExisting ? $colorExisting->value : null,
                    'copies' => ($colorExisting && $colorInitial !== null) ? ($colorExisting->value - $colorInitial) : null,
                    'note' => $colorExisting ? $colorExisting->note : null,
                    'source' => $colorExisting ? $colorExisting->source : 'manual',
                ] : null,
            ];
        }

        $months = [
            1 => 'Ocak', 2 => 'Şubat', 3 => 'Mart', 4 => 'Nisan',
            5 => 'Mayıs', 6 => 'Haziran', 7 => 'Temmuz', 8 => 'Ağustos',
            9 => 'Eylül', 10 => 'Ekim', 11 => 'Kasım', 12 => 'Aralık',
        ];

        return view('printers.readings.entry', compact('rows', 'printerItems', 'selectedDate', 'year', 'month', 'months', 'printers'));
    }

    /**
     * Toplu Sayaç Kaydetme (Tarih ve Günlük Hassasiyet Destekli)
     */
    public function storeBatch(Request $request, PrinterReadingService $service)
    {
        $this->authorizeWrite();

        $validated = $request->validate([
            'date' => 'nullable|date',
            'year' => 'nullable|integer|min:2020|max:2035',
            'month' => 'nullable|integer|min:1|max:12',
            'readings' => 'required|array',
            'readings.*' => 'nullable|integer|min:0',
            'initials' => 'nullable|array',
            'initials.*' => 'nullable|integer|min:0',
            'notes' => 'nullable|array',
            'notes.*' => 'nullable|string',
        ]);

        if (!empty($validated['date'])) {
            $selectedDate = Carbon::parse($validated['date'])->format('Y-m-d');
            $carbon = Carbon::parse($selectedDate);
            $year = (int)$carbon->year;
            $month = (int)$carbon->month;
        } else {
            $year = (int)($validated['year'] ?? date('Y'));
            $month = (int)($validated['month'] ?? date('n'));
            $cutDay = (int)\App\Models\PrinterSetting::get('cut_day', 23);
            $actualDay = min($cutDay, Carbon::create($year, $month, 1)->daysInMonth);
            $selectedDate = Carbon::create($year, $month, $actualDay)->format('Y-m-d');
            $carbon = Carbon::parse($selectedDate);
        }

        $readings = $validated['readings'];
        $initials = $validated['initials'] ?? [];
        $notes = $validated['notes'] ?? [];

        $savedCount = 0;
        $readAt = (clone $carbon)->setTime(23, 55, 0);

        foreach ($readings as $key => $val) {
            if ($val === null || $val === '') {
                continue;
            }

            // key formatı: {printer_id}_{counter_type}
            $parts = explode('_', $key);
            if (count($parts) !== 2) {
                continue;
            }

            $printerId = (int)$parts[0];
            $counterType = $parts[1];
            $note = !empty($notes[$key]) ? trim($notes[$key]) : null;

            // Eğer bu cihaz için geçmiş sayaç kaydı yoksa ve kullanıcı bir açılış/devir değeri girdiyse:
            $existingInitial = $service->getInitialCounterForDate($printerId, $counterType, $selectedDate);
            if ($existingInitial === null && isset($initials[$key]) && $initials[$key] !== '' && $initials[$key] !== null) {
                $initialVal = (int)$initials[$key];
                $initDate = (clone $carbon)->subDay();
                PrinterReading::updateOrCreate(
                    [
                        'printer_id' => $printerId,
                        'counter_type' => $counterType,
                        'read_date' => $initDate->format('Y-m-d'),
                    ],
                    [
                        'period_year' => (int)$initDate->year,
                        'period_month' => (int)$initDate->month,
                        'read_at' => (clone $initDate)->setTime(23, 50, 0),
                        'value' => $initialVal,
                        'source' => 'manual',
                        'entered_by' => auth()->id(),
                        'note' => 'Açılış / Kurulum Başlangıç Sayacı',
                    ]
                );
            }

            PrinterReading::updateOrCreate(
                [
                    'printer_id' => $printerId,
                    'counter_type' => $counterType,
                    'read_date' => $selectedDate,
                ],
                [
                    'period_year' => $year,
                    'period_month' => $month,
                    'read_at' => $readAt,
                    'value' => (int)$val,
                    'source' => 'manual',
                    'entered_by' => auth()->id(),
                    'note' => $note,
                ]
            );

            $savedCount++;
        }

        AuditService::log('printer.readings.batch', "{$selectedDate} tarihi ({$year}/{$month}) için {$savedCount} adet sayaç okuması kaydedildi.");

        return redirect()->route('printers.readings.entry', ['date' => $selectedDate])
            ->with('success', "{$selectedDate} tarihi için {$savedCount} sayaç değeri başarıyla kaydedildi.");
    }

    /**
     * Yıllık Matris Üzerinden Toplu Sayaç Girişi ve Düzenleme (AJAX & Form)
     */
    public function storeMatrixBatch(Request $request, PrinterReadingService $service)
    {
        $this->authorizeWrite();

        $validated = $request->validate([
            'year' => 'required|integer|min:2020|max:2035',
            'changes' => 'required|array',
            'changes.*.printer_id' => 'required|integer|exists:printers,id',
            'changes.*.counter_type' => 'required|in:bw,color',
            'changes.*.month' => 'required|integer|min:1|max:12',
            'changes.*.value' => 'nullable',
            'changes.*.initial_value' => 'nullable|integer|min:0',
            'changes.*.note' => 'nullable|string|max:255',
        ]);

        $year = (int)$validated['year'];
        $changes = $validated['changes'];
        $updatedCount = 0;
        $deletedCount = 0;

        \Illuminate\Support\Facades\DB::transaction(function () use ($year, $changes, $service, &$updatedCount, &$deletedCount) {
            foreach ($changes as $item) {
                $printerId = (int)$item['printer_id'];
                $counterType = $item['counter_type'];
                $month = (int)$item['month'];
                $valStr = isset($item['value']) && $item['value'] !== null ? trim((string)$item['value']) : '';
                $note = !empty($item['note']) ? trim((string)$item['note']) : null;

                $cutDay = (int)\App\Models\PrinterSetting::get('cut_day', 23);
                $actualDay = min($cutDay, Carbon::create($year, $month, 1)->daysInMonth);
                $readDate = Carbon::create($year, $month, $actualDay)->format('Y-m-d');
                $readAt = Carbon::create($year, $month, $actualDay, 23, 55, 0);

                // Eğer değer boş bırakılmışsa veya silinmek istenmişse:
                if ($valStr === '') {
                    $deleted = PrinterReading::where('printer_id', $printerId)
                        ->where('counter_type', $counterType)
                        ->where('read_date', $readDate)
                        ->delete();
                    if ($deleted) {
                        $deletedCount += $deleted;
                    }
                    continue;
                }

                $value = (int)$valStr;

                // Açılış / Kurulum Başlangıç Sayacı (İlk kez girilen cihazlar için)
                if (isset($item['initial_value']) && $item['initial_value'] !== '' && $item['initial_value'] !== null) {
                    $existingInitial = $service->getInitialCounterForDate($printerId, $counterType, $readDate);
                    if ($existingInitial === null) {
                        $initDate = Carbon::create($year, $month, 22)->format('Y-m-d');
                        PrinterReading::updateOrCreate(
                            [
                                'printer_id' => $printerId,
                                'counter_type' => $counterType,
                                'read_date' => $initDate,
                            ],
                            [
                                'period_year' => $year,
                                'period_month' => $month,
                                'read_at' => Carbon::create($year, $month, 22, 23, 50, 0),
                                'value' => (int)$item['initial_value'],
                                'source' => 'manual',
                                'entered_by' => auth()->id(),
                                'note' => 'Açılış / Kurulum Başlangıç Sayacı',
                            ]
                        );
                    }
                }

                PrinterReading::updateOrCreate(
                    [
                        'printer_id' => $printerId,
                        'counter_type' => $counterType,
                        'read_date' => $readDate,
                    ],
                    [
                        'period_year' => $year,
                        'period_month' => $month,
                        'read_at' => $readAt,
                        'value' => $value,
                        'source' => 'manual',
                        'entered_by' => auth()->id(),
                        'note' => $note,
                    ]
                );

                $updatedCount++;
            }

            AuditService::log('printer.readings.matrix_batch', "{$year} yılı matrisinden {$updatedCount} adet sayaç okuması güncellendi/kaydedildi, {$deletedCount} kayıt silindi.");
        });

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "{$year} yılı için {$updatedCount} adet sayaç değeri başarıyla kaydedildi.",
                'updated_count' => $updatedCount,
                'deleted_count' => $deletedCount,
            ]);
        }

        return redirect()->route('printers.reports.index', ['period_type' => 'yearly', 'year' => $year])
            ->with('success', "{$year} yılı için {$updatedCount} adet sayaç değeri başarıyla kaydedildi.");
    }

    /**
     * Eksik ve Hatalı Okuma Kuyruğu
     */
    public function queue(Request $request, PrinterReadingService $service)
    {
        $this->authorizeView();

        $year = (int)$request->get('year', date('Y'));

        $calculated = $service->getCalculatedReadings(null, $year);

        // Negatif farklar (sayaç geriye gitmiş)
        $negativeReadings = $calculated->where('is_negative', true)->values();

        // Eksik okuma içerenler (aradaki aylar atlanmış)
        $missingReadings = $calculated->where('has_missing_period', true)->values();

        // Bu ay henüz okunmamış aktif yazıcılar
        $currentMonth = (int)date('n');
        $currentYear = (int)date('Y');

        $activePrinters = Printer::with('model')->where('status', 'active')->get();
        $thisMonthReadings = PrinterReading::where('period_year', $currentYear)
            ->where('period_month', $currentMonth)
            ->get()
            ->keyBy(fn ($r) => "{$r->printer_id}_{$r->counter_type}");

        $unpolledPrinters = [];
        foreach ($activePrinters as $p) {
            $hasBw = isset($thisMonthReadings["{$p->id}_bw"]);
            $hasColor = $p->has_color ? isset($thisMonthReadings["{$p->id}_color"]) : true;

            if (!$hasBw || !$hasColor) {
                $unpolledPrinters[] = [
                    'printer' => $p,
                    'missing_bw' => !$hasBw,
                    'missing_color' => ($p->has_color && !$hasColor),
                ];
            }
        }

        $adjustments = PrinterCounterAdjustment::with('printer')->latest('effective_from')->get();

        return view('printers.readings.queue', compact(
            'negativeReadings',
            'missingReadings',
            'unpolledPrinters',
            'adjustments',
            'year',
            'currentMonth',
            'currentYear'
        ));
    }

    /**
     * Sayaç Düzeltme (Offset / Kart Değişimi) Kaydetme
     */
    public function storeAdjustment(Request $request)
    {
        $this->authorizeWrite();

        $validated = $request->validate([
            'printer_id' => 'required|exists:printers,id',
            'counter_type' => 'required|in:bw,color',
            'effective_from' => 'required|date',
            'reason' => 'required|string|max:255',
            'offset' => 'required|integer',
        ]);

        $adj = PrinterCounterAdjustment::create([
            'printer_id' => $validated['printer_id'],
            'counter_type' => $validated['counter_type'],
            'effective_from' => Carbon::parse($validated['effective_from']),
            'reason' => $validated['reason'],
            'offset' => (int)$validated['offset'],
        ]);

        AuditService::log('printer.adjustment.create', "Sayaç düzeltme tanımlandı: Yazıcı ID {$adj->printer_id}, Tip {$adj->counter_type}, Offset {$adj->offset}");

        return back()->with('success', 'Sayaç düzeltmesi başarıyla tanımlandı. Raporlar yeni offset değeriyle yeniden hesaplanacaktır.');
    }

    public function destroy(PrinterReading $reading)
    {
        $this->authorizeWrite();

        $info = "{$reading->printer->location} ({$reading->period_year}/{$reading->period_month} {$reading->counter_type}: {$reading->value})";
        $reading->delete();

        AuditService::log('printer.reading.delete', "Sayaç okuması silindi: {$info}");

        return back()->with('success', "Sayaç kaydı silindi ({$info}).");
    }
}
