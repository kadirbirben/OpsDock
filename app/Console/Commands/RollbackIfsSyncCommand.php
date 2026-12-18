<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RollbackIfsSyncCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ifs:rollback';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'IFS senkronizasyonunu 07.11.2026 tarihli yedek noktasına geri döndürür.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->warn('⚠️ IFS Senkronizasyonu Geri Alma İşlemi Başlatılıyor...');

        if (!Schema::hasTable('ifs_custody_items_backup_20261107') || !Schema::hasTable('users_ifs_backup_20261107')) {
            $this->error('❌ Geri alma tablosu (backup) bulunamadı!');
            return Command::FAILURE;
        }

        // 1. Geri Yükle: ifs_custody_items
        DB::statement('TRUNCATE TABLE ifs_custody_items RESTART IDENTITY CASCADE');
        DB::statement('INSERT INTO ifs_custody_items SELECT * FROM ifs_custody_items_backup_20261107');
        $custodyCount = DB::table('ifs_custody_items')->count();
        $this->info("✓ ifs_custody_items tablosu yedeğe döndürüldü ({$custodyCount} kayıt).");

        // 2. Geri Yükle: users IFS eşleştirmeleri
        DB::statement("
            UPDATE users u
            SET employee_no = b.employee_no,
                ifs_person_id = b.ifs_person_id,
                title = b.title
            FROM users_ifs_backup_20261107 b
            WHERE u.id = b.id
        ");
        $this->info('✓ users tablosundaki IFS kimlikleri yedeğe döndürüldü.');

        $this->info('✅ Başarılı! Sistem önceki durumuna eksiksiz geri döndürüldü.');
        return Command::SUCCESS;
    }
}
