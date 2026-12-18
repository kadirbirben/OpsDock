<?php

namespace App\Services\Ifs;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class IfsGatewayClient
{
    protected string $scriptPath;
    protected string $binPath;
    protected string $hostUrl;
    protected string $username;
    protected string $password;
    protected string $powershellPath;

    public function __construct()
    {
        $this->scriptPath = app_path('Services/Ifs/ifs_gateway.ps1');
        $this->binPath = config('ifs.bin_path', app_path('Services/Ifs/bin'));
        $this->hostUrl = config('ifs.host', 'https://ifs.example.local:48080');
        $this->username = config('ifs.username', 'OpsDock');
        $this->password = config('ifs.password', 'Ys.77100*');
        $this->powershellPath = config('ifs.powershell_path', 'powershell.exe');
    }

    /**
     * Test IFS connection.
     */
    public function testConnection(): array
    {
        return $this->runAction('test-connection');
    }

    /**
     * Fetch personnel from IFS person_info.
     */
    public function fetchPersonnel(int $limit = 0, bool $activeOnly = true, bool $withUserIdOnly = false): array
    {
        $params = [];
        if ($limit > 0) {
            $params['-Limit'] = (string) $limit;
        }
        if ($activeOnly) {
            $params['-ActiveOnly'] = '$true';
        }
        if ($withUserIdOnly) {
            $params['-WithUserIdOnly'] = '$true';
        }

        return $this->runAction('fetch-personnel', $params, 180);
    }

    /**
     * Fetch equipment from IFS equipment_object.
     */
    public function fetchEquipment(int $limit = 0): array
    {
        $params = [];
        if ($limit > 0) {
            $params['-Limit'] = (string) $limit;
        }

        return $this->runAction('fetch-equipment', $params, 180);
    }

    /**
     * Fetch custody records from IFS asyst_zimmet.
     */
    public function fetchCustody(int $limit = 0): array
    {
        $params = [];
        if ($limit > 0) {
            $params['-Limit'] = (string) $limit;
        }

        return $this->runAction('fetch-custody', $params, 180);
    }

    /**
     * Run raw SELECT query on IFS database.
     */
    public function rawQuery(string $query): array
    {
        return $this->runAction('raw-query', ['-Query' => $query], 120);
    }

    /**
     * Execute ifs_gateway.ps1 action.
     */
    protected function runAction(string $action, array $extraParams = [], int $timeout = 60): array
    {
        $command = [
            $this->powershellPath,
            '-NoProfile',
            '-NonInteractive',
            '-ExecutionPolicy', 'Bypass',
            '-File', $this->scriptPath,
            '-Action', $action,
            '-HostUrl', $this->hostUrl,
            '-Username', $this->username,
            '-Password', $this->password,
            '-BinPath', $this->binPath,
        ];

        foreach ($extraParams as $key => $val) {
            if ($val === '$true') {
                $command[] = $key;
            } else {
                $command[] = $key;
                $command[] = (string) $val;
            }
        }

        $lock = Cache::lock('ifs_gateway_mutex', $timeout + 30);

        try {
            return $lock->block(90, function () use ($command, $timeout) {
                $process = new Process($command);
                $process->setTimeout($timeout);
                $process->run();

                $output = trim($process->getOutput());
                $errorOutput = trim($process->getErrorOutput());

                if (!$process->isSuccessful() && empty($output)) {
                    Log::error('IFS Gateway process failed: ' . $errorOutput);
                    return [
                        'success' => false,
                        'error'   => $errorOutput ?: 'Process exited with code ' . $process->getExitCode(),
                    ];
                }

                // Find JSON in output (strip any leading warnings)
                $firstBrace = strpos($output, '{');
                if ($firstBrace !== false) {
                    $jsonStr = substr($output, $firstBrace);
                    $decoded = json_decode($jsonStr, true);
                    if (is_array($decoded)) {
                        return $decoded;
                    }
                }

                Log::error('IFS Gateway invalid JSON output: ' . $output);
                return [
                    'success' => false,
                    'error'   => 'Invalid response from IFS gateway.',
                    'raw'     => $output,
                ];
            });
        } catch (LockTimeoutException $e) {
            Log::warning('IFS Gateway mutex lock timeout.');
            return [
                'success' => false,
                'error'   => 'IFS bağlantısı şu anda başka bir senkronizasyon işlemi tarafından kullanılıyor (bekleme süresi aşıldı). Lütfen birkaç saniye sonra tekrar deneyin.',
            ];
        } catch (\Throwable $e) {
            Log::error('IFS Gateway execution exception: ' . $e->getMessage());
            return [
                'success' => false,
                'error'   => $e->getMessage(),
            ];
        }
    }
}
