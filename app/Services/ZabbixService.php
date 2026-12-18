<?php

namespace App\Services;

use App\Models\ShipyardMapItem;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ZabbixService
{
    public function getSettings(): array
    {
        return [
            'enabled'   => SystemSetting::get('zabbix_enabled', '0') === '1',
            'url'       => trim((string) SystemSetting::get('zabbix_url', '')),
            'auth_type' => (string) SystemSetting::get('zabbix_auth_type', 'token'), // 'token' | 'credentials'
            'api_token' => trim((string) SystemSetting::get('zabbix_api_token', '')),
            'username'  => trim((string) SystemSetting::get('zabbix_username', '')),
            'password'  => (string) SystemSetting::get('zabbix_password', ''),
        ];
    }

    public function saveSettings(array $data): void
    {
        SystemSetting::set('zabbix_enabled', !empty($data['enabled']) ? '1' : '0', 'zabbix');
        SystemSetting::set('zabbix_url', trim((string) ($data['url'] ?? '')), 'zabbix');
        SystemSetting::set('zabbix_auth_type', ($data['auth_type'] ?? 'token') === 'credentials' ? 'credentials' : 'token', 'zabbix');

        if (array_key_exists('api_token', $data) && trim((string) $data['api_token']) !== '') {
            SystemSetting::set('zabbix_api_token', trim((string) $data['api_token']), 'zabbix');
        }
        if (array_key_exists('username', $data)) {
            SystemSetting::set('zabbix_username', trim((string) $data['username']), 'zabbix');
        }
        if (array_key_exists('password', $data) && (string) $data['password'] !== '') {
            SystemSetting::set('zabbix_password', (string) $data['password'], 'zabbix');
        }
    }

    protected function resolveEndpoint(string $baseUrl): string
    {
        $url = rtrim(trim($baseUrl), '/');
        if ($url === '') {
            return '';
        }
        if (str_ends_with(strtolower($url), 'api_jsonrpc.php')) {
            return $url;
        }
        return $url . '/api_jsonrpc.php';
    }

    /**
     * Execute a Zabbix JSON-RPC call.
     */
    protected function rpc(string $endpoint, string $method, array $params = [], ?string $authToken = null, bool $useBearerHeader = true): array
    {
        $payload = [
            'jsonrpc' => '2.0',
            'method'  => $method,
            'params'  => $params,
            'id'      => random_int(1, 99999),
        ];

        $client = Http::withoutVerifying()
            ->withOptions(['proxy' => ''])
            ->acceptJson()
            ->asJson()
            ->timeout(20);

        if ($authToken !== null && $authToken !== '') {
            if ($useBearerHeader) {
                $client = $client->withToken($authToken);
            } else {
                $payload['auth'] = $authToken;
            }
        }

        $response = $client->post($endpoint, $payload);

        if (!$response->successful()) {
            throw new \RuntimeException("Zabbix HTTP {$response->status()}: " . substr($response->body(), 0, 200));
        }

        $json = $response->json();
        if (!is_array($json)) {
            throw new \RuntimeException('Zabbix geçersiz JSON yanıtı döndürdü.');
        }

        if (isset($json['error'])) {
            $errMsg = ($json['error']['message'] ?? 'Zabbix API hatası') . ' ' . ($json['error']['data'] ?? '');
            throw new \RuntimeException(trim($errMsg));
        }

        return $json;
    }

    /**
     * Authenticate and return [endpoint, token, useBearerHeader].
     */
    protected function authenticate(?array $overrideSettings = null): array
    {
        $s = $overrideSettings ?? $this->getSettings();
        $endpoint = $this->resolveEndpoint($s['url'] ?? '');

        if ($endpoint === '') {
            throw new \RuntimeException('Zabbix URL tanımlı değil. Lütfen Zabbix Ayarları bölümünden sunucu adresini girin.');
        }

        // Check API version (no auth required)
        $versionRes = $this->rpc($endpoint, 'apiinfo.version', []);
        $version = (string) ($versionRes['result'] ?? '6.0');
        $useBearer = version_compare($version, '6.4.0', '>=');

        if (($s['auth_type'] ?? 'token') === 'token') {
            $token = trim((string) ($s['api_token'] ?? ''));
            if ($token === '') {
                throw new \RuntimeException('Zabbix API Token boş.');
            }
            return [$endpoint, $token, $useBearer, $version];
        }

        // Username / Password login
        $username = trim((string) ($s['username'] ?? ''));
        $password = (string) ($s['password'] ?? '');
        if ($username === '' || $password === '') {
            throw new \RuntimeException('Zabbix kullanıcı adı veya şifre boş.');
        }

        $loginParams = version_compare($version, '5.4.0', '>=')
            ? ['username' => $username, 'password' => $password]
            : ['user' => $username, 'password' => $password];

        $loginRes = $this->rpc($endpoint, 'user.login', $loginParams);
        $token = (string) ($loginRes['result'] ?? '');
        if ($token === '') {
            throw new \RuntimeException('Zabbix oturum anahtarı alınamadı.');
        }

        return [$endpoint, $token, $useBearer, $version];
    }

    public function testConnection(?array $overrideSettings = null): array
    {
        try {
            [$endpoint, $token, $useBearer, $version] = $this->authenticate($overrideSettings);

            $hostsRes = $this->rpc($endpoint, 'host.get', [
                'countOutput' => true,
            ], $token, $useBearer);

            $count = (int) ($hostsRes['result'] ?? 0);

            return [
                'success'    => true,
                'version'    => $version,
                'host_count' => $count,
                'message'    => "Zabbix v{$version} bağlantısı başarılı! Toplam {$count} izlenen host bulundu.",
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error'   => $e->getMessage(),
            ];
        }
    }

    /**
     * Fetch Zabbix hosts with their IP address and live online/offline status.
     */
    public function fetchHosts(): array
    {
        try {
            [$endpoint, $token, $useBearer] = $this->authenticate();

            $res = $this->rpc($endpoint, 'host.get', [
                'output'           => ['hostid', 'host', 'name', 'status', 'available', 'active_available'],
                'selectInterfaces' => ['ip', 'dns', 'main', 'available', 'type'],
                'selectHostGroups' => ['groupid', 'name'],
                'filter'           => ['status' => 0], // Only enabled hosts
            ], $token, $useBearer);

            $rawHosts = $res['result'] ?? [];

            // Also fetch latest ICMP ping values (icmpping) for accurate camera/network status
            $pingByHost = [];
            try {
                $pingRes = $this->rpc($endpoint, 'item.get', [
                    'output' => ['hostid', 'key_', 'lastvalue', 'lastclock'],
                    'search' => ['key_' => 'icmpping'],
                    'filter' => ['status' => 0],
                ], $token, $useBearer);

                foreach (($pingRes['result'] ?? []) as $item) {
                    $hid = (string) ($item['hostid'] ?? '');
                    $key = strtolower((string) ($item['key_'] ?? ''));
                    // Prefer exact icmpping or icmpping[] over icmppingloss/icmppingsec
                    if ($hid !== '' && ($key === 'icmpping' || str_starts_with($key, 'icmpping['))) {
                        $pingByHost[$hid] = (string) ($item['lastvalue'] ?? '');
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Zabbix icmpping fetch warning: ' . $e->getMessage());
            }

            $hosts = [];
            foreach ($rawHosts as $h) {
                $hostId = (string) ($h['hostid'] ?? '');
                $ip = '';
                $ifaceAvailable = null;

                foreach (($h['interfaces'] ?? []) as $iface) {
                    if (!empty($iface['ip']) && $iface['ip'] !== '127.0.0.1') {
                        if ($ip === '' || ($iface['main'] ?? '0') == '1') {
                            $ip = (string) $iface['ip'];
                        }
                    }
                    if (isset($iface['available'])) {
                        $avail = (int) $iface['available'];
                        if ($avail === 1) {
                            $ifaceAvailable = 'online';
                        } elseif ($avail === 2 && $ifaceAvailable !== 'online') {
                            $ifaceAvailable = 'offline';
                        }
                    }
                }

                // Determine live status: ICMP ping takes top priority (best for IP cameras & switches)
                $liveStatus = 'unknown';
                if (isset($pingByHost[$hostId]) && $pingByHost[$hostId] !== '') {
                    $liveStatus = ((int) $pingByHost[$hostId] === 1) ? 'online' : 'offline';
                } elseif ($ifaceAvailable !== null) {
                    $liveStatus = $ifaceAvailable;
                } elseif (isset($h['available'])) {
                    $a = (int) $h['available'];
                    $liveStatus = $a === 1 ? 'online' : ($a === 2 ? 'offline' : 'unknown');
                }

                $groupNames = [];
                foreach (($h['hostgroups'] ?? $h['groups'] ?? []) as $g) {
                    if (!empty($g['name'])) {
                        $groupNames[] = (string) $g['name'];
                    }
                }

                // Zabbix grubuna göre OpsDock öğe tipini otomatik algıla
                $groupsUpper = strtoupper(implode(' ', $groupNames));
                $suggestedType = 'camera';
                if (str_contains($groupsUpper, 'CAMERA') || str_contains($groupsUpper, 'SAHA') || str_contains($groupsUpper, 'HAVUZ') || str_contains($groupsUpper, 'İÇ MEKAN') || str_contains($groupsUpper, 'IC MEKAN') || str_contains($groupsUpper, 'VİNÇ')) {
                    $suggestedType = 'camera';
                }
                if (str_contains($groupsUpper, 'SWITCH')) {
                    $suggestedType = 'switch';
                } elseif (str_contains($groupsUpper, 'P2P')) {
                    $suggestedType = 'p2p';
                } elseif (str_contains($groupsUpper, 'ACCESS_POINT') || str_contains($groupsUpper, 'WIFI')) {
                    $suggestedType = 'ap';
                } elseif (str_contains($groupsUpper, 'NVR') || str_contains($groupsUpper, 'SERVER')) {
                    $suggestedType = 'rack';
                } elseif (!str_contains($groupsUpper, 'CAMERA') && (str_contains($groupsUpper, 'PRINTER') || str_contains($groupsUpper, 'PDKS'))) {
                    $suggestedType = 'other';
                }

                $hosts[] = [
                    'hostid'         => $hostId,
                    'host'           => (string) ($h['host'] ?? ''),
                    'name'           => (string) ($h['name'] ?? $h['host'] ?? ''),
                    'ip'             => $ip,
                    'status'         => $liveStatus,
                    'groups'         => $groupNames,
                    'suggested_type' => $suggestedType,
                ];
            }

            usort($hosts, fn($a, $b) => strcasecmp($a['name'], $b['name']));

            $groupCounts = [];
            foreach ($hosts as $h) {
                foreach ($h['groups'] as $gn) {
                    $groupCounts[$gn] = ($groupCounts[$gn] ?? 0) + 1;
                }
            }
            arsort($groupCounts);

            return [
                'success' => true,
                'hosts'   => $hosts,
                'groups'  => $groupCounts,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error'   => $e->getMessage(),
                'hosts'   => [],
            ];
        }
    }

    /**
     * Sync live Zabbix statuses to all ShipyardMapItem records.
     */
    public function syncStatuses(): array
    {
        $hostsRes = $this->fetchHosts();
        if (!($hostsRes['success'] ?? false)) {
            return $hostsRes;
        }

        $byId = [];
        $byIp = [];
        foreach ($hostsRes['hosts'] as $h) {
            $byId[$h['hostid']] = $h;
            if ($h['ip'] !== '') {
                $byIp[$h['ip']] = $h;
            }
        }

        $items = ShipyardMapItem::where(function ($q) {
            $q->whereNotNull('zabbix_host_id')
              ->orWhereNotNull('ip_address');
        })->get();

        $matched = 0;
        $online = 0;
        $offline = 0;
        $now = now();

        foreach ($items as $item) {
            $host = null;
            if ($item->zabbix_host_id && isset($byId[$item->zabbix_host_id])) {
                $host = $byId[$item->zabbix_host_id];
            } elseif ($item->ip_address && isset($byIp[trim($item->ip_address)])) {
                $host = $byIp[trim($item->ip_address)];
            }

            if ($host) {
                $item->update([
                    'zabbix_host_id'         => $host['hostid'],
                    'zabbix_host_name'       => $host['name'],
                    'zabbix_status'          => $host['status'],
                    'zabbix_last_checked_at' => $now,
                ]);
                $matched++;
                if ($host['status'] === 'online') {
                    $online++;
                } elseif ($host['status'] === 'offline') {
                    $offline++;
                }
            }
        }

        SystemSetting::set('zabbix_last_sync_at', $now->toDateTimeString(), 'zabbix');

        return [
            'success'      => true,
            'total_hosts'  => count($hostsRes['hosts']),
            'matched'      => $matched,
            'online'       => $online,
            'offline'      => $offline,
            'last_sync_at' => $now->format('d.m.Y H:i:s'),
        ];
    }
}
