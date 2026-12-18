<?php

namespace App\Services\Printer;

use App\Models\Printer;
use App\Models\PrinterPollLog;
use App\Models\PrinterReading;
use App\Models\PrinterSetting;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class PrinterPollingService
{
    public function __construct(
        protected CounterReaderInterface $reader
    ) {}

    /**
     * Tek bir yazıcıyı SNMP ile okur, poll log'unu kaydeder ve başarılıysa okumaları yazar.
     */
    public function pollPrinter(
        Printer $printer,
        ?int $year = null,
        ?int $month = null,
        bool $saveReadings = true
    ): CounterReadingResult {
        $year = $year ?: (int)date('Y');
        $month = $month ?: (int)date('n');

        // 1. Okuma işlemini yürüt
        $result = $this->reader->read($printer);

        // 2. Poll logunu her denemede veritabanına kaydet
        PrinterPollLog::create([
            'printer_id' => $printer->id,
            'polled_at' => now(),
            'success' => $result->success,
            'error_message' => $result->errorMessage,
            'duration_ms' => $result->durationMs,
        ]);

        // 3. Okuma başarılıysa ve kayıt istendiyse printer_readings tablosuna işle
        if ($result->success && $saveReadings && $result->bwCounter !== null) {
            $readAt = now();

            $readDate = $readAt->toDateString();

            // Siyah-Beyaz
            PrinterReading::updateOrCreate(
                [
                    'printer_id' => $printer->id,
                    'counter_type' => 'bw',
                    'read_date' => $readDate,
                ],
                [
                    'period_year' => $year,
                    'period_month' => $month,
                    'read_at' => $readAt,
                    'value' => $result->bwCounter,
                    'source' => 'snmp',
                    'note' => 'Otomatik SNMP okuması',
                ]
            );

            // Renkli (Cihaz renkliyse)
            if ($printer->has_color && $result->colorCounter !== null) {
                PrinterReading::updateOrCreate(
                    [
                        'printer_id' => $printer->id,
                        'counter_type' => 'color',
                        'read_date' => $readDate,
                    ],
                    [
                        'period_year' => $year,
                        'period_month' => $month,
                        'read_at' => $readAt,
                        'value' => $result->colorCounter,
                        'source' => 'snmp',
                        'note' => 'Otomatik SNMP okuması',
                    ]
                );
            }
        }

        return $result;
    }

    /**
     * Tüm aktif ve IP tanımlı yazıcıları topluca okur.
     */
    public function pollAllActive(?int $year = null, ?int $month = null, bool $force = false): array
    {
        $year = $year ?: (int)date('Y');
        $month = $month ?: (int)date('n');

        $printers = Printer::with('model')
            ->where('status', 'active')
            ->whereNotNull('ip_address')
            ->where('ip_address', '!=', '')
            ->orderBy('location')
            ->get();

        $summary = [
            'total' => $printers->count(),
            'success' => 0,
            'failed' => 0,
            'skipped' => 0,
            'details' => [],
        ];

        foreach ($printers as $printer) {
            // Eğer daha önce bu ay için başarıyla okunmuşsa ve force değilse atla
            if (!$force) {
                $hasBw = PrinterReading::where('printer_id', $printer->id)
                    ->where('counter_type', 'bw')
                    ->where('period_year', $year)
                    ->where('period_month', $month)
                    ->exists();

                $hasColor = $printer->has_color ? PrinterReading::where('printer_id', $printer->id)
                    ->where('counter_type', 'color')
                    ->where('period_year', $year)
                    ->where('period_month', $month)
                    ->exists() : true;

                if ($hasBw && $hasColor) {
                    $summary['skipped']++;
                    $summary['details'][] = [
                        'printer' => $printer,
                        'status' => 'skipped',
                        'message' => 'Bu dönem için zaten okuma mevcut.',
                    ];
                    continue;
                }
            }

            $result = $this->pollPrinter($printer, $year, $month);

            if ($result->success) {
                $summary['success']++;
            } else {
                $summary['failed']++;
            }

            $summary['details'][] = [
                'printer' => $printer,
                'status' => $result->success ? 'success' : 'failed',
                'result' => $result,
            ];
        }

        return $summary;
    }
}
