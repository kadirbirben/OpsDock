<?php

namespace App\Console\Commands;

use App\Mail\MonthlyPrinterReportMail;
use App\Models\PrinterSetting;
use App\Services\Printer\PrinterReportExcelService;
use App\Services\PrinterReadingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class SendMonthlyPrinterReportCommand extends Command
{
    protected $signature = 'printers:send-monthly-report
                            {--year= : Rapor yılı (varsayılan: bu yıl)}
                            {--month= : Rapor ayı (varsayılan: bu ay)}
                            {--to= : Belirli bir e-posta adresine gönder (virgülle birden fazla verilebilir)}
                            {--force : Ayarlarda otomatik mail kapalı olsa bile zorla gönder}';

    protected $description = 'Aylık yazıcı sayaç ve kopya raporunu yönetime ve yetkililere Excel ekli e-posta ile iletir.';

    public function handle(
        PrinterReadingService $readingService,
        PrinterReportExcelService $excelService
    ): int {
        $year = $this->option('year') ? (int)$this->option('year') : (int)date('Y');
        $month = $this->option('month') ? (int)$this->option('month') : (int)date('n');
        $force = (bool)$this->option('force');
        $customTo = $this->option('to');

        // Ayar kontrolü
        $enabled = (bool)PrinterSetting::get('enable_monthly_report_mail', false);
        if (!$enabled && !$force && empty($customTo)) {
            $this->info("Otomatik rapor mail gönderimi ayarlarda devre dışı bırakılmış. Gönderilmedi (--force ile zorlayabilirsiniz).");
            return 0;
        }

        // Alıcıları belirle
        $recipientsStr = $customTo ?: PrinterSetting::get('report_recipients', '');
        $recipients = array_filter(array_map('trim', explode(',', $recipientsStr)));

        if (empty($recipients)) {
            $this->warn("Tanımlı rapor alıcısı (e-posta) bulunamadı. Ayarlardan 'report_recipients' alanını doldurunuz.");
            return 1;
        }

        $this->info("Rapor verisi derleniyor ({$month}/{$year})...");
        $report = $readingService->getYearlySummaryMatrix($year);
        $readings = $readingService->getCalculatedReadings(null, $year);

        // Excel Çalışma Kitabını Oluştur
        $this->info("Excel raporu üretiliyor...");
        $spreadsheet = $excelService->buildYearlySpreadsheet($year, $report, $readings);
        $writer = new Xlsx($spreadsheet);

        ob_start();
        $writer->save('php://output');
        $excelBinary = ob_get_clean();

        $excelFilename = "OpsDock_Sayac_Raporu_{$year}_{$month}.xlsx";

        $mailable = new MonthlyPrinterReportMail(
            year: $year,
            month: $month,
            report: $report,
            excelBinary: $excelBinary,
            excelFilename: $excelFilename
        );

        $this->info("E-posta gönderiliyor: " . implode(', ', $recipients));

        try {
            Mail::to($recipients)->send($mailable);
            $this->info("✔ Aylık sayaç raporu başarıyla gönderildi!");
            Log::info("Aylık yazıcı sayaç raporu mail ile iletildi", [
                'year' => $year,
                'month' => $month,
                'recipients' => $recipients,
            ]);
            return 0;
        } catch (\Throwable $e) {
            $this->error("❌ E-posta gönderiminde hata: " . $e->getMessage());
            Log::error("Aylık yazıcı sayaç raporu mail gönderim hatası", [
                'error' => $e->getMessage(),
                'year' => $year,
                'month' => $month,
            ]);
            return 1;
        }
    }
}
