<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;

class BackupController extends Controller
{
    protected string $backupDir;

    public function __construct()
    {
        $this->backupDir = storage_path('app/backups');
        if (!File::exists($this->backupDir)) {
            File::makeDirectory($this->backupDir, 0755, true);
        }
    }

    /**
     * Yedekleme Yönetim Paneli
     */
    public function index()
    {
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Veritabanı yedekleme ayarlarına yalnızca Sistem Yöneticisi erişebilir.');
        }

        $isPgsql = DB::getDriverName() === 'pgsql';

        if ($isPgsql) {
            $pgHost = config('database.connections.pgsql.host');
            $pgPort = config('database.connections.pgsql.port');
            $pgDb   = config('database.connections.pgsql.database');
            $liveDbPath = "PostgreSQL 18 ({$pgHost}:{$pgPort} / {$pgDb})";
            try {
                $sizeBytes = (int) DB::selectOne("SELECT pg_database_size(current_database()) AS sz")->sz;
                $liveDbExists = true;
                $liveDbSize = round($sizeBytes / (1024 * 1024), 2);
                $liveDbModified = now()->format('d.m.Y H:i:s') . ' (Canlı PG18)';
            } catch (\Throwable $e) {
                $liveDbExists = false;
                $liveDbSize = 0;
                $liveDbModified = 'Bağlantı Yok';
            }
        } else {
            $liveDbPath = config('database.connections.sqlite.database');
            $liveDbExists = file_exists($liveDbPath);
            $liveDbSize = $liveDbExists ? round(filesize($liveDbPath) / (1024 * 1024), 2) : 0;
            $liveDbModified = $liveDbExists ? Carbon::createFromTimestamp(filemtime($liveDbPath))->format('d.m.Y H:i:s') : 'Bilinmiyor';
        }

        // Mevcut yedekleri listele (.sql ve .sqlite)
        $files = File::files($this->backupDir);
        $backups = [];

        foreach ($files as $file) {
            if (in_array(strtolower($file->getExtension()), ['sqlite', 'sql', 'db'])) {
                $filename = $file->getFilename();
                $sizeBytes = $file->getSize();
                $sizeMb = round($sizeBytes / (1024 * 1024), 2);
                $modified = Carbon::createFromTimestamp($file->getMTime());

                $backups[] = [
                    'filename' => $filename,
                    'size_mb' => $sizeMb,
                    'size_bytes' => $sizeBytes,
                    'created_at' => $modified->format('d.m.Y H:i:s'),
                    'timestamp' => $modified->timestamp,
                ];
            }
        }

        // En yeniden en eskiye sırala
        usort($backups, fn($a, $b) => $b['timestamp'] <=> $a['timestamp']);

