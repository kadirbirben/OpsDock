<?php

namespace App\Console\Commands;

use App\Models\SystemSetting;
use App\Services\Ifs\IfsSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SyncIfsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ifs:sync 
                            {--type=all : Senkronizasyon tipi (all, personnel, equipment, custody, offboarding)}
                            {--limit=0 : Çekilecek maksimum kayıt sayısı (0 = Tümü)}
                            {--test : Yalnızca bağlantıyı test eder}
                            {--direct : IIS üzerinden değil doğrudan bu CLI sürecinde çalıştır}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'IFS ERP sisteminden personel ve donanım/envanter verilerini senkronize eder.';

    /**
     * Execute the console command.
     */
    public function handle(IfsSyncService $syncService): int
    {
        $this->info('==================================================');
        $this->info('   OpsDock &bull; IFS ERP Canlı Senkronizasyon Motoru');
        $this->info('==================================================');

        // Varsayılan olarak tüm zamanlanmış IFS çağrılarını tek Windows kimliği (IIS AppPool)
        // üzerinden yürütmek için yerel IIS API ucunu tetikle. Bu sayede IFS tekli oturum çakışması oluşmaz.
        if (!$this->option('direct')) {
            return $this->delegateToWebWorker();
        }

        if ($this->option('test')) {
            $this->info('IFS bağlantısı test ediliyor...');
            $res = $syncService->testConnection();
            if ($res['success'] ?? false) {
                $this->info('✅ ' . ($res['message'] ?? 'Bağlantı başarılı!'));
                return Command::SUCCESS;
            }

            $this->error('❌ Bağlantı başarısız: ' . ($res['error'] ?? 'Bilinmeyen hata'));
            return Command::FAILURE;
        }

        $type  = strtolower((string) $this->option('type'));
        $limit = (int) $this->option('limit');

        // 1. Personnel Sync
        if (in_array($type, ['all', 'personnel'])) {
            $this->info("\n--- 1. Personel Eşitleme (PERSON_INFO -> USERS) ---");
            $this->info("IFS personelleri çekiliyor...");
            
            // Aktif tüm personelleri tara (Sadece user_id olan 204 kişiyle sınırlama yapma)
            $pRes = $syncService->syncPersonnel($limit, true, false);

            if ($pRes['success']) {
                $this->info("✅ Personel Eşitleme Tamamlandı:");
                $this->line("   - Çekilen Personel : {$pRes['total_fetched']}");
                $this->line("   - Eşleşen Kullanıcı: {$pRes['matched']}");
                $this->line("   - Sicil/ID İşlenen : {$pRes['ids_linked']}");

                if (!empty($pRes['offboarding_alerts'])) {
                    $this->warn("⚠️ İlişik Kesme Alarmları (Ayrılmış ama zimmeti olanlar): " . count($pRes['offboarding_alerts']));
                    foreach ($pRes['offboarding_alerts'] as $alert) {
                        $this->warn("   * {$alert['name']} (Sicil: {$alert['person_id']}) - Zimmetteki Cihaz: {$alert['total_holdings']}");
                    }
                }
            } else {
                $this->error("❌ Personel çekme hatası: " . ($pRes['error'] ?? 'Hata'));
            }
        }

        // 2. Equipment Sync
        if (in_array($type, ['all', 'equipment'])) {
            $this->info("\n--- 2. IT Donanım Eşitleme (EQUIPMENT_OBJECT [900-916] -> ASSETS) ---");
            $this->info("IFS IT donanımları (900-916) çekiliyor...");
            $eRes = $syncService->syncEquipment($limit);

            if ($eRes['success']) {
                $this->info("✅ Donanım Eşitleme Tamamlandı:");
                $this->line("   - Çekilen IT Cihazı  : {$eRes['total_fetched']}");
                $this->line("   - IT Envanter Eklenen: {$eRes['assets_created']}");
                $this->line("   - IT Envanter Güncel : {$eRes['assets_updated']}");
            } else {
                $this->error("❌ Donanım çekme hatası: " . ($eRes['error'] ?? 'Hata'));
            }
        }

        // 3. Custody Sync (asyst_zimmet -> ZİMMETLER & ASSET ASSIGNMENT)
        if (in_array($type, ['all', 'custody'])) {
            $this->info("\n--- 3. IFS Gerçek Zimmet Eşitleme (ASYST_ZIMMET -> ZİMMETLER & ATAMALAR) ---");
            $this->info("IFS zimmet kayıtları çekiliyor...");
            $cRes = $syncService->syncCustody($limit);

            if ($cRes['success']) {
                $this->info("✅ Zimmet Eşitleme Tamamlandı:");
                $this->line("   - Çekilen Zimmet Kaydı : {$cRes['total_fetched']}");
                $this->line("   - Aktif Zimmet         : {$cRes['active_custody']}");
                $this->line("   - İade Alınan / Eski   : {$cRes['returned_custody']}");
                $this->line("   - Personele Atanan IT  : {$cRes['assets_assigned']}");
                $this->line("   - Eşleşen Kullanıcı    : {$cRes['users_matched']}");
            } else {
                $this->error("❌ Zimmet çekme hatası: " . ($cRes['error'] ?? 'Hata'));
            }
        }

        // 4. Offboarding Alerts
        if (in_array($type, ['all', 'offboarding'])) {
            $this->info("\n--- 4. İlişik Kesme & Zimmet Güvenlik Taraması (Offboarding) ---");
            $alerts = $syncService->getOffboardingAlerts();
            if (empty($alerts)) {
                $this->info("✅ Harika! İşten ayrılmış olup üzerinde iade edilmemiş zimmet bulunan personel yok.");
            } else {
                $this->warn("⚠️ DİKKAT: İşten ayrılmış fakat üzerinde aktif zimmet bulunan " . count($alerts) . " personel tespit edildi!");
                foreach ($alerts as $item) {
                    $u = $item['user'];
                    $this->line("   * [{$u->employee_no}] {$u->full_name} ({$u->department?->name}) - Zimmet Adedi: {$item['total']}");
                }
            }
        }

        $this->info("\n==================================================");
        $this->info("   Senkronizasyon işlemi başarıyla tamamlandı.");
        $this->info("==================================================");

        return Command::SUCCESS;
    }

    /**
     * IFS çağrısını tek Windows kimliği (IIS AppPool) üzerinden yürütmek için
     * yerel web sunucusundaki token korumalı iç API ucunu tetikler.
     */
    protected function delegateToWebWorker(): int
    {
        $token = trim((string) SystemSetting::get('ifs_api_token', ''));
        if ($token === '') {
            $this->error('❌ ifs_api_token ayarı bulunamadı. Doğrudan çalıştırmak için --direct kullanın.');
            return Command::FAILURE;
        }

        $baseUrl = rtrim((string) config('app.url', 'http://127.0.0.1:8000'), '/');
        $url     = $baseUrl . '/api/v1/ifs/trigger-live-sync';
        $payload = [
            'type'  => strtolower((string) $this->option('type')),
            'limit' => (int) $this->option('limit'),
            'test'  => (bool) $this->option('test'),
        ];

        $this->info("IFS senkronizasyonu IIS tek-kanal motoru üzerinden tetikleniyor ({$payload['type']})...");

        try {
            $response = Http::withToken($token)
                ->withOptions(['proxy' => ''])
                ->acceptJson()
                ->timeout(300)
                ->post($url, $payload);

            $data = $response->json();

            if ($response->successful() && ($data['success'] ?? false)) {
                $this->info('✅ IIS üzerinden IFS senkronizasyonu başarıyla tamamlandı.');
                if (!empty($data['results'])) {
                    foreach ($data['results'] as $key => $res) {
                        $fetched = $res['total_fetched'] ?? ($res['count'] ?? 0);
                        $this->line("   - {$key}: başarılı (işlenen: {$fetched})");
                    }
                }
                return Command::SUCCESS;
            }

            $err = $data['error'] ?? json_encode($data['results'] ?? $response->body(), JSON_UNESCAPED_UNICODE);
            $this->error("❌ IIS IFS senkronizasyon hatası (HTTP {$response->status()}): {$err}");
            Log::error("ifs:sync IIS delegation failed (HTTP {$response->status()}): {$err}");
            return Command::FAILURE;
        } catch (\Throwable $e) {
            $this->error('❌ IIS API ucuna bağlanılamadı: ' . $e->getMessage());
            Log::error('ifs:sync IIS delegation exception: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
