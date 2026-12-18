<?php

namespace App\Services;

use App\Models\Department;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class LdapService
{
    /**
     * LDAP / Active Directory entegrasyonunun aktif olup olmadığını kontrol eder.
     */
    public function isEnabled(): bool
    {
        return SystemSetting::get('ldap_enabled', 'true') === 'true';
    }

    /**
     * Active Directory kimlik doğrulama işlemi.
     */
    public function authenticate(string $username, string $password): bool|array
    {
        return $this->testConnection($username, $password);
    }

    /**
     * Active Directory Base DN değerini döndürür.
     */
    public function getBaseDn(): string
    {
        return SystemSetting::get('ldap_base_dn', 'DC=example,DC=local');
    }

    /**
     * Active Directory e-posta kuralı:
     * - AD'deki 'mail' alanı ne ise BİREBİR aynen alınır.
     * - AD'de e-posta alanı boşsa otomatik hiçbir e-posta üretilmez, null olarak bırakılır.
     */
    public function formatCorporateEmail(string $username, ?string $rawEmail): ?string
    {
        $cleanEmail = strtolower(trim($rawEmail ?? ''));

        if (!empty($cleanEmail)) {
            return $cleanEmail;
        }

        return null;
    }

    /**
     * LDAP DN string içerisinden en yakın OU (Organizational Unit) değerini ayıklar.
     * Örn: CN=Ahmet Yilmaz,OU=Dept_IT_Group_OU,DC=example,DC=local -> Dept_IT_Group_OU
     */
    public function parseRawOuFromDn(string $dn): string
    {
        $parts = explode(',', $dn);
        foreach ($parts as $part) {
            $part = trim($part);
            if (stripos($part, 'OU=') === 0) {
                return substr($part, 3);
            }
        }
        return 'Genel';
    }

    /**
     * Active Directory bağlantısını ve verilen kullanıcı bilgilerini test eder.
     */
    public function testConnection(string $username, string $password): bool|array
    {
        if (!function_exists('ldap_connect')) {
            return false;
        }

        $host = SystemSetting::get('ldap_host', '192.0.2.10');
        $port = (int)SystemSetting::get('ldap_port', 389);
        $baseDn = $this->getBaseDn();
        $bindDn = SystemSetting::get('ldap_bind_dn', 'btadmin');
        $bindPassword = SystemSetting::get('ldap_bind_password');
        $userAttr = strtolower(SystemSetting::get('ldap_user_attribute', 'samaccountname'));

        $conn = @ldap_connect("ldap://{$host}:{$port}");
        if (!$conn) {
            return false;
        }

        ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($conn, LDAP_OPT_REFERRALS, 0);

        if (SystemSetting::get('ldap_use_tls', 'false') === 'true') {
            @ldap_start_tls($conn);
        }

        if ($bindDn && $bindPassword) {
            $bind = @ldap_bind($conn, $bindDn, $bindPassword);
            if (!$bind) {
                @ldap_unbind($conn);
                return false;
            }
        }

        $filter = "({$userAttr}=" . ldap_escape($username, '', LDAP_ESCAPE_FILTER) . ")";
        $search = @ldap_search($conn, $baseDn, $filter);
        if (!$search) {
            @ldap_unbind($conn);
            return false;
        }

        $entries = @ldap_get_entries($conn, $search);
        if (!$entries || $entries['count'] === 0) {
            @ldap_unbind($conn);
            return false;
        }

        $userEntry = $entries[0];
        $userDn = $userEntry['dn'];
        $uac = (int)($userEntry['useraccountcontrol'][0] ?? 0);

        // DEVRE DIŞI HESAP (Bit 2: ACCOUNTDISABLE) VEYA Disable_Account OU KONTROLÜ
        $isDisabledAcc = ($uac & 2) === 2 || str_contains(strtolower($userDn), 'disable');

        if ($isDisabledAcc) {
            // Hesabı kapalı olan kullanıcının OpsDock veritabanındaki durumunu anında pasif yap
            User::where('username', strtolower($username))
                ->orWhere('dn', $userDn)
                ->update(['status' => false]);

            @ldap_unbind($conn);
            return false;
        }

        $userBind = @ldap_bind($conn, $userDn, $password);
        if (!$userBind) {
            @ldap_unbind($conn);
            return false;
        }

        $name = $userEntry['givenname'][0] ?? null;
        $surname = $userEntry['sn'][0] ?? null;
        $cn = $userEntry['cn'][0] ?? $username;

        if (!$name) {
            $parts = explode(' ', $cn);
            $name = $parts[0] ?? $username;
            $surname = isset($parts[1]) ? implode(' ', array_slice($parts, 1)) : '';
        }

        $rawOu = $this->parseRawOuFromDn($userDn);

        $attrData = [
            'username' => $username,
            'name' => $name,
            'surname' => $surname ?? '',
            'email' => $this->formatCorporateEmail($username, $userEntry['mail'][0] ?? null),
            'title' => $userEntry['title'][0] ?? 'Personel',
            'raw_ou' => $rawOu,
            'objectguid' => isset($userEntry['objectguid'][0]) ? bin2hex($userEntry['objectguid'][0]) : null,
            'dn' => $userDn,
        ];

        @ldap_unbind($conn);
        return $attrData;
    }

    /**
     * LDAP Sync Kuralı:
     * 1. AD'den gelen OU değerini departments.ldap_ou ile eşleştir.
     * 2. Eşleşme bulunursa: mevcut departman kaydını kullan; name, manager_id, is_active alanlarına KESİNLİKLE dokunma!
     * 3. Eşleşme bulunamazsa: yeni departman oluştur (ldap_ou = rawOu, name = rawOu, is_active = true).
     * 4. EĞER kullanıcının is_custom_email = true ise, e-posta adresini AD'den gelen mail ile EZME!
     * 5. E-postalar varsayılan olarak @example.net / @example.com olarak kaydedilir.
     */
    public function syncUser(array $attributes): User
    {
        $rawOu = $attributes['raw_ou'] ?? 'Genel';
        $username = strtolower($attributes['username']);

        // 1. Departman Eşleştirme (ldap_ou üzerinden)
        $department = Department::where('ldap_ou', $rawOu)->first();

        if (!$department) {
            $code = strtoupper(Str::slug($rawOu, '_'));
            if (Department::where('code', $code)->exists()) {
                $code = $code . '_' . rand(100, 999);
            }

            // Yeni OU bulunduğunda otomatik departman olarak oluştur
            $department = Department::create([
                'code' => $code,
                'name' => $rawOu,
                'ldap_ou' => $rawOu,
                'is_active' => true,
            ]);
        }

        $existingUser = User::where('username', $username)->first();

        $userPayload = [
            'department_id' => $department ? $department->id : null,
            'name' => $attributes['name'],
            'surname' => $attributes['surname'] ?? '',
            'title' => $attributes['title'] ?? 'Personel',
            'status' => true,
            'is_ldap_user' => true,
            'dn' => $attributes['dn'] ?? null,
            'objectguid' => $attributes['objectguid'] ?? null,
            'last_login_at' => now(),
        ];

        if (!empty($attributes['employee_no'])) {
            $userPayload['employee_no'] = $attributes['employee_no'];
        }

        // EĞER KULLANICI MEVCUT VE is_custom_email = true İSE, E-POSTA ADRESİNİ EZME!
        if (!$existingUser || !$existingUser->is_custom_email) {
            $rawEmail = $this->formatCorporateEmail($username, $attributes['email'] ?? null);

            if ($rawEmail) {
                // Çakışan e-posta kontrolü (Başka kullanıcı tarafından kullanılıyorsa boş bırak)
                $duplicateCheck = User::where('email', $rawEmail)
                    ->where('username', '!=', $username)
                    ->first();

                if ($duplicateCheck) {
                    $rawEmail = null;
                }
            }

            $userPayload['email'] = $rawEmail;
        }

        if (!$existingUser) {
            $userPayload['password'] = Hash::make(Str::random(16));
        }

        $user = User::updateOrCreate(
            ['username' => $username],
            $userPayload
        );

        // 🛡️ Active Directory OU Öncelikli Kuralı:
        // Eğer personel OU=IT, ou=erp veya ou=administrative altındaysa otomatik uzman rolü ve çözücü yetkisi ver
        $normDn = strtolower($user->dn ?? '');
        if (str_contains($normDn, 'ou=it,')) {
            if (!$user->hasRole('it_manager') && !$user->hasRole('it_specialist')) {
                $user->assignRole('it_specialist');
            }
            $user->can_handle_tickets = true;
            $user->save();
        } elseif (str_contains($normDn, 'ou=erp')) {
            if (!$user->hasRole('erp_manager') && !$user->hasRole('erp_specialist')) {
                $user->assignRole('erp_specialist');
            }
            $user->can_handle_tickets = true;
            $user->save();
        } elseif (str_contains($normDn, 'ou=administrative')) {
            if (!$user->hasRole('administrative_manager') && !$user->hasRole('administrative_specialist')) {
                $user->assignRole('administrative_specialist');
            }
            $user->can_handle_tickets = true;
            $user->save();
        }

        // Her personele standart 'user' rolünü tanımla
        if (!$user->hasRole('user')) {
            $user->assignRole('user');
        }

        return $user;
    }

    /**
     * Active Directory üzerindeki tüm kullanıcıları ve OU'ları senkronize eder.
     * Devre dışı hesaplar (userAccountControl & 2) veya Disable_Account OU'lar filtresiyle HARİÇ tutulur!
     */
    public function syncAllUsers(): array
    {
        if (!function_exists('ldap_connect')) {
            return ['status' => false, 'message' => 'PHP LDAP eklentisi aktif değil.', 'count' => 0];
        }

        $host = SystemSetting::get('ldap_host', '192.0.2.10');
        $port = (int)SystemSetting::get('ldap_port', 389);
        $baseDn = $this->getBaseDn();
        $bindDn = SystemSetting::get('ldap_bind_dn', 'btadmin');
        $bindPassword = SystemSetting::get('ldap_bind_password');
        $userAttrKey = strtolower(SystemSetting::get('ldap_user_attribute', 'samaccountname'));

        $conn = @ldap_connect("ldap://{$host}:{$port}");
        if (!$conn) {
            return ['status' => false, 'message' => "LDAP Sunucusuna bağlanılamadı: {$host}:{$port}", 'count' => 0];
        }

        ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($conn, LDAP_OPT_REFERRALS, 0);

        if (SystemSetting::get('ldap_use_tls', 'false') === 'true') {
            @ldap_start_tls($conn);
        }

        if ($bindDn && $bindPassword) {
            $bind = @ldap_bind($conn, $bindDn, $bindPassword);
            if (!$bind) {
                $error = ldap_error($conn);
                @ldap_unbind($conn);
                return ['status' => false, 'message' => "Admin Bind Bağlantı Hatası: {$error}", 'count' => 0];
            }
        }

        // TÜM PERSONEL HESAPLARINI ÇEKİYORUZ (Aktif ve Pasif/Disable_Account olan tüm hesaplar)
        // Böylece AD'de pasife alınmış veya Disable_Account OU'suna taşınmış personeller anında tespit edilir
        $filter = "(&(objectCategory=person)(objectClass=user)(!(sAMAccountName=*$)))";
        $search = @ldap_search($conn, $baseDn, $filter, [
            'dn', 'samaccountname', 'useraccountcontrol', 'givenname', 'sn', 'cn', 'mail', 'title', 'objectguid', 'employeeid', 'employeenumber'
        ]);

        if (!$search) {
            $error = ldap_error($conn);
            @ldap_unbind($conn);
            return ['status' => false, 'message' => "LDAP Sorgu Hatası: {$error}", 'count' => 0];
        }

        $entries = @ldap_get_entries($conn, $search);
        if (!$entries) {
            @ldap_unbind($conn);
            return ['status' => false, 'message' => 'Active Directory üzerinde kayıt bulunamadı.', 'count' => 0];
        }

        $syncedCount = 0;
        $disabledCount = 0;
        $activeOusInAd = [];
        $activeUsernamesInAd = [];

        for ($i = 0; $i < $entries['count']; $i++) {
            $e = $entries[$i];
            $username = $e[$userAttrKey][0] ?? ($e['samaccountname'][0] ?? null);

            if (!$username) {
                continue;
            }

            $userDn = $e['dn'];
            $uac = (int)($e['useraccountcontrol'][0] ?? 0);
            $objectguid = isset($e['objectguid'][0]) ? bin2hex($e['objectguid'][0]) : null;
            $rawOu = $this->parseRawOuFromDn($userDn);

            // DEVRE DIŞI HESAP (Bit 2: ACCOUNTDISABLE) VEYA Disable_Account OU KONTROLÜ
            $isDisabledAcc = ($uac & 2) === 2 || str_contains(strtolower($userDn), 'disable') || str_contains(strtolower($rawOu), 'disable');

            if ($isDisabledAcc) {
                // Hesabı kapalı olan kullanıcı veritabanında varsa pasife al (status = false) ve atla
                User::where('username', strtolower($username))
                    ->orWhere('dn', $userDn)
                    ->when($objectguid, fn($q) => $q->orWhere('objectguid', $objectguid))
                    ->update([
                        'status' => false,
                        'dn' => $userDn,
                    ]);
                $disabledCount++;
                continue;
            }

            $activeUsernamesInAd[] = strtolower($username);

            $name = $e['givenname'][0] ?? null;
            $surname = $e['sn'][0] ?? null;
            $cn = $e['cn'][0] ?? $username;

            if (!$name) {
                $parts = explode(' ', $cn);
                $name = $parts[0] ?? $username;
                $surname = isset($parts[1]) ? implode(' ', array_slice($parts, 1)) : '';
            }

            $activeOusInAd[] = $rawOu;

            $employeeNo = $e['employeeid'][0] ?? ($e['employeenumber'][0] ?? null);

            $attrData = [
                'username' => $username,
                'name' => $name,
                'surname' => $surname ?? '',
                'email' => $this->formatCorporateEmail($username, $e['mail'][0] ?? null),
                'title' => $e['title'][0] ?? 'Personel',
                'raw_ou' => $rawOu,
                'objectguid' => $objectguid,
                'dn' => $userDn,
                'employee_no' => $employeeNo,
            ];

            $user = $this->syncUser($attrData);
            $syncedCount++;
        }

        // AD'de artık bulunmayan veya silinmiş olan tüm LDAP kullanıcılarını pasife çek
        if (!empty($activeUsernamesInAd)) {
            User::where('is_ldap_user', true)
                ->where('username', '!=', 'admin')
                ->whereNotIn('username', $activeUsernamesInAd)
                ->where('status', true)
                ->update(['status' => false]);
        }

        // AD'den silinmiş OU kuralı: Silinmiş OU'lar veritabanından SİLİNMEZ, is_active = false yapılır.
        $uniqueActiveOus = array_unique($activeOusInAd);
        if (!empty($uniqueActiveOus)) {
            Department::whereNotIn('ldap_ou', $uniqueActiveOus)->update(['is_active' => false]);
        }

        @ldap_unbind($conn);

        AuditService::logLdap("Sunucu: {$host}", $syncedCount, $disabledCount, !auth()->check());

        return [
            'status' => true,
            'message' => "Active Directory sunucusundan ({$host}) toplam {$syncedCount} aktif kullanıcı senkronize edildi. {$disabledCount} devre dışı hesap ayıklandı!",
            'count' => $syncedCount,
        ];
    }
}
