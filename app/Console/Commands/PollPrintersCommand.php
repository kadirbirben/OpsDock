<?php

namespace App\Console\Commands;

use App\Models\Printer;
use App\Services\Printer\PrinterPollingService;
use Illuminate\Console\Command;

class PollPrintersCommand extends Command
{
    protected $signature = 'printers:poll 
                            {--printer= : Belirli bir yazıcı ID\'sini oku} 
                            {--force : Bu ay daha önce okunmuş olsa bile tekrar oku} 
                            {--year= : Dönem yılı} 
                            {--month= : Dönem ayı}';

    protected $description = 'Aktif yazıcıların toplam sayaçlarını SNMP ile okur ve sisteme kaydeder.';

    public function handle(PrinterPollingService $pollingService): int
    {
        $printerId = $this->option('printer');
        $force = (bool)$this->option('force');
        $year = $this->option('year') ? (int)$this->option('year') : (int)date('Y');
        $month = $this->option('month') ? (int)$this->option('month') : (int)date('n');

        $this->info("Yazıcı SNMP anket süreci başlatılıyor (Dönem: {$month}/{$year})...");

        if ($printerId) {
            $printer = Printer::with('model')->find($printerId);
            if (!$printer) {
                $this->error("ID {$printerId} olan yazıcı bulunamadı.");
                return 1;
            }

            $this->info("Okunuyor: {$printer->location} ({$printer->ip_address})...");
            $result = $pollingService->pollPrinter($printer, $year, $month);

            if ($result->success) {
                $this->info("✔ Başarılı! Seri: {$result->serial} | S/B: {$result->bwCounter} | Renkli: " . ($result->colorCounter ?? '-') . " ({$result->durationMs}ms)");
                return 0;
            } else {
                $this->error("❌ Hata: {$result->errorMessage} ({$result->durationMs}ms)");
                return 1;
            }
        }

        $summary = $pollingService->pollAllActive($year, $month, $force);

        $tableData = [];
        foreach ($summary['details'] as $item) {
            $p = $item['printer'];
            $res = $item['result'] ?? null;
            $status = $item['status'];

            $statusText = match ($status) {
                'success' => '✔ Başarılı',
                'failed' => '❌ Hata',
                'skipped' => '⏩ Atlandı',
            };

            $tableData[] = [
                $p->location,
                $p->model?->name ?? '-',
                $p->serial_no,
                $p->ip_address ?? 'Tanımsız',
                $res && $res->bwCounter ? number_format($res->bwCounter, 0, ',', '.') : '-',
                $res && $res->colorCounter ? number_format($res->colorCounter, 0, ',', '.') : '-',
                $res ? $res->durationMs . 'ms' : '-',
                $statusText,
                $res && $res->errorMessage ? substr($res->errorMessage, 0, 40) . '...' : ($item['message'] ?? '-'),
            ];
        }

        $this->table(
            ['Konum', 'Model', 'Seri No', 'IP', 'S/B Sayaç', 'Renkli Sayaç', 'Süre', 'Durum', 'Not / Hata'],
            $tableData
        );

        $this->info("Tamamlandı: Toplam: {$summary['total']} | Başarılı: {$summary['success']} | Hata: {$summary['failed']} | Atlanan: {$summary['skipped']}");

        return $summary['failed'] > 0 ? 1 : 0;
    }
}
