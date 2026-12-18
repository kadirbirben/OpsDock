<?php

namespace App\Console\Commands;

use App\Models\Printer;
use App\Models\PrinterModel;
use App\Models\PrinterReading;
use App\Services\PrinterReadingService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ImportPrinterExcelCommand extends Command
{
    protected $signature = 'printers:import-excel {--file= : Excel dosyasının yolu}';
    protected $description = 'SAMPLE_Sayac_Takip_2026.xlsx dosyasından sayaç geçmişini (Haziran–Eylül 2026) idempotent içe aktarır.';

    public function handle(PrinterReadingService $service): int
    {
        $filePath = $this->option('file') ?: 'storage/app/sample_printers.xlsx';

        if (!file_exists($filePath)) {
            $this->error("Excel dosyası bulunamadı: {$filePath}");
            return 1;
        }

        $this->info("Excel dosyası okunuyor: {$filePath}");

        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getSheetByName('Sayaç Girişi');

        if (!$sheet) {
            $this->error("'Sayaç Girişi' sayfası bulunamadı!");
            return 1;
        }

        // Bilinen kira ve IP eşleştirmeleri
        $deviceMetadata = [
            'H563253836' => ['rent' => 68.00, 'currency' => 'EUR', 'ip' => '192.0.2.10', 'notes' => 'Zemin Kat; Kira 68€'],
            'H563253838' => ['rent' => 68.00, 'currency' => 'EUR', 'ip' => '192.0.2.10', 'notes' => 'Muhasebe; Kira 68€'],
            'H563152629' => ['rent' => 68.00, 'currency' => 'EUR', 'ip' => '192.0.2.10', 'notes' => 'İdari Bina 1. Kat; Kira 68€'],
            'R428501564' => ['rent' => 30.00, 'currency' => 'EUR', 'ip' => '192.0.2.10', 'notes' => 'Plan Keşif; Kira 30€, ikinci el cihaz'],
            'H7R3905149' => ['rent' => null,  'currency' => 'EUR', 'ip' => '192.0.2.10', 'notes' => 'İdari Bina 2. Kat'],
            'H563253901' => ['rent' => null,  'currency' => 'EUR', 'ip' => '192.0.2.10', 'notes' => 'Sosyal Bina 2. Kat'],
            'R4W2836920' => ['rent' => 60.00, 'currency' => 'EUR', 'ip' => null,          'notes' => 'Depo Giriş; Kira 60€'],
            '1FV5X32733' => ['rent' => null,  'currency' => 'EUR', 'ip' => null,          'notes' => 'Planlama'],
        ];

        $highestRow = $sheet->getHighestRow();
        $importedCount = 0;

        for ($r = 5; $r <= $highestRow; $r++) {
            $location = trim((string)$sheet->getCell("A{$r}")->getValue());
            $modelName = trim((string)$sheet->getCell("B{$r}")->getValue());
            $serialNo = trim((string)$sheet->getCell("C{$r}")->getValue());
            $typeRaw = trim((string)$sheet->getCell("D{$r}")->getValue());
            $monthNo = (int)$sheet->getCell("E{$r}")->getValue();
            $ilkNum = $sheet->getCell("H{$r}")->getValue();
            $sonNum = $sheet->getCell("I{$r}")->getValue();

            if (!$serialNo || !$typeRaw || !$monthNo) {
                continue;
            }

            // Sayaç tipi: SB -> bw, Renkli -> color
            $counterType = (strcasecmp($typeRaw, 'Renkli') === 0 || strcasecmp($typeRaw, 'Color') === 0) ? 'color' : 'bw';

            // 1. Model kaydı
            $hasColor = in_array($counterType, ['color']) || in_array($modelName, ['2554Ci', 'MA-3500CİX', 'MZ 2501 Ci']);
            $model = PrinterModel::firstOrCreate(
                ['name' => $modelName],
                [
                    'manufacturer' => 'Kyocera',
                    'oid_serial' => '1.3.6.1.2.1.43.5.1.1.17.1',
                    'oid_total_bw' => '1.3.6.1.4.1.1347.43.10.1.1.12.1.1',
                    'oid_total_color' => $hasColor ? '1.3.6.1.4.1.1347.42.3.1.2.1.1.1.3' : null,
                ]
            );

            // 2. Yazıcı kaydı
            $meta = $deviceMetadata[$serialNo] ?? [];
            $printer = Printer::firstOrCreate(
                ['serial_no' => $serialNo],
                [
                    'location' => $location,
                    'model_id' => $model->id,
                    'ip_address' => $meta['ip'] ?? null,
                    'snmp_version' => 'v2c',
                    'snmp_community' => 'public',
                    'has_color' => $hasColor,
                    'status' => 'active',
                    'monthly_rent' => $meta['rent'] ?? null,
                    'rent_currency' => $meta['currency'] ?? 'EUR',
                    'notes' => $meta['notes'] ?? null,
                    'installed_at' => Carbon::create(2026, 1, 1, 0, 0, 0),
                ]
            );

            // Güncelleme gerekirse (örn IP veya model)
            if (!empty($meta['ip']) && empty($printer->ip_address)) {
                $printer->update(['ip_address' => $meta['ip']]);
            }
            if ($counterType === 'color' && !$printer->has_color) {
                $printer->update(['has_color' => true]);
            }

            // 3. Okuma kayıtları (Mayıs Açılış & Haziran–Eylül okumaları)
            // Haziran satırındaki İlk Numaratör -> Mayıs dönemi okuması olarak kaydedilir (23 Mayıs 2026)
            if ($monthNo === 6 && $ilkNum !== null && is_numeric($ilkNum)) {
                PrinterReading::updateOrCreate(
                    [
                        'printer_id' => $printer->id,
                        'counter_type' => $counterType,
                        'period_year' => 2026,
                        'period_month' => 5,
                    ],
                    [
                        'read_at' => Carbon::create(2026, 5, 23, 23, 55, 0),
                        'value' => (int)$ilkNum,
                        'source' => 'import',
                        'note' => 'Haziran açılış sayacı (Mayıs kapanış olarak içe aktarıldı)',
                    ]
                );
                $importedCount++;
            }

            // Haziran–Eylül (6, 7, 8, 9) Son Numaratör okumaları
            if (in_array($monthNo, [6, 7, 8, 9]) && $sonNum !== null && is_numeric($sonNum)) {
                PrinterReading::updateOrCreate(
                    [
                        'printer_id' => $printer->id,
                        'counter_type' => $counterType,
                        'period_year' => 2026,
                        'period_month' => $monthNo,
                    ],
                    [
                        'read_at' => Carbon::create(2026, $monthNo, 23, 23, 55, 0),
                        'value' => (int)$sonNum,
                        'source' => 'import',
                        'note' => '2026 Excel içe aktarım',
                    ]
                );
                $importedCount++;
            }
        }

        $this->info("Toplam {$importedCount} adet okuma kaydı başarıyla işlendi.");

        // 4. Doğrulama (Haziran–Eylül toplam kopya kontrolü)
        $this->info("Hesaplama ve doğrulama yapılıyor...");

        $calculated = $service->getCalculatedReadings(null, 2026);
        $periodReadings = $calculated->whereIn('period_month', [6, 7, 8, 9]);

        $bwTotal = $periodReadings->where('counter_type', 'bw')->sum('copies');
        $colorTotal = $periodReadings->where('counter_type', 'color')->sum('copies');
        $grandTotal = $bwTotal + $colorTotal;

        $this->table(
            ['Metrik', 'Beklenen Değer', 'Hesaplanan Değer', 'Durum'],
            [
                ['S/B Kopya Toplamı', '61.436', number_format($bwTotal, 0, ',', '.'), $bwTotal === 61436 ? '✔ BAŞARILI' : '❌ UYUMSUZ'],
                ['Renkli Kopya Toplamı', '34.820', number_format($colorTotal, 0, ',', '.'), $colorTotal === 34820 ? '✔ BAŞARILI' : '❌ UYUMSUZ'],
                ['Genel Toplam Kopya', '96.256', number_format($grandTotal, 0, ',', '.'), $grandTotal === 96256 ? '✔ BAŞARILI' : '❌ UYUMSUZ'],
            ]
        );

        if ($grandTotal === 96256) {
            $this->info("TÜM HESAPLAMALAR VE VERİ DOĞRULAMASI %100 BAŞARILI!");
            return 0;
        } else {
            $this->error("Kopya sayıları hedefle uyuşmuyor!");
            return 1;
        }
    }
}
