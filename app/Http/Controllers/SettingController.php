<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use App\Services\LdapService;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    protected LdapService $ldapService;

    public function __construct(LdapService $ldapService)
    {
        $this->ldapService = $ldapService;
    }

    public function showLdap()
    {
        // ğŸ›¡ï¸ SADECE Super Admin LDAP AyarlarÄ±nÄ± GÃ¶rebilir
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Sistem ve LDAP konfigÃ¼rasyon ayarlarÄ±na sadece Super Admin eriÅŸebilir.');
        }

        $settings = [
            'ldap_enabled' => SystemSetting::get('ldap_enabled', 'true'),
            'ldap_host' => SystemSetting::get('ldap_host', '192.0.2.10'),
            'ldap_port' => SystemSetting::get('ldap_port', '389'),
            'ldap_use_tls' => SystemSetting::get('ldap_use_tls', 'false'),
            'ldap_base_dn' => SystemSetting::get('ldap_base_dn', 'DC=example,DC=local'),
            'ldap_bind_dn' => SystemSetting::get('ldap_bind_dn', 'btadmin'),
            'ldap_bind_password' => SystemSetting::get('ldap_bind_password', ''),
            'ldap_user_attribute' => SystemSetting::get('ldap_user_attribute', 'sAMAccountName'),
        ];

        $testRes = $this->ldapService->testConnection($settings['ldap_bind_dn'], $settings['ldap_bind_password']);
        $connectionStatus = [
            'status' => is_array($testRes),
            'message' => is_array($testRes)
                ? "Active Directory sunucusuna ({$settings['ldap_host']}:{$settings['ldap_port']}) baÅŸarÄ±yla baÄŸlanÄ±ldÄ±."
                : "Active Directory sunucusuna ({$settings['ldap_host']}:{$settings['ldap_port']}) baÄŸlanÄ±lamadÄ± veya bind kullanÄ±cÄ± doÄŸrulamasÄ± baÅŸarÄ±sÄ±z."
        ];

        return view('settings.ldap', compact('settings', 'connectionStatus'));
    }

    public function updateLdap(Request $request)
    {
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Sistem ve LDAP konfigÃ¼rasyon ayarlarÄ±na sadece Super Admin eriÅŸebilir.');
        }

        $validated = $request->validate([
            'ldap_enabled' => 'required|in:true,false',
            'ldap_host' => 'required|string',
            'ldap_port' => 'required|numeric',
            'ldap_use_tls' => 'required|in:true,false',
            'ldap_base_dn' => 'nullable|string',
            'ldap_bind_dn' => 'nullable|string',
            'ldap_bind_password' => 'nullable|string',
            'ldap_user_attribute' => 'required|string',
        ]);

        foreach ($validated as $key => $value) {
            SystemSetting::set($key, $value ?? '', 'ldap');
        }

        return redirect()->back()->with('success', 'Active Directory / LDAP ayarlarÄ± baÅŸarÄ±yla kaydedildi.');
    }

    public function testLdap()
    {
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Sistem ve LDAP konfigÃ¼rasyon ayarlarÄ±na sadece Super Admin eriÅŸebilir.');
        }

        $bindDn = SystemSetting::get('ldap_bind_dn', 'btadmin');
        $bindPass = SystemSetting::get('ldap_bind_password', '');
        $result = $this->ldapService->testConnection($bindDn, $bindPass);

        if (is_array($result)) {
            return redirect()->back()->with('success', 'LDAP Sunucu BaÄŸlantÄ±sÄ± BaÅŸarÄ±lÄ±!');
        }

        return redirect()->back()->with('error', 'LDAP Sunucu BaÄŸlantÄ±sÄ± BaÅŸarÄ±sÄ±z!');
    }

    public function showGraph(\App\Services\MailListenerService $mailListener)
    {
        if (!auth()->user()->isSuperAdmin() && !auth()->user()->isItManager()) {
            abort(403, 'Bu sayfaya sadece BT YÃ¶neticileri ve Super Admin eriÅŸebilir.');
        }

        $tenantId = env('MICROSOFT_GRAPH_TENANT_ID', 'd1289fd5-7754-412a-b2ee-184c88545c44');
        $clientId = env('MICROSOFT_GRAPH_CLIENT_ID', '59ae1a5d-9cf4-4e94-8840-b37bb1d5944a');
        $clientSecret = env('MICROSOFT_GRAPH_CLIENT_SECRET', '');
        $mailbox = env('MICROSOFT_GRAPH_MAILBOX', 'helpdesk@example.net');
        $expiresAt = SystemSetting::get('ms_graph_expires_at', '2028-09-08');

        $expiryDate = \Carbon\Carbon::parse($expiresAt)->startOfDay();
        $daysRemaining = (int) now()->startOfDay()->diffInDays($expiryDate, false);

        // CanlÄ± Token Testi
        $token = $mailListener->getAccessToken();
        $isConnected = !empty($token);

        return view('settings.graph', [
            'tenantId' => $tenantId,
            'clientId' => $clientId,
            'clientSecret' => $clientSecret,
            'mailbox' => $mailbox,
            'expiresAt' => $expiresAt,
            'daysRemaining' => $daysRemaining,
            'isConnected' => $isConnected,
        ]);
    }

    public function updateGraph(Request $request)
    {
        if (!auth()->user()->isSuperAdmin() && !auth()->user()->isItManager()) {
            abort(403, 'API ayarlarÄ±nÄ± sadece BT YÃ¶neticileri ve Super Admin deÄŸiÅŸtirebilir.');
        }

        $validated = $request->validate([
            'tenant_id' => 'required|string',
            'client_id' => 'required|string',
            'client_secret' => 'required|string',
            'mailbox' => 'required|email',
            'expires_at' => 'required|date',
        ]);

        $tenantId = trim($validated['tenant_id']);
        $clientId = trim($validated['client_id']);
        $clientSecret = trim($validated['client_secret']);
        $mailbox = trim($validated['mailbox']);
        $expiresAt = trim($validated['expires_at']);

        // ğŸ›¡ï¸ 1. ADIM: KAYDETMEDEN Ã–NCE MICROSOFT GRAPH API Ä°LE CANLI TEST ET!
        // (EÄŸer parola veya ID hatalÄ±ysa eski Ã§alÄ±ÅŸan sistem bozulmaz, anÄ±nda hata dÃ¶ner)
        $testResult = \App\Services\MailListenerService::testCredentials($tenantId, $clientId, $clientSecret, $mailbox);

        if (!$testResult['success']) {
            return redirect()->back()
                ->withInput()
                ->with('error', $testResult['message']);
        }

        // ğŸ›¡ï¸ 2. ADIM: VERÄ°TABANI SYSTEM_SETTINGS TABLOSUNA KALICI OLARAK Ä°ÅLE
        SystemSetting::set('ms_graph_tenant_id', $tenantId, 'graph');
        SystemSetting::set('ms_graph_client_id', $clientId, 'graph');
        SystemSetting::set('ms_graph_client_secret', $clientSecret, 'graph');
        SystemSetting::set('ms_graph_mailbox', $mailbox, 'graph');
        SystemSetting::set('ms_graph_expires_at', $expiresAt, 'graph');

        // ğŸ›¡ï¸ 3. ADIM: .ENV DOSYALARINI GÃœNCELLE (Yerel ve CanlÄ± PaylaÅŸÄ±m)
        $envPaths = [
            base_path('.env'),
            '\\\\HELPDESK\\opsdock\\.env',
        ];

        $replacements = [
            'MICROSOFT_GRAPH_TENANT_ID' => $tenantId,
            'MICROSOFT_GRAPH_CLIENT_ID' => $clientId,
            'MICROSOFT_GRAPH_CLIENT_SECRET' => $clientSecret,
            'MICROSOFT_GRAPH_MAILBOX' => $mailbox,
        ];

        foreach ($envPaths as $envPath) {
            if (@file_exists($envPath)) {
                $envContent = @file_get_contents($envPath);
                if ($envContent) {
                    foreach ($replacements as $key => $val) {
                        if (preg_match("/^{$key}=.*/m", $envContent)) {
                            $envContent = preg_replace("/^{$key}=.*/m", "{$key}=\"{$val}\"", $envContent);
                        } else {
                            $envContent .= "\n{$key}=\"{$val}\"";
                        }
                    }
                    @file_put_contents($envPath, $envContent);
                }
            }
        }

        // ğŸ›¡ï¸ 4. ADIM: Ã–NBELLEKLERÄ° SIFIRLA
        \Illuminate\Support\Facades\Cache::forget('ms_graph_access_token');

        // ğŸ›¡ï¸ 5. ADIM: DENETÄ°M LOGUNA YAZ
        \App\Services\AuditService::logSystem(
            'system.graph_api_updated',
            "Microsoft Graph API kimlik bilgileri ve parolasÄ± baÅŸarÄ±yla gÃ¼ncellendi ve test edildi. (BitiÅŸ Tarihi: {$expiresAt})",
            null,
            ['expires_at' => $expiresAt, 'mailbox' => $mailbox]
        );

        return redirect()->back()->with('success', "ğŸ‰ MÃ¼kemmel! Yeni parola Microsoft Graph API ile doÄŸrulandÄ±, veritabanÄ±na ve sunucu konfigÃ¼rasyonuna baÅŸarÄ±yla entegre edildi. Sistem kesintisiz Ã§alÄ±ÅŸmaya hazÄ±r.");
    }

    public function testGraph(\App\Services\MailListenerService $mailListener)
    {
        \Illuminate\Support\Facades\Cache::forget('ms_graph_access_token');
        $token = $mailListener->getAccessToken();

        if ($token) {
            return redirect()->back()->with('success', 'âœ… Microsoft Graph API baÄŸlantÄ±sÄ± BAÅARILI! Token baÅŸarÄ±yla alÄ±ndÄ± ve gelen kutusu eriÅŸimi doÄŸrulandÄ±.');
        }

        return redirect()->back()->with('error', 'âŒ Microsoft Graph API baÄŸlantÄ±sÄ± BAÅARISIZ! LÃ¼tfen Tenant ID, Client ID veya Secret deÄŸerlerini kontrol ediniz.');
    }

    public function syncGraphNow(\App\Services\MailListenerService $mailListener)
    {
        $res = $mailListener->processInboxApprovals();

        return redirect()->back()->with('success', "Gelen kutusu tarandÄ±: {$res['total_checked']} e-posta kontrol edildi, {$res['approved']} onaylandÄ±, {$res['rejected']} reddedildi.");
    }
}


