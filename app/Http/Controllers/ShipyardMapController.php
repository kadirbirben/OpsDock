<?php

namespace App\Http\Controllers;

use App\Models\ShipyardMap;
use App\Models\ShipyardMapItem;
use App\Models\ShipyardMapLink;
use App\Models\SystemSetting;
use App\Services\AuditService;
use App\Services\ZabbixService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ShipyardMapController extends Controller
{
    protected function ensureCanAccess(): void
    {
        $user = auth()->user();
        if (!$user || !($user->isItStaff() || $user->isItManager() || $user->isSuperAdmin() || $user->canManageInventory())) {
            abort(403, 'Tersane Planı modülüne erişim yetkiniz bulunmuyor.');
        }
    }

    /**
     * İlk açılışta ana tersane haritasını (10.jpg) ve temel binaları otomatik hazırlar.
     */
    protected function ensureDefaultSiteMap(): ShipyardMap
    {
        $siteMap = ShipyardMap::where('type', 'site')->orderByDesc('is_default')->first();

        if (!$siteMap) {
            $siteMap = ShipyardMap::create([
                'name'       => 'OpsDock — Ana Saha Planı',
                'type'       => 'site',
                'image_path' => '/uploads/shipyard-maps/sample-site-map.svg',
                'is_default' => true,
                'created_by' => auth()->id(),
            ]);

            // 10.jpg üzerindeki ana yapıları başlangıç için interaktif bina olarak yerleştir (sürükleyip ince ayar yapılabilir)
            $defaultBuildings = [
                ['name' => 'İdari Bina', 'code' => 'BINA-IDARI', 'x_percent' => 87.2, 'y_percent' => 69.5, 'notes' => 'Ana giriş yanı İdari Bina (Kat planları eklenebilir)'],
                ['name' => 'Sosyal Bina', 'code' => 'BINA-SOSYAL', 'x_percent' => 76.2, 'y_percent' => 53.0, 'notes' => 'Sosyal Bina (Kat planları eklenebilir)'],
                ['name' => 'Boru / Makina / Elektrik Atölyesi', 'code' => 'ATOLYE-BME', 'x_percent' => 65.5, 'y_percent' => 44.5, 'notes' => 'Boru, Makina ve Elektrik Atölyeleri'],
                ['name' => 'Ana Hangar (Üretim Holü)', 'code' => 'ATOLYE-HANGAR', 'x_percent' => 72.5, 'y_percent' => 65.0, 'notes' => 'OpsDock Ana Kapalı Hangar'],
            ];

            foreach ($defaultBuildings as $b) {
                ShipyardMapItem::create([
                    'map_id'     => $siteMap->id,
                    'type'       => 'building',
                    'name'       => $b['name'],
                    'code'       => $b['code'],
                    'x_percent'  => $b['x_percent'],
                    'y_percent'  => $b['y_percent'],
                    'notes'      => $b['notes'],
                    'created_by' => auth()->id(),
                ]);
            }
        }

        return $siteMap;
    }

    /**
     * İkinci görünüm: 2D Kamera Görüş Açısı haritasını otomatik hazırlar.
     */
    protected function ensureDefaultCameraFovMap(): ShipyardMap
    {
        $fovMap = ShipyardMap::where('type', 'camera_fov')->first();

        if (!$fovMap) {
            $fovMap = ShipyardMap::create([
                'name'       => 'OpsDock — Kamera Görüş Açıları (2D Plan)',
                'type'       => 'camera_fov',
                'image_path' => '/uploads/shipyard-maps/sample-site-map.svg',
                'is_default' => false,
                'created_by' => auth()->id(),
            ]);
        }

        return $fovMap;
    }

    /**
     * Ana İnteraktif Tersane Planı Sayfası
     * GET /shipyard-plan
     */
    public function index(ZabbixService $zabbix)
    {
        $this->ensureCanAccess();
        $this->ensureDefaultSiteMap();
        $this->ensureDefaultCameraFovMap();

        $zabbixSettings = $zabbix->getSettings();
        $zabbixLastSync = SystemSetting::get('zabbix_last_sync_at');

        return view('shipyard_plan.index', [
            'zabbixSettings' => [
                'enabled'      => $zabbixSettings['enabled'],
                'url'          => $zabbixSettings['url'],
                'auth_type'    => $zabbixSettings['auth_type'],
                'username'     => $zabbixSettings['username'],
                'has_token'    => $zabbixSettings['api_token'] !== '',
                'has_password' => $zabbixSettings['password'] !== '',
                'last_sync_at' => $zabbixLastSync,
            ],
        ]);
    }

    /**
     * Tüm haritaları, öğeleri ve bağlantıları JSON olarak döner.
     * GET /shipyard-plan/data
     */
    public function data(): JsonResponse
    {
        $this->ensureCanAccess();
        $this->ensureDefaultSiteMap();
        $this->ensureDefaultCameraFovMap();

        $maps = ShipyardMap::orderByRaw("CASE WHEN type = 'site' THEN 0 WHEN type = 'camera_fov' THEN 1 ELSE 2 END")
            ->orderBy('floor_order')
            ->orderBy('id')
            ->get();

        $items = ShipyardMapItem::orderBy('id')->get();
        $links = ShipyardMapLink::orderBy('id')->get();

        return response()->json([
            'success'             => true,
            'maps'                => $maps,
            'items'               => $items,
            'links'               => $links,
            'vector_layout'       => json_decode((string) SystemSetting::get('shipyard_vector_layout', 'null'), true),
            'zabbix_last_sync_at' => SystemSetting::get('zabbix_last_sync_at'),
        ]);
    }

    /**
     * Yeni kat planı ekle veya ana harita altlığını güncelle.
     * POST /shipyard-plan/maps
     */
    public function storeMap(Request $request): JsonResponse
    {
        $this->ensureCanAccess();

        $data = $request->validate([
            'name'                    => ['required', 'string', 'max:150'],
            'type'                    => ['required', 'in:site,floor,camera_fov'],
            'parent_building_item_id' => ['nullable', 'exists:shipyard_map_items,id'],
            'floor_order'             => ['nullable', 'integer'],
            'image'                   => ['required', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:25600'],
            'replace_map_id'          => ['nullable', 'exists:shipyard_maps,id'],
        ]);

        $file = $request->file('image');
        $uploadDir = public_path('uploads/shipyard-maps');
        if (!File::isDirectory($uploadDir)) {
            File::makeDirectory($uploadDir, 0755, true);
        }

        $ext = strtolower($file->getClientOriginalExtension());
        $fileName = Str::slug($data['name']) . '_' . time() . '_' . Str::random(5) . '.' . $ext;
        $file->move($uploadDir, $fileName);
        $publicPath = '/uploads/shipyard-maps/' . $fileName;

        if (!empty($data['replace_map_id'])) {
            $map = ShipyardMap::findOrFail($data['replace_map_id']);
            $map->update([
                'name'       => $data['name'],
                'image_path' => $publicPath,
            ]);
        } else {
            $map = ShipyardMap::create([
                'name'                    => $data['name'],
                'type'                    => $data['type'],
                'parent_building_item_id' => $data['type'] === 'floor' ? ($data['parent_building_item_id'] ?? null) : null,
                'floor_order'             => (int) ($data['floor_order'] ?? 0),
                'image_path'              => $publicPath,
                'is_default'              => $data['type'] === 'site',
                'created_by'              => auth()->id(),
            ]);
        }

        AuditService::log(
            'shipyard_map.saved',
            "Tersane Planı harita/kat planı yüklendi: {$map->name} ({$map->type})",
            'shipyard_plan',
            'info',
            $map
        );

        return response()->json([
            'success' => true,
            'map'     => $map,
        ]);
    }

    /**
     * Mevcut kat planının adını, sırasını veya görselini güncelle.
     * POST /shipyard-plan/maps/{map}/update
     */
    public function updateMap(Request $request, ShipyardMap $map): JsonResponse
    {
        $this->ensureCanAccess();

        $data = $request->validate([
            'name'        => ['required', 'string', 'max:150'],
            'floor_order' => ['nullable', 'integer'],
            'image'       => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:25600'],
        ]);

        $update = [
            'name' => $data['name'],
        ];
        if (array_key_exists('floor_order', $data) && $data['floor_order'] !== null) {
            $update['floor_order'] = (int) $data['floor_order'];
        }

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $uploadDir = public_path('uploads/shipyard-maps');
            if (!File::isDirectory($uploadDir)) {
                File::makeDirectory($uploadDir, 0755, true);
            }
            $ext = strtolower($file->getClientOriginalExtension());
            $fileName = Str::slug($data['name']) . '_' . time() . '_' . Str::random(5) . '.' . $ext;
            $file->move($uploadDir, $fileName);
            $update['image_path'] = '/uploads/shipyard-maps/' . $fileName;
        }

        $map->update($update);

        AuditService::log(
            'shipyard_map.updated',
            "Kat planı güncellendi: {$map->name}",
            'shipyard_plan',
            'info',
            $map
        );

        return response()->json([
            'success' => true,
            'map'     => $map->fresh(),
        ]);
    }

    /**
     * Kat planını sil (ana saha haritası silinemez).
     * DELETE /shipyard-plan/maps/{map}
     */
    public function destroyMap(ShipyardMap $map): JsonResponse
    {
        $this->ensureCanAccess();

        if (in_array($map->type, ['site', 'camera_fov'], true)) {
            return response()->json([
                'success' => false,
                'error'   => 'Ana haritalar silinemez; bunun yerine görselini değiştirebilirsiniz.',
            ], 422);
        }

        $mapName = $map->name;
        $map->delete();

        AuditService::log(
            'shipyard_map.deleted',
            "Kat planı silindi: {$mapName}",
            'shipyard_plan',
            'warning'
        );

        return response()->json(['success' => true]);
    }

    /**
     * Haritaya yeni öğe (kamera, switch, direk, bina, p2p, ap, rack) ekle.
     * POST /shipyard-plan/items
     */
    public function storeItem(Request $request): JsonResponse
    {
        $this->ensureCanAccess();

        $data = $request->validate([
            'map_id'           => ['required', 'exists:shipyard_maps,id'],
            'type'             => ['required', 'in:camera,switch,pole,building,p2p,ap,rack,other'],
            'name'             => ['required', 'string', 'max:150'],
            'code'             => ['nullable', 'string', 'max:80'],
            'x_percent'        => ['required', 'numeric', 'min:0', 'max:100'],
            'y_percent'        => ['required', 'numeric', 'min:0', 'max:100'],
            'fov_angle'        => ['nullable', 'numeric', 'min:0', 'max:360'],
            'fov_spread'       => ['nullable', 'numeric', 'min:5', 'max:360'],
            'fov_range'        => ['nullable', 'numeric', 'min:1', 'max:60'],
            'fov_color'        => ['nullable', 'string', 'max:20'],
            'parent_item_id'   => ['nullable', 'exists:shipyard_map_items,id'],
            'ip_address'       => ['nullable', 'string', 'max:64'],
            'mac_address'      => ['nullable', 'string', 'max:64'],
            'model_info'       => ['nullable', 'string', 'max:150'],
            'port_info'        => ['nullable', 'string', 'max:100'],
            'zabbix_host_id'   => ['nullable', 'string', 'max:64'],
            'zabbix_host_name' => ['nullable', 'string', 'max:150'],
            'zabbix_status'    => ['nullable', 'in:online,offline,unknown'],
            'notes'            => ['nullable', 'string', 'max:2000'],
        ]);

        $data['created_by'] = auth()->id();
        $item = ShipyardMapItem::create($data);

        AuditService::log(
            'shipyard_item.created',
            "Tersane Planına öğe eklendi: {$item->name} ({$item->type})",
            'shipyard_plan',
            'info',
            $item
        );

        return response()->json([
            'success' => true,
            'item'    => $item,
        ]);
    }

    /**
     * Öğe bilgilerini veya sürükle-bırak koordinatlarını güncelle.
     * PUT /shipyard-plan/items/{item}
     */
    public function updateItem(Request $request, ShipyardMapItem $item): JsonResponse
    {
        $this->ensureCanAccess();

        $data = $request->validate([
            'type'             => ['sometimes', 'in:camera,switch,pole,building,p2p,ap,rack,other'],
            'name'             => ['sometimes', 'string', 'max:150'],
            'code'             => ['nullable', 'string', 'max:80'],
            'x_percent'        => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'y_percent'        => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'fov_angle'        => ['sometimes', 'numeric', 'min:0', 'max:360'],
            'fov_spread'       => ['sometimes', 'numeric', 'min:5', 'max:360'],
            'fov_range'        => ['sometimes', 'numeric', 'min:1', 'max:60'],
            'fov_color'        => ['nullable', 'string', 'max:20'],
            'parent_item_id'   => ['nullable', 'exists:shipyard_map_items,id'],
            'ip_address'       => ['nullable', 'string', 'max:64'],
            'mac_address'      => ['nullable', 'string', 'max:64'],
            'model_info'       => ['nullable', 'string', 'max:150'],
            'port_info'        => ['nullable', 'string', 'max:100'],
            'zabbix_host_id'   => ['nullable', 'string', 'max:64'],
            'zabbix_host_name' => ['nullable', 'string', 'max:150'],
            'zabbix_status'    => ['nullable', 'in:online,offline,unknown'],
            'notes'            => ['nullable', 'string', 'max:2000'],
        ]);

        if (isset($data['parent_item_id']) && (int) $data['parent_item_id'] === $item->id) {
            $data['parent_item_id'] = null;
        }

        $item->update($data);

        AuditService::log(
            'shipyard_item.updated',
            "Tersane Planı öğesi güncellendi/taşındı: {$item->name} ({$item->type})",
            'shipyard_plan',
            'info',
            $item
        );

        return response()->json([
            'success' => true,
            'item'    => $item->fresh(),
        ]);
    }

    /**
     * Öğeyi sil (eğer binaysa alt kat planlarını da temizler).
     * DELETE /shipyard-plan/items/{item}
     */
    public function destroyItem(ShipyardMapItem $item): JsonResponse
    {
        $this->ensureCanAccess();

        // Altındaki kat planlarını sil
        ShipyardMap::where('parent_building_item_id', $item->id)->delete();
        // Bağlı çocuk öğelerin parent_item_id'sini temizle
        ShipyardMapItem::where('parent_item_id', $item->id)->update(['parent_item_id' => null]);

        $itemName = $item->name;
        $itemType = $item->type;
        $item->delete();

        AuditService::log(
            'shipyard_item.deleted',
            "Tersane Planından öğe silindi: {$itemName} ({$itemType})",
            'shipyard_plan',
            'warning'
        );

        return response()->json(['success' => true]);
    }

    /**
     * İki öğe arasında bağlantı çizgisi (fiber, UTP, P2P, enerji) oluştur.
     * POST /shipyard-plan/links
     */
    public function storeLink(Request $request): JsonResponse
    {
        $this->ensureCanAccess();

        $data = $request->validate([
            'map_id'       => ['required', 'exists:shipyard_maps,id'],
            'from_item_id' => ['required', 'exists:shipyard_map_items,id'],
            'to_item_id'   => ['required', 'exists:shipyard_map_items,id', 'different:from_item_id'],
            'link_type'    => ['required', 'in:fiber,utp,p2p,power'],
            'label'        => ['nullable', 'string', 'max:120'],
            'color'        => ['nullable', 'string', 'max:20'],
        ]);

        $link = ShipyardMapLink::create($data);

        AuditService::log(
            'shipyard_link.created',
            "Tersane Planı topoloji bağlantısı eklendi ({$link->link_type})",
            'shipyard_plan',
            'info',
            $link
        );

        return response()->json([
            'success' => true,
            'link'    => $link,
        ]);
    }

    /**
     * Bağlantı çizgisini sil.
     * DELETE /shipyard-plan/links/{link}
     */
    public function destroyLink(ShipyardMapLink $link): JsonResponse
    {
        $this->ensureCanAccess();
        $linkType = $link->link_type;
        $link->delete();

        AuditService::log(
            'shipyard_link.deleted',
            "Tersane Planı topoloji bağlantısı silindi ({$linkType})",
            'shipyard_plan',
            'warning'
        );

        return response()->json(['success' => true]);
    }

    /**
     * 2D Vektör Haritasındaki tesis, bina, gemi ve vinç yerleşimlerini kalıcı olarak kaydet.
     * POST /shipyard-plan/vector-layout
     */
    public function saveVectorLayout(Request $request): JsonResponse
    {
        $this->ensureCanAccess();

        $data = $request->validate([
            'facilities' => ['nullable', 'array'],
            'ships'      => ['nullable', 'array'],
            'cranes'     => ['nullable', 'array'],
        ]);

        SystemSetting::set('shipyard_vector_layout', json_encode($data, JSON_UNESCAPED_UNICODE), 'shipyard_plan');

        AuditService::log(
            'shipyard_vector.updated',
            'Tersane Planı 2D vektör tesis/gemi yerleşimi güncellendi.',
            'shipyard_plan',
            'info'
        );

        return response()->json(['success' => true]);
    }

    /**
     * Zabbix bağlantı ayarlarını kaydet.
     * POST /shipyard-plan/zabbix/settings
     */
    public function saveZabbixSettings(Request $request, ZabbixService $zabbix): JsonResponse
    {
        $this->ensureCanAccess();

        $data = $request->validate([
            'enabled'   => ['nullable', 'boolean'],
            'url'       => ['nullable', 'string', 'max:300'],
            'auth_type' => ['required', 'in:token,credentials'],
            'api_token' => ['nullable', 'string', 'max:500'],
            'username'  => ['nullable', 'string', 'max:120'],
            'password'  => ['nullable', 'string', 'max:250'],
        ]);

        $zabbix->saveSettings($data);

        return response()->json([
            'success' => true,
            'message' => 'Zabbix bağlantı ayarları kaydedildi.',
        ]);
    }

    /**
     * Zabbix bağlantısını test et.
     * POST /shipyard-plan/zabbix/test
     */
    public function testZabbix(Request $request, ZabbixService $zabbix): JsonResponse
    {
        $this->ensureCanAccess();

        $override = null;
        if ($request->filled('url')) {
            $saved = $zabbix->getSettings();
            $override = [
                'url'       => $request->input('url'),
                'auth_type' => $request->input('auth_type', $saved['auth_type']),
                'api_token' => $request->filled('api_token') ? $request->input('api_token') : $saved['api_token'],
                'username'  => $request->filled('username') ? $request->input('username') : $saved['username'],
                'password'  => $request->filled('password') ? $request->input('password') : $saved['password'],
            ];
        }

        return response()->json($zabbix->testConnection($override));
    }

    /**
     * Zabbix host listesini getir (öğe eklerken eşleştirme seçimi için).
     * GET /shipyard-plan/zabbix/hosts
     */
    public function zabbixHosts(ZabbixService $zabbix): JsonResponse
    {
        $this->ensureCanAccess();
        return response()->json($zabbix->fetchHosts());
    }

    /**
     * Tüm öğelerin çevrimiçi/çevrimdışı durumlarını Zabbix'ten canlı senkronize et.
     * POST /shipyard-plan/zabbix/sync
     */
    public function syncZabbix(ZabbixService $zabbix): JsonResponse
    {
        $this->ensureCanAccess();
        return response()->json($zabbix->syncStatuses());
    }

    /**
     * 3D Ana Saha haritasındaki direk, kamera, anten, switch ve AP öğelerini 2D Görüş Açısı haritasına aktarır (mükerrerleri atlar).
     * POST /shipyard-plan/sync-3d-to-2d
     */
    public function sync3dTo2d(): JsonResponse
    {
        $this->ensureCanAccess();

        $siteMap = $this->ensureDefaultSiteMap();
        $fovMap  = $this->ensureDefaultCameraFovMap();

        $sourceItems = ShipyardMapItem::where('map_id', $siteMap->id)
            ->whereIn('type', ['pole', 'camera', 'p2p', 'switch', 'ap'])
            ->orderByRaw("CASE WHEN type = 'pole' THEN 0 ELSE 1 END")
            ->get();

        $existing2d = ShipyardMapItem::where('map_id', $fovMap->id)->get();
        $existingHostIds = $existing2d->pluck('zabbix_host_id')->filter()->map(fn ($v) => (string) $v)->all();
        $existingNames   = $existing2d->pluck('name')->map(fn ($v) => mb_strtolower(trim((string) $v)))->all();

        $poleIdMap = [];
        $created = 0;
        $skipped = 0;

        foreach ($sourceItems as $src) {
            $hostKey = $src->zabbix_host_id ? (string) $src->zabbix_host_id : null;
            $nameKey = mb_strtolower(trim((string) $src->name));

            if (($hostKey && in_array($hostKey, $existingHostIds, true)) || in_array($nameKey, $existingNames, true)) {
                $skipped++;
                continue;
            }

            $newParentId = ($src->parent_item_id && isset($poleIdMap[$src->parent_item_id]))
                ? $poleIdMap[$src->parent_item_id]
                : null;

            $clone = ShipyardMapItem::create([
                'map_id'           => $fovMap->id,
                'type'             => $src->type,
                'name'             => $src->name,
                'code'             => $src->code,
                'x_percent'        => $src->x_percent,
                'y_percent'        => $src->y_percent,
                'fov_angle'        => $src->fov_angle ?? 0,
                'fov_spread'       => $src->fov_spread ?? ($src->type === 'p2p' ? 32 : 65),
                'fov_range'        => $src->fov_range ?? ($src->type === 'p2p' ? 22 : 14),
                'fov_color'        => $src->fov_color,
                'parent_item_id'   => $newParentId,
                'ip_address'       => $src->ip_address,
                'mac_address'      => $src->mac_address,
                'model_info'       => $src->model_info,
                'port_info'        => $src->port_info,
                'zabbix_host_id'   => $src->zabbix_host_id,
                'zabbix_host_name' => $src->zabbix_host_name,
                'zabbix_status'    => $src->zabbix_status,
                'notes'            => $src->notes,
                'created_by'       => auth()->id(),
            ]);

            if ($src->type === 'pole') {
                $poleIdMap[$src->id] = $clone->id;
            }

            if ($hostKey) $existingHostIds[] = $hostKey;
            $existingNames[] = $nameKey;
            $created++;
        }

        if ($created > 0) {
            AuditService::log(
                'shipyard_item.synced_2d',
                "3D saha haritasından 2D görüş açısı haritasına {$created} cihaz aktarıldı ({$skipped} mevcut atlandı).",
                'shipyard_plan',
                'info'
            );
        }

        return response()->json([
            'success' => true,
            'created' => $created,
            'skipped' => $skipped,
            'message' => $created > 0
                ? "{$created} cihaz 2D haritaya aktarıldı ({$skipped} zaten mevcuttu)."
                : "Aktarılacak yeni cihaz yok ({$skipped} cihaz zaten 2D haritada mevcut).",
        ]);
    }
}
