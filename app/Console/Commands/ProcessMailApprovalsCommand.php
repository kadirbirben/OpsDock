<?php

namespace App\Console\Commands;

use App\Services\MailListenerService;
use Illuminate\Console\Command;

class ProcessMailApprovalsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'opsdock:process-mail-approvals {--daemon : Run as continuous background listener daemon} {--interval=20 : Interval in seconds when running as daemon}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Microsoft 365 gelen kutusunu tarayarak e-posta ile yanıtlanan yönetici onaylarını işler.';

    /**
     * Execute the console command.
     */
    public function handle(MailListenerService $listener)
    {
        $isDaemon = $this->option('daemon');
        $interval = max(5, (int)$this->option('interval'));

        $this->info('🚀 OpsDock E-Posta Onay Dinleyici Başlatıldı.');

        if (!$isDaemon) {
            $this->info('Tek seferlik gelen kutusu taraması yapılıyor...');
            $res = $listener->processInboxApprovals();
            $this->info("Tarama tamamlandı: {$res['total_checked']} kontrol edildi, {$res['approved']} onaylandı, {$res['rejected']} reddedildi, {$res['ignored']} yok sayıldı.");
            return Command::SUCCESS;
        }

        $this->info("Sürekli dinleme modu aktif (Her {$interval} saniyede bir kontrol ediliyor). Durdurmak için Ctrl+C.");

        while (true) {
            try {
                $res = $listener->processInboxApprovals();
                if ($res['approved'] > 0 || $res['rejected'] > 0) {
                    $this->info("[" . date('H:i:s') . "] İşlem Gerçekleşti: {$res['approved']} Onaylandı, {$res['rejected']} Reddedildi.");
                }
            } catch (\Throwable $e) {
                $this->error("[" . date('H:i:s') . "] Hata: " . $e->getMessage());
            }

            sleep($interval);
        }

        return Command::SUCCESS;
    }
}