        return view('settings.backups', compact(
            'liveDbPath',
            'liveDbExists',
            'liveDbSize',
            'liveDbModified',
            'backups'
        ));
    }

    /**
     * Anlık Manuel Yedek Al
     */
    public function create()
    {
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Yedekleme alma yetkiniz bulunmamaktadır.');
        }

        $now = now()->format('Y-m-d_H-i-s');

        if (DB::getDriverName() === 'pgsql') {
            $backupFilename = "opsdock_backup_{$now}.sql";
            $destPath = $this->backupDir . DIRECTORY_SEPARATOR . $backupFilename;

            if ($this->createPostgresDump($destPath)) {
                $sizeMb = round(filesize($destPath) / (1024 * 1024), 2);

                AuditService::logSystem(
                    'backup.created',
                    "Manuel PostgreSQL veritabanı yedeği alındı: {$backupFilename} ({$sizeMb} MB)",
                    null,
                    ['filename' => $backupFilename, 'size_mb' => $sizeMb]
                );

                return redirect()->back()->with('success', "🎉 Manuel PostgreSQL veritabanı yedeği başarıyla oluşturuldu! ({$backupFilename} - {$sizeMb} MB)");
            }

            return redirect()->back()->with('error', 'PostgreSQL veritabanı yedeği oluşturulurken bir hata oluştu.');
        }

        $liveDbPath = config('database.connections.sqlite.database');
        if (!file_exists($liveDbPath)) {
            return redirect()->back()->with('error', 'Veritabanı dosyası bulunamadı: ' . $liveDbPath);
        }

        $backupFilename = "opsdock_backup_{$now}.sqlite";
        $destPath = $this->backupDir . DIRECTORY_SEPARATOR . $backupFilename;

        if (copy($liveDbPath, $destPath)) {
            $sizeMb = round(filesize($destPath) / (1024 * 1024), 2);

            AuditService::logSystem(
                'backup.created',
                "Manuel veritabanı yedeği alındı: {$backupFilename} ({$sizeMb} MB)",
                null,
                ['filename' => $backupFilename, 'size_mb' => $sizeMb]
            );

            return redirect()->back()->with('success', "🎉 Manuel veritabanı yedeği başarıyla oluşturuldu! ({$backupFilename} - {$sizeMb} MB)");
        }

        return redirect()->back()->with('error', 'Veritabanı dosyası kopyalanırken bir hata oluştu.');
    }

    /**
     * PostgreSQL yedeği oluşturur (Varsa pg_dump.exe, yoksa PDO SQL dump)
     */
    public function createPostgresDump(string $destPath): bool
    {
        $pgDump = 'C:\\Program Files\\PostgreSQL\\18\\bin\\pg_dump.exe';
        $host = config('database.connections.pgsql.host');
        $port = config('database.connections.pgsql.port');
        $db   = config('database.connections.pgsql.database');
        $user = config('database.connections.pgsql.username');
        $pass = config('database.connections.pgsql.password');

        if (file_exists($pgDump)) {
            putenv("PGPASSWORD={$pass}");
            $cmd = sprintf(
                '"%s" -h %s -p %s -U %s -d %s --clean --if-exists --no-owner --no-privileges -f "%s" 2>&1',
                $pgDump,
                escapeshellarg($host),
                escapeshellarg((string) $port),
                escapeshellarg($user),
                escapeshellarg($db),
                $destPath
            );
            exec($cmd, $out, $code);
            putenv("PGPASSWORD");
            if ($code === 0 && file_exists($destPath) && filesize($destPath) > 0) {
                return true;
            }
        }

        // PDO tabanlı tam SQL yedekleme (Fallback)
        try {
            $pdo = DB::connection('pgsql')->getPdo();
            $tables = $pdo->query("SELECT tablename FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename")->fetchAll(\PDO::FETCH_COLUMN);
            $fp = fopen($destPath, 'w');
            fwrite($fp, "-- OpsDock Enterprise PostgreSQL 18 Backup (" . now()->toDateTimeString() . ")\n");
            fwrite($fp, "SET session_replication_role = 'replica';\n\n");

            foreach ($tables as $t) {
                fwrite($fp, "TRUNCATE TABLE \"{$t}\" CASCADE;\n");
            }
            fwrite($fp, "\n");

            foreach ($tables as $t) {
                $colStmt = $pdo->prepare("SELECT column_name, data_type FROM information_schema.columns WHERE table_schema = 'public' AND table_name = ?");
                $colStmt->execute([$t]);
                $colTypes = $colStmt->fetchAll(\PDO::FETCH_KEY_PAIR);

                $rows = $pdo->query("SELECT * FROM \"{$t}\"")->fetchAll(\PDO::FETCH_ASSOC);
                foreach ($rows as $row) {
                    $cols = array_map(fn($c) => '"' . $c . '"', array_keys($row));
                    $vals = [];
                    foreach ($row as $col => $val) {
                        if ($val === null) {
                            $vals[] = 'NULL';
                        } elseif (($colTypes[$col] ?? '') === 'boolean') {
                            $vals[] = ($val === true || $val === 't' || $val === 1 || $val === '1') ? 'TRUE' : 'FALSE';
                        } elseif (is_int($val) || is_float($val)) {
                            $vals[] = $val;
                        } else {
                            $vals[] = $pdo->quote((string) $val);
                        }
                    }
                    fwrite($fp, "INSERT INTO \"{$t}\" (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n");
                }
                fwrite($fp, "\n");
            }
            fwrite($fp, "SET session_replication_role = 'origin';\n");
            fclose($fp);
            return file_exists($destPath) && filesize($destPath) > 0;
        } catch (\Throwable $e) {
            logger()->error("PostgreSQL PDO Backup Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Yedek Dosyasını İndir
     */
    public function download(string $filename)
    {
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Yedek indirme yetkiniz bulunmamaktadır.');
        }

        $cleanFilename = basename($filename);
        $filePath = $this->backupDir . DIRECTORY_SEPARATOR . $cleanFilename;

        if (!file_exists($filePath)) {
            return redirect()->back()->with('error', 'İstenen yedek dosyası sunucuda bulunamadı.');
        }

        AuditService::logSystem(
            'backup.downloaded',
            "Veritabanı yedeği indirildi: {$cleanFilename}",
            null,
            ['filename' => $cleanFilename]
        );

        $mime = str_ends_with(strtolower($cleanFilename), '.sql') ? 'application/sql' : 'application/x-sqlite3';

        return Response::download($filePath, $cleanFilename, [
            'Content-Type' => $mime,
        ]);
    }

    /**
     * Yedek Dosyasını Sil
     */
    public function destroy(string $filename)
    {
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Yedek silme yetkiniz bulunmamaktadır.');
        }

        $cleanFilename = basename($filename);
        $filePath = $this->backupDir . DIRECTORY_SEPARATOR . $cleanFilename;

        if (file_exists($filePath)) {
            @unlink($filePath);

            AuditService::logSystem(
                'backup.deleted',
                "Veritabanı yedeği silindi: {$cleanFilename}",
                null,
                ['filename' => $cleanFilename]
            );

            return redirect()->back()->with('success', "Yedek dosyası ({$cleanFilename}) silindi.");
        }

        return redirect()->back()->with('error', 'Yedek dosyası bulunamadı.');
    }

    /**
     * Yedek Dosyasını Geri Yükle (Restore)
     */
    public function restore(string $filename)
    {
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Veritabanı geri yükleme yetkisi sadece Sistem Yöneticisi\'ne (Super Admin) aittir.');
        }

        $cleanFilename = basename($filename);
        $sourcePath = $this->backupDir . DIRECTORY_SEPARATOR . $cleanFilename;

        if (!file_exists($sourcePath)) {
            return redirect()->back()->with('error', 'Geri yüklenecek yedek dosyası sunucuda bulunamadı.');
        }

        if (DB::getDriverName() === 'pgsql') {
            if (!str_ends_with(strtolower($cleanFilename), '.sql')) {
                return redirect()->back()->with('error', 'PostgreSQL modunda geri yükleme için .sql uzantılı PostgreSQL yedek dosyası seçilmelidir.');
            }

            $safetySnapshot = "pre_restore_safety_" . now()->format('Y-m-d_H-i-s') . ".sql";
            $this->createPostgresDump($this->backupDir . DIRECTORY_SEPARATOR . $safetySnapshot);

            try {
                $psql = 'C:\\Program Files\\PostgreSQL\\18\\bin\\psql.exe';
                $host = config('database.connections.pgsql.host');
                $port = config('database.connections.pgsql.port');
                $db   = config('database.connections.pgsql.database');
                $user = config('database.connections.pgsql.username');
                $pass = config('database.connections.pgsql.password');

                if (file_exists($psql)) {
                    putenv("PGPASSWORD={$pass}");
                    $cmd = sprintf('"%s" -h %s -p %s -U %s -d %s -f "%s" 2>&1', $psql, $host, $port, $user, $db, $sourcePath);
                    exec($cmd, $out, $code);
                    putenv("PGPASSWORD");
                    if ($code !== 0) {
                        throw new \Exception("psql geri yükleme hatası (Kod {$code})");
                    }
                } else {
                    $sql = file_get_contents($sourcePath);
                    DB::connection('pgsql')->unprepared($sql);
                }

                Artisan::call('cache:clear');
                Artisan::call('view:clear');

                AuditService::logSystem(
                    'backup.restored',
                    "Sistem Yöneticisi '{$cleanFilename}' PostgreSQL yedeğini canlı veritabanına başarıyla geri yükledi.",
                    null,
                    ['restored_file' => $cleanFilename, 'safety_backup' => $safetySnapshot],
                    'warning'
                );

                return redirect()->back()->with('success', "🎉 '{$cleanFilename}' PostgreSQL yedeği başarıyla geri yüklendi! (İşlem öncesi mevcut durum '{$safetySnapshot}' adıyla emniyete alındı).");
            } catch (\Throwable $e) {
                return redirect()->back()->with('error', 'PostgreSQL geri yükleme sırasında bir hata oluştu: ' . $e->getMessage());
            }
        }

        $liveDbPath = config('database.connections.sqlite.database');

        // 🛡️ GÜVENLİK ADIMI: Geri yükleme öncesinde mevcut canlı veritabanının anlık kurtarma yedeğini al
        $safetySnapshot = null;
        if (file_exists($liveDbPath)) {
            $safetySnapshot = "pre_restore_safety_" . now()->format('Y-m-d_H-i-s') . ".sqlite";
            @copy($liveDbPath, $this->backupDir . DIRECTORY_SEPARATOR . $safetySnapshot);
        }

        try {
            // Aktif PDO bağlantısını serbest bırak
            DB::disconnect('sqlite');

            // SQLite WAL/SHM geçici dosyaları varsa temizle
            @unlink($liveDbPath . '-wal');
            @unlink($liveDbPath . '-shm');

            // Yedek dosyasını canlı veritabanının üzerine kopyala
            if (!copy($sourcePath, $liveDbPath)) {
                throw new \Exception("Veritabanı dosyası kopyalanamadı.");
            }

            // Yeniden bağlan
            DB::reconnect('sqlite');

            // Önbellekleri temizle
            Artisan::call('cache:clear');
            Artisan::call('view:clear');

            AuditService::logSystem(
                'backup.restored',
                "Sistem Yöneticisi '{$cleanFilename}' yedeğini canlı veritabanına başarıyla geri yükledi.",
                null,
                [
                    'restored_file' => $cleanFilename,
                    'safety_backup' => $safetySnapshot,
                ],
                'warning'
            );

            return redirect()->back()->with('success', "🎉 '{$cleanFilename}' yedeği başarıyla geri yüklendi! Sistem aktif olarak bu veritabanı üzerinden çalışıyor. (İşlem öncesi mevcut durum '{$safetySnapshot}' adıyla emniyete alındı).");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Geri yükleme sırasında bir hata oluştu: ' . $e->getMessage());
        }
    }

    /**
     * Dışarıdan Yedek Dosyası (.sql veya .sqlite) Yükle
     */
    public function upload(Request $request)
    {
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Yedek yükleme yetkiniz bulunmamaktadır.');
        }

        $request->validate([
            'backup_file' => 'required|file|max:512000', // 500 MB max
        ], [
            'backup_file.required' => 'Lütfen yüklenecek bir veritabanı yedek dosyası seçiniz.',
            'backup_file.max' => 'Yedek dosyası maksimum 500 MB olabilir.',
        ]);

        $file = $request->file('backup_file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['sqlite', 'db', 'sql'])) {
            return redirect()->back()->with('error', 'Yalnızca .sql, .sqlite veya .db uzantılı veritabanı yedek dosyaları yüklenebilir.');
        }

        $now = now()->format('Y-m-d_H-i-s');
        $originalClean = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $file->getClientOriginalName());
        $safeName = "opsdock_uploaded_{$now}_{$originalClean}";
        $file->move($this->backupDir, $safeName);

        $sizeMb = round(filesize($this->backupDir . DIRECTORY_SEPARATOR . $safeName) / (1024 * 1024), 2);

        AuditService::logSystem(
            'backup.uploaded',
            "Dışarıdan veritabanı yedeği yüklendi: {$safeName} ({$sizeMb} MB)",
            null,
            ['filename' => $safeName, 'size_mb' => $sizeMb]
        );

        return redirect()->back()->with('success', "🎉 Yedek dosyası ({$safeName} - {$sizeMb} MB) başarıyla arşive eklendi. Aşağıdaki listeden 'Geri Yükle' butonuna tıklayarak devreye alabilirsiniz.");
    }
}
