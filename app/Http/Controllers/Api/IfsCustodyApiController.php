<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\IfsCustodyItem;
use App\Models\SystemSetting;
use App\Services\AuditService;
use App\Services\InventoryCustodyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IfsCustodyApiController extends Controller
{
    /**
     * IFS API Durum ve Bağlantı Kontrol Ucu
     * GET /api/v1/ifs/status
     */
    public function status(Request $request): JsonResponse
    {
        if (!$this->validateApiToken($request)) {
            return response()->json([
                'success' => false,
                'error'   => 'Yetkisiz erişim. Geçersiz veya eksik IFS API anahtarı (Bearer Token / X-IFS-API-KEY).',
            ], 401);
        }

        return response()->json([
            'success'      => true,
            'service'      => 'OpsDock Enterprise - Şemasız Esnek IFS Entegrasyon API (Zimmet, Envanter, Lisans)',
            'version'      => '3.5',
            'schema_mode'  => 'flexible_auto_mapping (Tek API ucu veya ayrı modül uçları kullanılabilir)',
            'stats'        => [
                'custody' => [
                    'total_items'   => IfsCustodyItem::count(),
                    'active_items'  => IfsCustodyItem::where('status', 'active')->count(),
                    'matched_users' => IfsCustodyItem::whereNotNull('matched_user_id')->count(),
                    'last_synced'   => IfsCustodyItem::max('last_synced_at'),
                ],
                'inventory' => [
                    'total_assets'  => \App\Models\Asset::count(),
                    'in_stock'      => \App\Models\Asset::where('status', 'in_stock')->count(),
                    'assigned'      => \App\Models\Asset::where('status', 'assigned')->count(),
                    'categories'    => \App\Models\AssetCategory::whereNotNull('ifs_object_no')->count(),
                ],
                'contracts' => [
                    'total'         => \App\Models\ItContract::count(),
                    'active'        => \App\Models\ItContract::active()->count(),
                    'expiring_soon' => \App\Models\ItContract::expiringSoon(30)->count(),
                    'expired'       => \App\Models\ItContract::expired()->count(),
                ],
            ],
            'endpoints'    => [
                'master_sync'    => url('/api/v1/ifs/sync'),
                'custody_sync'   => url('/api/v1/ifs/custody-sync'),
                'assets_sync'    => url('/api/v1/ifs/assets-sync'),
                'contracts_sync' => url('/api/v1/ifs/contracts-sync'),
            ],
        ]);
    }

    /**
     * TEK ANA ENTEGRASYON KAPISI (MASTER SYNC)
     * IFS'ten Zimmet, Envanter veya Lisans/Sözleşme verisini tek bir adresten kabul eder.
     * Gönderilen JSON verisinin yapısını otomatik analiz ederek ilgili modüle kaydeder.
     * GET|POST /api/v1/ifs/sync
     */
    public function masterSync(Request $request, InventoryCustodyService $service): JsonResponse
    {
        if ($request->isMethod('GET')) {
            $token = SystemSetting::get('ifs_api_token') ?: 'opsdock_ifs_...';
            return response()->json([
                'service'        => 'OpsDock Enterprise - IFS ERP Tek Ana Entegrasyon Servisi (Master Sync API)',
                'status'         => 'ready',
                'version'        => '3.5',
                'description'    => 'Bu tek uç nokta IFS ERP\'den gelen verileri merkezden kabul eder. İster Zimmet, ister Envanter (900-916), ister IT Sözleşme/Lisans verisi gönderin; OpsDock gelen verinin alanlarını otomatik algılar ve ilgili modüle kaydeder.',
                'endpoint'       => [
                    'method'     => 'POST',
                    'url'        => url('/api/v1/ifs/sync'),
                    'headers'    => [
                        'Content-Type'  => 'application/json',
                        'Authorization' => 'Bearer ' . $token,
                        'X-IFS-API-KEY' => $token . ' (Alternatif Header)',
                    ],
                ],
                'how_it_works'   => [
                    '1_auto_detect'   => 'Gönderilen JSON listesindeki ilk elemanın alanlarına bakılarak otomatik olarak modül belirlenir (Zimmet / Envanter / Sözleşme).',
                    '2_explicit_type' => 'İsteğe bağlı olarak URL parametresi (?type=zimmet|envanter|sozlesme) veya gövdede {"type": "contracts", "items": [...]} belirtilebilir.',
                    '3_multi_batch'   => 'Dilerseniz tek bir istekte {"custody": [...], "assets": [...], "contracts": [...]} şeklinde çoklu modül paketi gönderebilirsiniz.',
                ],
                'sample_payloads' => [
                    'zimmet' => [
                        [
                            'ZIMMET_NO'     => 'ZIM-2026-001',
                            'KISI'          => '18125',
                            'KISI_ADI'      => 'Demo User',
                            'TCKN'          => '12345678901',
                            'EKIPMAN_KODU'  => 'BILG-0012',
                            'EKIPMAN_ADI'   => 'Dell Latitude 5540 Laptop',
                            'SERI_NO'       => '8XYZ987',
                            'TESLIM_TARIHI' => '2026-01-15',
                        ],
                    ],
                    'envanter' => [
                        [
                            'MchCode'           => '900-PC-0042',
                            'MchName'           => 'Lenovo ThinkPad P16',
                            'SupMchCode'        => '900',
                            'GroupId'           => 'IT',
                            'SerialNo'          => 'PF2X991A',
                            'OperationalStatus' => 'InOperation',
                            'PurchPrice'        => 45000,
                            'Cf_Sabit_Kiymet_Mi'=> 'Evet',
                        ],
                    ],
                    'sozlesme' => [
                        [
                            'BelgeNo'       => 'SOZ-2026-MICROSOFT',
                            'BelgeTanimi'   => 'Microsoft 365 E3 Kurumsal Lisans',
                            'CariAdi'       => 'Bilge Adam Bilgi Teknolojileri A.Ş.',
                            'CariNo'        => 'CAR-00451',
                            'GecBasTar'     => '2026-01-01',
                            'GecBitTar'     => '2026-12-31',
                            'Tutar'         => 185000,
                            'DovizKodu'     => 'TRY',
                            'BelgeTuru'     => 'Lisans',
                            'LisansTuru'    => 'Yıllık',
                            'Adet'          => 150,
                        ],
                    ],
                ],
            ], 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        if (SystemSetting::get('ifs_api_enabled', 'true') !== 'true') {
            return response()->json([
                'success' => false,
                'error'   => 'IFS API entegrasyonu yönetim panelinden devre dışı bırakılmış.',
            ], 503);
        }

        if (!$this->validateApiToken($request)) {
            return response()->json([
                'success' => false,
                'error'   => 'Yetkisiz erişim. Geçersiz veya eksik IFS API anahtarı (Bearer Token / X-IFS-API-KEY).',
            ], 401);
        }

        $payload = $request->all();
        if (empty($payload)) {
            $rawContent = $request->getContent();
            if (!empty($rawContent)) {
                $payload = json_decode($rawContent, true) ?: [];
            }
        }

        if (empty($payload)) {
            return response()->json([
                'success' => false,
                'error'   => 'Boş JSON gövdesi gönderildi.',
            ], 422);
        }

        // Çoklu Bölümlü Paket Kontrolü (Aynı anda zimmet, envanter veya sözleşme içeren gövde)
        $custodyBatch  = $this->extractSectionItems($payload, ['custody', 'zimmet', 'zimmetler', 'personel_zimmet']);
        $assetBatch    = $this->extractSectionItems($payload, ['assets', 'envanter', 'cihazlar', 'equipment', 'functional_objects']);
        $contractBatch = $this->extractSectionItems($payload, ['contracts', 'sozlesme', 'sozlesmeler', 'lisans', 'lisanslar', 'it_contracts']);

        if (!empty($custodyBatch) || !empty($assetBatch) || !empty($contractBatch)) {
            $results = [];
            if (!empty($custodyBatch)) {
                $results['custody'] = $service->syncIfsCustodyItems($custodyBatch);
            }
            if (!empty($assetBatch)) {
                $results['assets'] = $service->syncAssetsFromIfs($assetBatch);
            }
            if (!empty($contractBatch)) {
                $results['contracts'] = $service->syncContractsFromIfs($contractBatch);
            }

            AuditService::log(
                'ifs.api_master_sync_batch',
                "IFS API Master Sync çoklu paket işlendi: " . json_encode($results, JSON_UNESCAPED_UNICODE),
                'inventory',
                'info',
                null,
                null,
                $results
            );

            return response()->json([
                'success' => true,
                'mode'    => 'multi_section_batch',
                'message' => 'IFS çoklu modül paketi başarıyla ayrıştırıldı ve ilgili modüllere işlendi.',
                'summary' => $results,
            ]);
        }

        // Tekil Liste veya Standart Sarmalanmış Paket
        $items = $this->extractItemsFromPayload($payload);
        if (empty($items)) {
            return response()->json([
                'success' => false,
                'error'   => 'JSON içerisinde işlenebilecek kayıt listesi veya nesne bulunamadı.',
            ], 422);
        }

        $explicitType = $request->query('type') ?: ($payload['type'] ?? ($payload['module'] ?? ($payload['target'] ?? null)));
        $sampleRow = is_array($items[0] ?? null) ? $items[0] : [];
        $target = $this->resolveTargetModule($explicitType, $sampleRow);

        switch ($target) {
            case 'contracts':
                $result = $service->syncContractsFromIfs($items);
                $message = "IFS IT lisans & sözleşme verileri başarıyla işlendi: {$result['created']} yeni, {$result['updated']} güncellenen.";
                $auditCat = 'contracts';
                break;

            case 'assets':
                $result = $service->syncAssetsFromIfs($items);
                $message = "IFS envanter nesneleri başarıyla işlendi: {$result['created']} yeni cihaz, {$result['updated']} güncellenen.";
                $auditCat = 'inventory';
                break;

            case 'custody':
            default:
                $target = 'custody';
                $result = $service->syncIfsCustodyItems($items);
                $message = "IFS zimmet verileri başarıyla işlendi: {$result['created']} yeni, {$result['updated']} güncellenen ({$result['matched']} kullanıcı eşleşti).";
                $auditCat = 'inventory';
                break;
        }

        AuditService::log(
            'ifs.api_master_sync',
            "IFS API Master Sync ({$target}) işlendi: " . $message,
            $auditCat,
            'info',
            null,
            null,
            $result
        );

        return response()->json([
            'success'     => true,
            'module'      => $target,
            'detected_by' => $explicitType ? 'explicit_parameter' : 'smart_payload_inspection',
            'message'     => $message,
            'summary'     => $result,
        ]);
    }

    /**
     * IFS'ten Şemasız Tekil veya Toplu Zimmet Verisi Alma Ucu
     * POST /api/v1/ifs/custody-sync
     */
    public function syncCustody(Request $request, InventoryCustodyService $service): JsonResponse
    {
        if ($request->isMethod('GET')) {
            $token = SystemSetting::get('ifs_api_token') ?: 'opsdock_ifs_...';
            return response()->json([
                'service'     => 'OpsDock Enterprise - IFS Zimmet Senkronizasyon Servisi',
                'status'      => 'ready',
                'info'        => 'Bu uç nokta IFS tarafından veri kabul etmek için POST metodunu beklemektedir.',
                'how_to_use'  => [
                    'method'  => 'POST',
                    'url'     => url('/api/v1/ifs/custody-sync'),
                    'headers' => [
                        'Content-Type'  => 'application/json',
                        'Authorization' => 'Bearer ' . $token,
                    ],
                    'schema_support' => 'Esnek / Şemasız (IFS kolon isimleri dönüştürülmeden olduğu gibi gönderilebilir)',
                ],
                'master_sync_url' => url('/api/v1/ifs/sync'),
                'status_url'      => url('/api/v1/ifs/status'),
            ], 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        if (SystemSetting::get('ifs_api_enabled', 'true') !== 'true') {
            return response()->json([
                'success' => false,
                'error'   => 'IFS API entegrasyonu şu anda yönetim panelinden devre dışı bırakılmış.',
            ], 503);
        }

        if (!$this->validateApiToken($request)) {
            return response()->json([
                'success' => false,
                'error'   => 'Yetkisiz erişim. Geçersiz veya eksik IFS API anahtarı.',
            ], 401);
        }

        $items = $this->extractItemsFromPayload($request->all());

        if (empty($items)) {
            return response()->json([
                'success' => false,
                'error'   => 'Boş JSON gövdesi gönderildi.',
            ], 422);
        }

        $result = $service->syncIfsCustodyItems($items);

        AuditService::log(
            'ifs.api_sync',
            "IFS API üzerinden zimmet verisi alındı: {$result['created']} yeni, {$result['updated']} güncellenen ({$result['matched']} kullanıcı eşleşti).",
            'inventory',
            'info',
            null,
            null,
            $result
        );

        return response()->json([
            'success' => true,
            'message' => 'IFS zimmet verileri ham yapısıyla alındı ve OpsDock alan eşleştirme kurallarıyla işlendi.',
            'summary' => $result,
        ]);
    }

    /**
     * IFS'ten Şemasız Fonksiyonel/Seri Nesneleri (Envanter Cihazlarını) Alma Ucu
     * POST /api/v1/ifs/assets-sync
     */
    public function syncAssets(Request $request, InventoryCustodyService $service): JsonResponse
    {
        if ($request->isMethod('GET')) {
            $token = SystemSetting::get('ifs_api_token') ?: 'opsdock_ifs_...';
            return response()->json([
                'service'     => 'OpsDock Enterprise - IFS Envanter & Fonksiyonel Nesne Senkronizasyon Servisi',
                'status'      => 'ready',
                'info'        => 'Bu uç nokta IFS tarafından envanter cihazlarını kabul etmek için POST metodunu beklemektedir.',
                'how_to_use'  => [
                    'method'  => 'POST',
                    'url'     => url('/api/v1/ifs/assets-sync'),
                    'headers' => [
                        'Content-Type'  => 'application/json',
                        'Authorization' => 'Bearer ' . $token,
                    ],
                    'schema_support' => 'Esnek / Şemasız (MchCode, MchName, SupMchCode, SerialNo vb. IFS kolonları)',
                ],
                'master_sync_url' => url('/api/v1/ifs/sync'),
            ], 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        if (SystemSetting::get('ifs_api_enabled', 'true') !== 'true') {
            return response()->json([
                'success' => false,
                'error'   => 'IFS API entegrasyonu yönetim panelinden devre dışı bırakılmış.',
            ], 503);
        }

        if (!$this->validateApiToken($request)) {
            return response()->json([
                'success' => false,
                'error'   => 'Yetkisiz erişim. Geçersiz veya eksik IFS API anahtarı.',
            ], 401);
        }

        $items = $this->extractItemsFromPayload($request->all());

        if (empty($items)) {
            return response()->json([
                'success' => false,
                'error'   => 'Boş JSON gövdesi gönderildi.',
            ], 422);
        }

        $result = $service->syncAssetsFromIfs($items);

        AuditService::log(
            'ifs.api_assets_sync',
            "IFS API üzerinden envanter nesneleri alındı: {$result['created']} yeni cihaz, {$result['updated']} güncellenen.",
            'inventory',
            'info',
            null,
            null,
            $result
        );

        return response()->json([
            'success' => true,
            'message' => 'IFS envanter nesneleri alındı ve kategorilere işlendi.',
            'summary' => $result,
        ]);
    }

    /**
     * IFS'ten Şemasız IT Lisans ve Sözleşmelerini Alma Ucu
     * POST /api/v1/ifs/contracts-sync
     */
    public function syncContracts(Request $request, InventoryCustodyService $service): JsonResponse
    {
        if ($request->isMethod('GET')) {
            $token = SystemSetting::get('ifs_api_token') ?: 'opsdock_ifs_...';
            return response()->json([
                'service'     => 'OpsDock Enterprise - IFS IT Lisans & Sözleşme Senkronizasyon Servisi',
                'status'      => 'ready',
                'info'        => 'Bu uç nokta IFS tarafından IT lisans ve sözleşme verilerini kabul etmek için POST metodunu beklemektedir.',
                'how_to_use'  => [
                    'method'  => 'POST',
                    'url'     => url('/api/v1/ifs/contracts-sync'),
                    'headers' => [
                        'Content-Type'  => 'application/json',
                        'Authorization' => 'Bearer ' . $token,
                    ],
                    'schema_support' => 'Esnek / Şemasız (Belge No, Cari Adı, Tutar, Gec Bas Tar, Gec Bit Tar vb.)',
                ],
                'master_sync_url' => url('/api/v1/ifs/sync'),
            ], 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        if (SystemSetting::get('ifs_api_enabled', 'true') !== 'true') {
            return response()->json([
                'success' => false,
                'error'   => 'IFS API entegrasyonu yönetim panelinden devre dışı bırakılmış.',
            ], 503);
        }

        if (!$this->validateApiToken($request)) {
            return response()->json([
                'success' => false,
                'error'   => 'Yetkisiz erişim. Geçersiz veya eksik IFS API anahtarı.',
            ], 401);
        }

        $items = $this->extractItemsFromPayload($request->all());

        if (empty($items)) {
            return response()->json([
                'success' => false,
                'error'   => 'Boş JSON gövdesi gönderildi.',
            ], 422);
        }

        $result = $service->syncContractsFromIfs($items);

        AuditService::log(
            'ifs.api_contracts_sync',
            "IFS API üzerinden IT lisans & sözleşme verileri alındı: {$result['created']} yeni, {$result['updated']} güncellenen.",
            'contracts',
            'info',
            null,
            null,
            $result
        );

        return response()->json([
            'success' => true,
            'message' => 'IFS IT lisans ve sözleşme kayıtları alındı ve işlendi.',
            'summary' => $result,
        ]);
    }

    /**
     * Gönderilen JSON gövdesinden kayıt listesini esnekçe ayıklar
     */
    protected function extractItemsFromPayload(array $payload): array
    {
        if (isset($payload['items']) && is_array($payload['items'])) {
            return $payload['items'];
        }
        if (isset($payload['value']) && is_array($payload['value'])) {
            return $payload['value'];
        }
        if (isset($payload['data']) && is_array($payload['data'])) {
            return $payload['data'];
        }
        if (isset($payload['records']) && is_array($payload['records'])) {
            return $payload['records'];
        }
        if (isset($payload[0]) && is_array($payload[0])) {
            return $payload;
        }
        if (!empty($payload) && is_array($payload)) {
            return [$payload];
        }
        return [];
    }

    /**
     * Çoklu bölümlü gövdelerde (custody, assets, contracts) ilgili anahtarı bulur
     */
    protected function extractSectionItems(array $payload, array $candidateKeys): array
    {
        foreach ($candidateKeys as $key) {
            if (isset($payload[$key]) && is_array($payload[$key])) {
                $data = $payload[$key];
                if (isset($data[0]) && is_array($data[0])) {
                    return $data;
                }
                if (isset($data['items']) && is_array($data['items'])) {
                    return $data['items'];
                }
                if (!empty($data) && is_array($data)) {
                    return [$data];
                }
            }
        }
        return [];
    }

    /**
     * Akıllı Alan Analizi: JSON içeriğine göre hedef modülü (contracts, assets, custody) belirler
     */
    protected function resolveTargetModule(?string $explicitType, array $sampleRow): string
    {
        if (!empty($explicitType)) {
            $clean = strtolower(trim($explicitType));
            if (in_array($clean, ['contracts', 'contract', 'sozlesme', 'sozlesmeler', 'lisans', 'lisanslar', 'it_contracts'], true)) {
                return 'contracts';
            }
            if (in_array($clean, ['assets', 'asset', 'envanter', 'cihaz', 'cihazlar', 'equipment', 'functional_objects'], true)) {
                return 'assets';
            }
            if (in_array($clean, ['custody', 'zimmet', 'zimmetler', 'personel_zimmet'], true)) {
                return 'custody';
            }
        }

        // Akıllı Alan Analizi (Smart Key Inspection)
        $normalizedKeys = [];
        foreach (array_keys($sampleRow) as $k) {
            $normalizedKeys[] = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string)$k));
        }

        // 1. Sözleşme / Lisans Belirteçleri
        $contractSignals = [
            'belgeno', 'belgenumara', 'documentno', 'carino', 'carikodu', 'vendorno',
            'cariadi', 'vendorname', 'suppliername', 'lisansturu', 'licensetype',
            'lisanskaynagi', 'licensesource', 'gecbastar', 'gecbittar', 'sozlesmeno',
            'contractno', 'sozlesme', 'lisans', 'dovizkodu'
        ];
        foreach ($contractSignals as $signal) {
            if (in_array($signal, $normalizedKeys, true)) {
                return 'contracts';
            }
        }

        // 2. Zimmet Belirteçleri (Kişi ve teslim odaklı alanlar)
        $custodySignals = [
            'zimmetno', 'kisi', 'kisikodu', 'personid', 'empid', 'employeeno',
            'sicil', 'sicilno', 'tckn', 'tckimlik', 'kisiadi', 'teslimalan',
            'teslimtarihi', 'personel', 'personelno', 'adsoyad'
        ];
        foreach ($custodySignals as $signal) {
            if (in_array($signal, $normalizedKeys, true)) {
                return 'custody';
            }
        }

        // 3. Envanter / Ekipman Belirteçleri
        $assetSignals = [
            'mchcode', 'supmchcode', 'nesneno', 'aitoldugunesneno', 'operationalstatus',
            'groupid', 'serino', 'serialno', 'partno', 'cfsabitkiymetmi', 'cfkiralikmi'
        ];
        foreach ($assetSignals as $signal) {
            if (in_array($signal, $normalizedKeys, true)) {
                return 'assets';
            }
        }

        // Varsayılan zimmet
        return 'custody';
    }

    /**
     * Zamanlayıcı (Task Scheduler) ve iç tetikleyicilerin IFS senkronizasyonunu
     * IIS AppPool kullanıcısı (tek Windows kimliği) üzerinden çalıştırması için uç nokta.
     * POST /api/v1/ifs/trigger-live-sync
     */
    public function triggerLiveSync(Request $request, \App\Services\Ifs\IfsSyncService $syncService): JsonResponse
    {
        if (!$this->validateApiToken($request)) {
            return response()->json([
                'success' => false,
                'error'   => 'Yetkisiz erişim. Geçersiz veya eksik IFS API anahtarı.',
            ], 401);
        }

        set_time_limit(300);

        if ($request->boolean('test')) {
            return response()->json($syncService->testConnection());
        }

        $type  = strtolower((string) $request->input('type', 'custody'));
        $limit = (int) $request->input('limit', 0);

        $results = [];
        $allSuccess = true;

        if (in_array($type, ['all', 'personnel'], true)) {
            $results['personnel'] = $syncService->syncPersonnel($limit, true, false);
            if (!($results['personnel']['success'] ?? false)) {
                $allSuccess = false;
            }
        }

        if (in_array($type, ['all', 'equipment'], true)) {
            $results['equipment'] = $syncService->syncEquipment($limit);
            if (!($results['equipment']['success'] ?? false)) {
                $allSuccess = false;
            }
        }

        if (in_array($type, ['all', 'custody'], true)) {
            $results['custody'] = $syncService->syncCustody($limit);
            if (!($results['custody']['success'] ?? false)) {
                $allSuccess = false;
            }
        }

        if (in_array($type, ['all', 'offboarding'], true)) {
            $alerts = $syncService->getOffboardingAlerts();
            $results['offboarding'] = [
                'success' => true,
                'count'   => count($alerts),
            ];
        }

        return response()->json([
            'success' => $allSuccess,
            'type'    => $type,
            'results' => $results,
        ], $allSuccess ? 200 : 500);
    }

    protected function validateApiToken(Request $request): bool
    {
        $expectedToken = trim((string) SystemSetting::get('ifs_api_token', ''));
        if ($expectedToken === '') {
            return false;
        }

        $providedToken = $request->bearerToken()
            ?: $request->header('X-IFS-API-KEY')
            ?: $request->input('api_token');

        return is_string($providedToken) && hash_equals($expectedToken, trim($providedToken));
    }
}
