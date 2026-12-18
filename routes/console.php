<?php

use App\Services\LdapService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('ldap:sync-users', function (LdapService $ldapService) {
    $this->info('Active Directory kullanıcı senkronizasyonu başlatılıyor...');
    
    $result = $ldapService->syncAllUsers();
    
    if ($result['status']) {
        $this->info("✅ " . $result['message']);
        Log::info("Otomatik LDAP Senkronizasyonu: " . $result['message']);
    } else {
        $this->error("❌ " . $result['message']);
        Log::error("Otomatik LDAP Senkronizasyonu Hatası: " . $result['message']);
    }
})->purpose('Active Directory kullanıcılarını ve departmanları senkronize eder.');

// Zamanlayıcı tanımı (Her 15 dakikada bir çalışır)
Schedule::command('ldap:sync-users')->everyFifteenMinutes();

// 📬 E-Posta Onay Dinleyici (Her dakika kontrol eder)
Schedule::command('opsdock:process-mail-approvals')->everyMinute();

// ⚡ Arka Plan E-Posta Kuyruk İşleyicisi (Her dakika bekleyen mailleri arka planda gönderir)
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=50')->everyMinute()->withoutOverlapping();

// Demo Simülasyon Verilerini Tek Komutla Sıfırla
Artisan::command('demo:reset', function () {
    if (!filter_var(env('DEMO_MODE', false), FILTER_VALIDATE_BOOLEAN)) {
        $this->error('demo:reset komutu yalnızca DEMO_MODE=true iken çalıştırılabilir.');
        return 1;
    }
    $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
    $this->info('OpsDock demo simülasyon verileri başarıyla sıfırlandı.');
})->purpose('Demo simülasyon veritabanını sıfırlar ve örnek verileri yeniden yükler.');
Artisan::command('audit:prune', function () {
    $days = 180;
    $count = \App\Models\AuditLog::where('created_at', '<', now()->subDays($days))->delete();
    $this->info("✅ {$count} adet {$days} günden eski denetim kaydı temizlendi.");
})->purpose('180 günden eski denetim kayıtlarını otomatik temizler.');

Schedule::command('audit:prune')->daily();

// 💾 Otomatik Günlük Veritabanı Yedekleme (Gece 02:00)
Artisan::command('opsdock:backup-database', function () {
    $backupDir = storage_path('app/backups');
    if (!\Illuminate\Support\Facades\File::exists($backupDir)) {
        \Illuminate\Support\Facades\File::makeDirectory($backupDir, 0755, true);
    }

    $timestamp = now()->format('Y-m-d_H-i-s');

    if (\Illuminate\Support\Facades\DB::getDriverName() === 'pgsql') {
        $backupFile = "{$backupDir}/opsdock_backup_{$timestamp}.sql";
        $controller = app(\App\Http\Controllers\BackupController::class);
        if ($controller->createPostgresDump($backupFile)) {
            $sizeMb = round(filesize($backupFile) / (1024 * 1024), 2);
            $this->info("✅ Günlük PostgreSQL veritabanı yedeği alındı: opsdock_backup_{$timestamp}.sql ({$sizeMb} MB)");
            \Illuminate\Support\Facades\Log::info("Otomatik PostgreSQL Yedeği: opsdock_backup_{$timestamp}.sql ({$sizeMb} MB)");
        } else {
            $this->error("❌ PostgreSQL veritabanı yedeği oluşturulamadı.");
            \Illuminate\Support\Facades\Log::error("Otomatik PostgreSQL Yedeği Hatası.");
            return;
        }
    } else {
        $dbPath = config('database.connections.sqlite.database');
        if (!file_exists($dbPath)) {
            $this->error("❌ Veritabanı dosyası bulunamadı: {$dbPath}");
            return;
        }
        $backupFile = "{$backupDir}/opsdock_backup_{$timestamp}.sqlite";
        if (copy($dbPath, $backupFile)) {
            $sizeMb = round(filesize($backupFile) / (1024 * 1024), 2);
            $this->info("✅ Günlük veritabanı yedeği alındı: opsdock_backup_{$timestamp}.sqlite ({$sizeMb} MB)");
            \Illuminate\Support\Facades\Log::info("Otomatik Veritabanı Yedeği: opsdock_backup_{$timestamp}.sqlite ({$sizeMb} MB)");
        } else {
            $this->error("❌ Veritabanı yedeği kopyalanamadı.");
            \Illuminate\Support\Facades\Log::error("Otomatik Veritabanı Yedeği Hatası: Dosya kopyalanamadı.");
            return;
        }
    }

    // 30 günden eski yedekleri temizle
    $files = \Illuminate\Support\Facades\File::files($backupDir);
    $deleted = 0;
    foreach ($files as $f) {
        if (in_array(strtolower($f->getExtension()), ['sqlite', 'sql']) && $f->getMTime() < now()->subDays(30)->timestamp) {
            @unlink($f->getRealPath());
            $deleted++;
        }
    }
    if ($deleted > 0) {
        $this->info("🧹 {$deleted} adet 30 günden eski yedek dosyası temizlendi.");
    }
})->purpose('Veritabanını (PostgreSQL / SQLite) günlük olarak otomatik yedekler ve 30 günden eski yedekleri siler.');

Schedule::command('opsdock:backup-database')->dailyAt('02:00');

// 🖨️ Yazıcı Sayaç Takip: Her ayın kesim gününde otomatik SNMP anket
Schedule::command('printers:poll')
    ->dailyAt('23:55')
    ->when(function () {
        if (\App\Models\PrinterSetting::get('enable_auto_poll', '1') != '1') {
            return false;
        }
        $cutDay = (int)\App\Models\PrinterSetting::get('cut_day', 23);
        return (int)date('j') === $cutDay;
    });

// 🔄 Kesim gününde kapalı olan yazıcılar için belirlenen gün boyunca saatlik yeniden deneme
Schedule::command('printers:poll')
    ->hourly()
    ->when(function () {
        if (\App\Models\PrinterSetting::get('enable_auto_poll', '1') != '1') {
            return false;
        }
        $day = (int)date('j');
        $cutDay = (int)\App\Models\PrinterSetting::get('cut_day', 23);
        $retryDays = (int)\App\Models\PrinterSetting::get('retry_days', 3);
        return $day > $cutDay && $day <= ($cutDay + $retryDays);
    });

// 📊 Belirlenen rapor gün ve saatinde yönetime Excel ekli aylık rapor maili
Schedule::command('printers:send-monthly-report')
    ->dailyAt('09:00')
    ->when(function () {
        if (\App\Models\PrinterSetting::get('enable_monthly_report_mail', '0') != '1') {
            return false;
        }
        $cutDay = (int)\App\Models\PrinterSetting::get('cut_day', 23);
        $mailDay = (int)\App\Models\PrinterSetting::get('mail_report_day', $cutDay + 1);
        return (int)date('j') === $mailDay;
    });

// 🔄 IFS ERP Zimmet Senkronizasyonu (Her 15 dakikada bir otomatik)
Schedule::command('ifs:sync --type=custody')->everyFifteenMinutes()->withoutOverlapping();

// 💻 IFS ERP Genel Envanter ve Personel Eşitleme (Günde 2 kez: 08:30 ve 13:30)
Schedule::command('ifs:sync --type=all')->dailyAt('08:30')->withoutOverlapping();
Schedule::command('ifs:sync --type=all')->dailyAt('13:30')->withoutOverlapping();

// 📡 Zabbix Canlı Durum Senkronizasyonu (Tersane Planı — Her 5 dakikada bir otomatik)
Artisan::command('zabbix:sync-shipyard', function (\App\Services\ZabbixService $zabbix) {
    $settings = $zabbix->getSettings();
    if (!$settings['enabled'] || $settings['url'] === '') {
        $this->info('Zabbix entegrasyonu pasif veya URL tanımlı değil, atlandı.');
        return;
    }

    $res = $zabbix->syncStatuses();
    if ($res['success'] ?? false) {
        $msg = "Zabbix Tersane Planı senkronizasyonu tamamlandı: {$res['matched']} cihaz eşleşti ({$res['online']} Online, {$res['offline']} Offline).";
        $this->info("✅ {$msg}");
        Log::info($msg);
    } else {
        $err = $res['error'] ?? 'Bilinmeyen hata';
        $this->error("❌ Zabbix senkronizasyon hatası: {$err}");
        Log::warning("Zabbix Tersane Planı senkronizasyon hatası: {$err}");
    }
})->purpose('Tersane Planı kamera ve altyapı cihazlarının Zabbix canlı durumlarını eşitler.');

Schedule::command('zabbix:sync-shipyard')->everyFiveMinutes()->withoutOverlapping();




