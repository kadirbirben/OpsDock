<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetCategory;
use App\Models\AssetImportBatch;
use App\Models\Department;
use App\Models\IfsCustodyItem;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AuditService;
use App\Services\InventoryCustodyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InventoryController extends Controller
{
    protected function ensureCanManage(): User
    {
        /** @var User $user */
        $user = auth()->user();
        if (!$user || !$user->canManageInventory()) {
            abort(403, 'Bu ekrana yalnızca BT (IT) Uzmanları ve Sistem Yöneticileri erişebilir.');
        }

        return $user;
    }

    protected function ensureCanManageIfs(): User
    {
        /** @var User $user */
        $user = auth()->user();
        if (!$user || !$user->canManageIfsIntegration()) {
            abort(403, 'Bu ekrana yalnızca BT (IT) ve ERP & Sistem Yönetimi Uzmanları erişebilir.');
        }

        return $user;
    }

    protected function ensureCanViewCustody(): User
    {
        /** @var User $user */
        $user = auth()->user();
        if (!$user || !$user->canViewCustody()) {
            abort(403, 'Bu ekrana yalnızca BT (IT) ve ERP & Sistem Yönetimi Uzmanları erişebilir.');
        }

        return $user;
    }

    /**
     * TÜM KULLANICILAR: "Üzerimdeki Zimmetler (Zimmetlerim)" Ekranı
     * GET /my-assets
     */
    public function myAssets(Request $request, InventoryCustodyService $service)
    {
        /** @var User $user */
        $user = auth()->user();

        // Kullanıcının e-posta adresiyle bekleyen zimmet varsa anında bağla
        if (!empty($user->email)) {
            $cleanEmail = strtolower(trim($user->email));
            Asset::whereNull('assigned_user_id')
                ->whereRaw('LOWER(assigned_email) = ?', [$cleanEmail])
                ->update([
                    'assigned_user_id'     => $user->id,
                    'assigned_person_name' => $user->full_name,
                ]);

            IfsCustodyItem::whereNull('matched_user_id')
                ->whereRaw('LOWER(email) = ?', [$cleanEmail])
                ->update([
                    'matched_user_id' => $user->id,
                    'employee_name'   => $user->full_name,
                ]);
        }

        // 1. Kişinin üzerindeki aktif BT Envanter Zimmetleri
        $myItAssets = Asset::with(['category', 'department', 'activeAssignment'])
            ->where('status', 'assigned')
            ->where(function ($q) use ($user) {
                $q->where('assigned_user_id', $user->id);
                if (!empty($user->email)) {
                    $q->orWhereRaw('LOWER(assigned_email) = ?', [strtolower(trim($user->email))]);
                }
            })
            ->orderBy('category_id')
            ->orderByDesc('assigned_at')
            ->get();

        // 2. Kişinin üzerindeki aktif IFS ERP Zimmetleri
        $myIfsItems = IfsCustodyItem::where('status', 'active')
            ->where(function ($q) use ($user) {
                $q->where('matched_user_id', $user->id);
                if (!empty($user->email)) {
                    $q->orWhereRaw('LOWER(email) = ?', [strtolower(trim($user->email))]);
                }
            })
            ->orderByDesc('assigned_date')
            ->orderByDesc('id')
            ->get();

        // IFS kayıtlarını BT Envanter cihazlarıyla eşleştir ve zenginleştir
        $ifsByItemCode = [];
        foreach ($myIfsItems as $item) {
            if (!empty($item->item_code)) {
                $ifsByItemCode[strtoupper(trim($item->item_code))] = $item;
            }
        }

        foreach ($myItAssets as $asset) {
            $tag = strtoupper(trim((string)$asset->asset_tag));
            $mch = strtoupper(trim((string)$asset->ifs_mch_code));
            $asset->matchedIfsItem = $ifsByItemCode[$tag] ?? ($ifsByItemCode[$mch] ?? null);
        }

        // BT Envanterinde yer almayan harici/ek IFS zimmetleri (varsa)
        $itAssetCodes = $myItAssets->pluck('asset_tag')->map(fn($v) => strtoupper(trim((string)$v)))->filter()->toArray();
        $otherIfsItems = $myIfsItems->reject(function ($item) use ($itAssetCodes) {
            return in_array(strtoupper(trim((string)$item->item_code)), $itAssetCodes);
        });

        $totalUniqueCustody = $myItAssets->count() + $otherIfsItems->count();

        // 3. Kişinin geçmişte iade ettiği zimmetler
        $myReturnedAssignments = AssetAssignment::with(['asset.category', 'returnedToUser'])
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id);
                if (!empty($user->email)) {
                    $q->orWhereRaw('LOWER(person_email) = ?', [strtolower(trim($user->email))]);
                }
            })
            ->whereNotNull('returned_at')
            ->orderByDesc('returned_at')
            ->limit(15)
            ->get();

        // 4. Eğer Departman Yöneticisi (Müdür/Şef) ise alt ekibinin zimmet özeti
        $teamMembersWithCustody = collect();
        if ($user->isManager() || $user->isSuperAdmin()) {
            $subIds = $user->getSubordinateUserIds();
            if (!empty($subIds)) {
                $teamMembersWithCustody = User::with(['department', 'assignedAssets.category', 'ifsCustodyItems'])
                    ->whereIn('id', $subIds)
                    ->where('id', '!=', $user->id)
                    ->where('status', true)
                    ->orderBy('name')
                    ->get();
            }
        }

        return view('inventory.my_assets', compact(
            'user',
            'myItAssets',
            'myIfsItems',
            'otherIfsItems',
            'totalUniqueCustody',
            'myReturnedAssignments',
            'teamMembersWithCustody'
        ));
    }

    /**
     * BT EKİBİ: BT Envanter Havuzu Ana Ekranı
     * GET /inventory
     */
    public function index(Request $request, InventoryCustodyService $service)
    {
        $this->ensureCanManage();

        $query = Asset::with(['category', 'assignedUser.department', 'department']);

        if ($request->filled('search')) {
            $s = trim($request->input('search'));
            $query->where(function ($q) use ($s) {
                $q->where('asset_tag', 'like', "%{$s}%")
                    ->orWhere('serial_number', 'like', "%{$s}%")
                    ->orWhere('name', 'like', "%{$s}%")
                    ->orWhere('brand', 'like', "%{$s}%")
                    ->orWhere('model', 'like', "%{$s}%")
                    ->orWhere('assigned_email', 'like', "%{$s}%")
                    ->orWhere('assigned_person_name', 'like', "%{$s}%")
                    ->orWhere('ifs_item_code', 'like', "%{$s}%")
                    ->orWhere('location', 'like', "%{$s}%")
                    ->orWhere('specs', 'like', "%{$s}%")
                    ->orWhereHas('assignedUser', function ($uq) use ($s) {
                        $uq->where('name', 'like', "%{$s}%")
                            ->orWhere('surname', 'like', "%{$s}%")
                            ->orWhere('email', 'like', "%{$s}%")
                            ->orWhere('username', 'like', "%{$s}%");
                    });
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('department_id')) {
            $deptId = $request->input('department_id');
            $query->where(function ($q) use ($deptId) {
                $q->where('department_id', $deptId)
                    ->orWhereHas('assignedUser', fn($uq) => $uq->where('department_id', $deptId));
            });
        }

        $assets = $query->orderByDesc('updated_at')->orderByDesc('id')->paginate(25)->withQueryString();

        $stats = [
            'total'     => Asset::count(),
            'assigned'  => Asset::where('status', 'assigned')->count(),
            'in_stock'  => Asset::where('status', 'in_stock')->count(),
            'in_repair' => Asset::where('status', 'in_repair')->count(),
            'retired'   => Asset::where('status', 'retired')->count(),
        ];

        $categories = AssetCategory::active()->withCount('assets')->get();
        $departments = Department::orderBy('name')->get();
        $users = User::with('department')->where('status', true)->orderBy('name')->orderBy('surname')->get();

        return view('inventory.index', compact(
            'assets',
            'stats',
            'categories',
            'departments',
            'users'
        ));
    }

    /**
     * Envanter ve zimmet verileri yalnızca IFS ERP üzerinden yönetildiği için
     * OpsDock üzerinden tüm manuel ekleme/düzenleme/zimmetleme/iade işlemlerini engeller.
     */
    protected function blockManualInventoryMutation(): never
    {
        abort(403, 'Envanter ve zimmet kayıtları yalnızca IFS ERP üzerinden yönetilmektedir. OpsDock üzerinden manuel ekleme, düzenleme, zimmetleme veya iade işlemi yapılamaz.');
    }

    /**
     * BT EKİBİ: Yeni Envanter Cihazı Kaydet (Devre Dışı — IFS Salt Okunur)
     * POST /inventory
     */
    public function store(Request $request, InventoryCustodyService $service)
    {
        $this->blockManualInventoryMutation();

        $data = $request->validate([
            'category_id'         => ['required', 'exists:asset_categories,id'],
            'asset_tag'           => ['nullable', 'string', 'max:60'],
            'serial_number'       => ['nullable', 'string', 'max:120'],
            'name'                => ['required', 'string', 'max:200'],
            'brand'               => ['nullable', 'string', 'max:100'],
            'model'               => ['nullable', 'string', 'max:150'],
            'status'              => ['required', 'in:in_stock,assigned,in_repair,retired,lost'],
            'assigned_user_id'    => ['nullable', 'exists:users,id'],
            'assigned_email'      => ['nullable', 'string', 'max:190'],
            'department_id'       => ['nullable', 'exists:departments,id'],
            'location'            => ['nullable', 'string', 'max:190'],
            'purchase_date'       => ['nullable', 'date'],
            'warranty_expires_at' => ['nullable', 'date'],
            'ifs_item_code'       => ['nullable', 'string', 'max:100'],
            'accessories'         => ['nullable', 'string', 'max:500'],
            'notes'               => ['nullable', 'string', 'max:2000'],
            'spec_keys'           => ['nullable', 'array'],
            'spec_values'         => ['nullable', 'array'],
        ]);

        $assetTag = !empty($data['asset_tag'])
            ? strtoupper(trim($data['asset_tag']))
            : Asset::generateNextTag((int) $data['category_id']);

        if (Asset::withTrashed()->where('asset_tag', $assetTag)->exists()) {
            return back()->withInput()->with('error', "'{$assetTag}' envanter kodu sistemde zaten kayıtlı.");
        }

        $specs = [];
        if (!empty($data['spec_keys']) && is_array($data['spec_keys'])) {
            foreach ($data['spec_keys'] as $idx => $key) {
                $k = trim((string) $key);
                $v = trim((string) ($data['spec_values'][$idx] ?? ''));
                if ($k !== '' && $v !== '') {
                    $specs[$k] = $v;
                }
            }
        }

        $asset = Asset::create([
            'asset_tag'           => $assetTag,
            'serial_number'       => $data['serial_number'] ?? null,
            'category_id'         => $data['category_id'],
            'name'                => $data['name'],
            'brand'               => $data['brand'] ?? null,
            'model'               => $data['model'] ?? null,
            'status'              => $data['status'] === 'assigned' ? 'in_stock' : $data['status'],
            'department_id'       => $data['department_id'] ?? null,
            'location'            => $data['location'] ?? null,
            'purchase_date'       => $data['purchase_date'] ?? null,
            'warranty_expires_at' => $data['warranty_expires_at'] ?? null,
            'ifs_item_code'       => $data['ifs_item_code'] ?? null,
            'specs'               => $specs,
            'notes'               => $data['notes'] ?? null,
        ]);

        // Eğer doğrudan zimmetli olarak oluşturulduysa veya kullanıcı/e-posta seçildiyse zimmetle
        $targetUser = !empty($data['assigned_user_id']) ? User::find($data['assigned_user_id']) : null;
        $targetEmail = trim((string) ($data['assigned_email'] ?? ''));

        if ($data['status'] === 'assigned' || $targetUser || $targetEmail !== '') {
            $service->assignAsset($asset, $targetUser, $targetEmail, null, $actor, [
                'accessories'   => $data['accessories'] ?? null,
                'department_id' => $data['department_id'] ?? null,
                'location'      => $data['location'] ?? null,
                'notes'         => $data['notes'] ?? null,
            ]);
        } else {
            AuditService::log(
                'asset.created',
                "{$asset->asset_tag} ({$asset->name}) cihazı BT envanter havuzuna eklendi.",
                'inventory',
                'info',
                $asset
            );
        }

        return redirect()->route('inventory.index')
            ->with('status', "✅ {$asset->asset_tag} — {$asset->name} envantere başarıyla kaydedildi.");
    }

    /**
     * BT EKİBİ: Cihaz Detay ve Zimmet Tarihçesi Ekranı
     * GET /inventory/{asset}
     */
    public function show(Asset $asset)
    {
        $this->ensureCanManage();

        $asset->load([
            'category',
            'assignedUser.department',
            'department',
            'assignments.user.department',
            'assignments.assignedByUser',
            'assignments.returnedToUser',
            'tickets.requester',
        ]);

        $categories = AssetCategory::active()->get();
        $departments = Department::orderBy('name')->get();
        $users = User::with('department')->where('status', true)->orderBy('name')->orderBy('surname')->get();

        return view('inventory.show', compact('asset', 'categories', 'departments', 'users'));
    }

    /**
     * BT EKİBİ: Cihaz Bilgilerini Güncelle
     * PUT /inventory/{asset}
     */
    public function update(Request $request, Asset $asset)
    {
        $this->blockManualInventoryMutation();

        $data = $request->validate([
            'category_id'         => ['required', 'exists:asset_categories,id'],
            'asset_tag'           => ['required', 'string', 'max:60'],
            'serial_number'       => ['nullable', 'string', 'max:120'],
            'name'                => ['required', 'string', 'max:200'],
            'brand'               => ['nullable', 'string', 'max:100'],
            'model'               => ['nullable', 'string', 'max:150'],
            'status'              => ['nullable', 'in:in_stock,assigned,in_repair,retired,lost'],
            'department_id'       => ['nullable', 'exists:departments,id'],
            'location'            => ['nullable', 'string', 'max:190'],
            'purchase_date'       => ['nullable', 'date'],
            'warranty_expires_at' => ['nullable', 'date'],
            'ifs_item_code'       => ['nullable', 'string', 'max:100'],
            'notes'               => ['nullable', 'string', 'max:2000'],
            'spec_keys'           => ['nullable', 'array'],
            'spec_values'         => ['nullable', 'array'],
        ]);

        $specs = [];
        if (!empty($data['spec_keys']) && is_array($data['spec_keys'])) {
            foreach ($data['spec_keys'] as $idx => $key) {
                $k = trim((string) $key);
                $v = trim((string) ($data['spec_values'][$idx] ?? ''));
                if ($k !== '' && $v !== '') {
                    $specs[$k] = $v;
                }
            }
        }

        $asset->update([
            'category_id'         => $data['category_id'],
            'asset_tag'           => strtoupper(trim($data['asset_tag'])),
            'serial_number'       => $data['serial_number'] ?? null,
            'name'                => $data['name'],
            'brand'               => $data['brand'] ?? null,
            'model'               => $data['model'] ?? null,
            'status'              => $data['status'] ?? $asset->status,
            'department_id'       => $data['department_id'] ?? null,
            'location'            => $data['location'] ?? null,
            'purchase_date'       => $data['purchase_date'] ?? null,
            'warranty_expires_at' => $data['warranty_expires_at'] ?? null,
            'ifs_item_code'       => $data['ifs_item_code'] ?? null,
            'specs'               => $specs,
            'notes'               => $data['notes'] ?? null,
        ]);

        AuditService::log(
            'asset.updated',
            "{$asset->asset_tag} ({$asset->name}) envanter kartı güncellendi.",
            'inventory',
            'info',
            $asset
        );

        return back()->with('status', "✅ {$asset->asset_tag} cihaz bilgileri güncellendi.");
    }

    /**
     * BT EKİBİ: Cihazı Personele Zimmetle / Devret
     * POST /inventory/{asset}/assign
     */
    public function assign(Request $request, Asset $asset, InventoryCustodyService $service)
    {
        $this->blockManualInventoryMutation();

        $data = $request->validate([
            'assigned_user_id'     => ['nullable', 'exists:users,id'],
            'assigned_email'       => ['nullable', 'email', 'max:190'],
            'assigned_person_name' => ['nullable', 'string', 'max:190'],
            'assigned_at'          => ['nullable', 'date'],
            'location'             => ['nullable', 'string', 'max:190'],
            'accessories'          => ['nullable', 'string', 'max:500'],
            'notes'                => ['nullable', 'string', 'max:1000'],
        ]);

        $targetUser = !empty($data['assigned_user_id']) ? User::find($data['assigned_user_id']) : null;
        $email = $data['assigned_email'] ?? null;
        $personName = $data['assigned_person_name'] ?? null;

        if (!$targetUser && empty($email) && empty($personName)) {
            return back()->with('error', 'Lütfen zimmetlenecek personeli seçin veya kurumsal e-posta adresini girin.');
        }

        $service->assignAsset($asset, $targetUser, $email, $personName, $actor, [
            'assigned_at' => $data['assigned_at'] ?? now(),
            'location'    => $data['location'] ?? $asset->location,
            'accessories' => $data['accessories'] ?? null,
            'notes'       => $data['notes'] ?? null,
        ]);

        return back()->with('status', "✅ {$asset->asset_tag} ({$asset->name}) cihazı {$asset->fresh()->holder_display_name} üzerine zimmetlendi.");
    }

    /**
     * BT EKİBİ: Zimmeti İade Al (Depoya / Tamire / Hurdaya Çek)
     * POST /inventory/{asset}/return
     */
    public function returnAsset(Request $request, Asset $asset, InventoryCustodyService $service)
    {
        $this->blockManualInventoryMutation();

        $data = $request->validate([
            'next_status'   => ['required', 'in:in_stock,in_repair,retired,lost'],
            'return_reason' => ['required', 'in:normal_return,transfer,faulty,resignation,retired'],
            'notes'         => ['nullable', 'string', 'max:1000'],
        ]);

        $service->returnAsset(
            $asset,
            $actor,
            $data['next_status'],
            $data['return_reason'],
            $data['notes'] ?? null
        );

        return back()->with('status', "✅ {$asset->asset_tag} cihazının zimmeti sonlandırıldı ve '{$asset->fresh()->status_label}' durumuna alındı.");
    }

    /**
     * BT EKİBİ: Genel Zimmet Listesi (Personel Özeti + BT Zimmetleri + IFS Zimmetleri)
     * GET /custody
     */
    public function custodyIndex(Request $request)
    {
        $this->ensureCanViewCustody();

        $tab = $request->input('tab', 'all'); // all, people, it_assets, ifs_items
        $search = trim((string) $request->input('search', ''));
        $deptId = $request->input('department_id');

        // 1. Aktif BT Zimmetleri Sorgusu
        $itAssetsQuery = Asset::with(['category', 'assignedUser.department', 'department', 'activeAssignment'])
            ->where('status', 'assigned');

        if ($search !== '') {
            $itAssetsQuery->where(function ($q) use ($search) {
                $q->where('asset_tag', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%")
                    ->orWhere('assigned_email', 'like', "%{$search}%")
                    ->orWhere('assigned_person_name', 'like', "%{$search}%")
                    ->orWhereHas('assignedUser', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('surname', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($deptId) {
            $itAssetsQuery->where(function ($q) use ($deptId) {
                $q->where('department_id', $deptId)
                    ->orWhereHas('assignedUser', fn($uq) => $uq->where('department_id', $deptId));
            });
        }

        $itCustodyAssets = $itAssetsQuery->orderByDesc('assigned_at')->paginate(20, ['*'], 'it_page')->withQueryString();

        // 2. Aktif IFS Zimmetleri Sorgusu
        $ifsQuery = IfsCustodyItem::with(['matchedUser.department'])->where('status', 'active');

        if ($search !== '') {
            $ifsQuery->where(function ($q) use ($search) {
                $q->where('email', 'like', "%{$search}%")
                    ->orWhere('employee_name', 'like', "%{$search}%")
                    ->orWhere('ifs_person_id', 'like', "%{$search}%")
                    ->orWhere('item_code', 'like', "%{$search}%")
                    ->orWhere('item_name', 'like', "%{$search}%")
                    ->orWhere('serial_no', 'like', "%{$search}%")
                    ->orWhere('department_name', 'like', "%{$search}%");
            });
        }

        if ($deptId) {
            $ifsQuery->whereHas('matchedUser', fn($uq) => $uq->where('department_id', $deptId));
        }

        $ifsCustodyItems = $ifsQuery->orderByDesc('assigned_date')->orderByDesc('id')->paginate(20, ['*'], 'ifs_page')->withQueryString();

        // 3. Personel Bazlı Zimmet Özeti (Üzerinde en az 1 BT veya IFS zimmeti olan kullanıcılar)
        $peopleQuery = User::with(['department'])
            ->withCount([
                'assignedAssets as it_custody_count',
                'ifsCustodyItems as ifs_custody_count',
            ])
            ->where(function ($q) {
                $q->whereHas('assignedAssets')
                    ->orWhereHas('ifsCustodyItems');
            });

        if ($search !== '') {
            $peopleQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('surname', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('ifs_person_id', 'like', "%{$search}%");
            });
        }

        if ($deptId) {
            $peopleQuery->where('department_id', $deptId);
        }

        $peopleWithCustody = $peopleQuery->orderByDesc('it_custody_count')->orderBy('name')->paginate(20, ['*'], 'people_page')->withQueryString();

        // 3.1 Tekil (Deduplicated) Gerçek Zimmet Sayısını Hesapla (BT ve IFS Çift Sayımını Önler)
        $userIds = $peopleWithCustody->pluck('id')->all();
        $userEmails = $peopleWithCustody->pluck('email')->filter()->map(fn($e) => strtolower(trim($e)))->all();

        if (!empty($userIds)) {
            $userAssets = Asset::where(function ($q) use ($userIds, $userEmails) {
                    $q->whereIn('assigned_user_id', $userIds);
                    if (!empty($userEmails)) {
                        $q->orWhereIn(DB::raw('LOWER(assigned_email)'), $userEmails);
                    }
                })
                ->where('status', 'assigned')
                ->get();

            $userIfsItems = IfsCustodyItem::where(function ($q) use ($userIds, $userEmails) {
                    $q->whereIn('matched_user_id', $userIds);
                    if (!empty($userEmails)) {
                        $q->orWhereIn(DB::raw('LOWER(email)'), $userEmails);
                    }
                })
                ->where('status', 'active')
                ->get();

            foreach ($peopleWithCustody as $person) {
                $personEmail = strtolower(trim((string)$person->email));
                $itAssets = $userAssets->filter(function ($a) use ($person, $personEmail) {
                    return $a->assigned_user_id == $person->id
                        || (!empty($personEmail) && strtolower(trim((string)$a->assigned_email)) === $personEmail);
                });

                $ifsItems = $userIfsItems->filter(function ($i) use ($person, $personEmail) {
                    return $i->matched_user_id == $person->id
                        || (!empty($personEmail) && strtolower(trim((string)$i->email)) === $personEmail);
                });

                $itCodes = $itAssets->pluck('asset_tag')
                    ->merge($itAssets->pluck('ifs_mch_code'))
                    ->map(fn($v) => strtoupper(trim((string)$v)))
                    ->filter()
                    ->unique()
                    ->toArray();

                $otherIfsCount = $ifsItems->reject(function ($item) use ($itCodes) {
                    return in_array(strtoupper(trim((string)$item->item_code)), $itCodes);
                })->count();

                $person->unique_custody_count = $itAssets->count() + $otherIfsCount;
            }
        }

        $summaryStats = [
            'total_it_assigned'  => Asset::where('status', 'assigned')->count(),
            'total_ifs_active'   => IfsCustodyItem::where('status', 'active')->count(),
            'people_with_assets' => User::whereHas('assignedAssets')->orWhereHas('ifsCustodyItems')->count(),
            'unmatched_emails'   => Asset::where('status', 'assigned')->whereNull('assigned_user_id')->count()
                                  + IfsCustodyItem::where('status', 'active')->whereNull('matched_user_id')->count(),
        ];

        $departments = Department::orderBy('name')->get();
        $allUsers = User::with('department')->where('status', true)->orderBy('name')->orderBy('surname')->get();
        $stockAssets = Asset::with('category')->where('status', 'in_stock')->orderBy('name')->get();

        // 4. İlişik Kesme & Pasif Personel Zimmet Kontrolü (Offboarding Risk)
        $offboardingUsers = User::where('status', false)
            ->where(function ($q) {
                $q->whereHas('assignedAssets', fn($aq) => $aq->where('status', 'assigned'))
                  ->orWhereHas('ifsCustodyItems', fn($iq) => $iq->where('status', 'active'));
            })
            ->with(['department', 'assignedAssets.category', 'ifsCustodyItems'])
            ->get();
        $offboardingCount = $offboardingUsers->count();

        return view('inventory.custody_index', compact(
            'tab',
            'search',
            'deptId',
            'itCustodyAssets',
            'ifsCustodyItems',
            'peopleWithCustody',
            'summaryStats',
            'departments',
            'allUsers',
            'stockAssets',
            'offboardingUsers',
            'offboardingCount'
        ));
    }

    /**
     * BT EKİBİ: Tek Bir Personelin Tüm Zimmet Dosyası (BT + IFS + Geçmiş)
     * GET /custody/users/{user}
     */
    public function userCustodyCard(User $user)
    {
        $this->ensureCanViewCustody();

        $user->load('department');

        $itAssets = Asset::with(['category', 'activeAssignment.assignedByUser'])
            ->where('status', 'assigned')
            ->where(function ($q) use ($user) {
                $q->where('assigned_user_id', $user->id);
                if (!empty($user->email)) {
                    $q->orWhereRaw('LOWER(assigned_email) = ?', [strtolower(trim($user->email))]);
                }
            })
            ->orderBy('category_id')
            ->get();

        $ifsItems = IfsCustodyItem::where('status', 'active')
            ->where(function ($q) use ($user) {
                $q->where('matched_user_id', $user->id);
                if (!empty($user->email)) {
                    $q->orWhereRaw('LOWER(email) = ?', [strtolower(trim($user->email))]);
                }
            })
            ->orderByDesc('assigned_date')
            ->get();

        // IFS kayıtlarını BT Envanter cihazlarıyla eşleştir ve zenginleştir
        $ifsByItemCode = [];
        foreach ($ifsItems as $item) {
            if (!empty($item->item_code)) {
                $ifsByItemCode[strtoupper(trim($item->item_code))] = $item;
            }
        }

        foreach ($itAssets as $asset) {
            $tag = strtoupper(trim((string)$asset->asset_tag));
            $mch = strtoupper(trim((string)$asset->ifs_mch_code));
            $asset->matchedIfsItem = $ifsByItemCode[$tag] ?? ($ifsByItemCode[$mch] ?? null);
        }

        // BT Envanterinde yer almayan harici/ek IFS zimmetleri (varsa)
        $itAssetCodes = $itAssets->pluck('asset_tag')->map(fn($v) => strtoupper(trim((string)$v)))->filter()->toArray();
        $otherIfsItems = $ifsItems->reject(function ($item) use ($itAssetCodes) {
            return in_array(strtoupper(trim((string)$item->item_code)), $itAssetCodes);
        });

        $totalUniqueCustody = $itAssets->count() + $otherIfsItems->count();

        $pastAssignments = AssetAssignment::with(['asset.category', 'assignedByUser', 'returnedToUser'])
            ->where('user_id', $user->id)
            ->whereNotNull('returned_at')
            ->orderByDesc('returned_at')
            ->get();

        $stockAssets = Asset::with('category')->where('status', 'in_stock')->orderBy('name')->get();

        return view('inventory.user_custody', compact(
            'user',
            'itAssets',
            'ifsItems',
            'otherIfsItems',
            'totalUniqueCustody',
            'pastAssignments',
            'stockAssets'
        ));
    }

    /**
     * BT EKİBİ: Yazdırılabilir Kurumsal Zimmet Teslim / İade Tutanağı
     * GET /custody/users/{user}/print
     */
    public function printCustodyForm(User $user)
    {
        $this->ensureCanViewCustody();

        $user->load(['department', 'manager']);

        $itAssets = Asset::with(['category', 'activeAssignment'])
            ->where('status', 'assigned')
            ->where(function ($q) use ($user) {
                $q->where('assigned_user_id', $user->id);
                if (!empty($user->email)) {
                    $q->orWhereRaw('LOWER(assigned_email) = ?', [strtolower(trim($user->email))]);
                }
            })
            ->orderBy('category_id')
            ->get();

        $ifsItems = IfsCustodyItem::where('status', 'active')
            ->where(function ($q) use ($user) {
                $q->where('matched_user_id', $user->id);
                if (!empty($user->email)) {
                    $q->orWhereRaw('LOWER(email) = ?', [strtolower(trim($user->email))]);
                }
            })
            ->orderByDesc('assigned_date')
            ->get();

        // IFS kayıtlarını BT Envanter cihazlarıyla eşleştir
        $ifsByItemCode = [];
        foreach ($ifsItems as $item) {
            if (!empty($item->item_code)) {
                $ifsByItemCode[strtoupper(trim($item->item_code))] = $item;
            }
        }

        foreach ($itAssets as $asset) {
            $tag = strtoupper(trim((string)$asset->asset_tag));
            $mch = strtoupper(trim((string)$asset->ifs_mch_code));
            $asset->matchedIfsItem = $ifsByItemCode[$tag] ?? ($ifsByItemCode[$mch] ?? null);
        }

        $itAssetCodes = $itAssets->pluck('asset_tag')->map(fn($v) => strtoupper(trim((string)$v)))->filter()->toArray();
        $otherIfsItems = $ifsItems->reject(function ($item) use ($itAssetCodes) {
            return in_array(strtoupper(trim((string)$item->item_code)), $itAssetCodes);
        });

        return view('inventory.print_custody_form', compact('user', 'itAssets', 'ifsItems', 'otherIfsItems'));
    }

    /**
     * BT EKİBİ: Excel İçe Aktarma Sihirbazı Ekranı
     * GET /inventory/import
     */
    public function importForm()
    {
        $this->blockManualInventoryMutation();

        $categories = AssetCategory::active()->get();
        $recentBatches = AssetImportBatch::with('uploader')->orderByDesc('created_at')->limit(10)->get();

        return view('inventory.import', compact('categories', 'recentBatches'));
    }

    /**
     * BT EKİBİ: Excel Dosyasını Yükle ve Sütun Eşleştirme Önizlemesini Göster
     * POST /inventory/import/preview
     */
    public function importPreview(Request $request, InventoryCustodyService $service)
    {
        $this->blockManualInventoryMutation();

        $request->validate([
            'excel_file'          => ['required', 'file', 'max:20480'],
            'import_target'       => ['required', 'in:inventory,ifs_custody'],
            'default_category_id' => ['nullable', 'exists:asset_categories,id'],
        ]);

        $file = $request->file('excel_file');
        $originalName = $file->getClientOriginalName();
        $tempName = 'import_' . time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
        $tempDir = storage_path('app/temp_imports');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }
        $fullPath = $tempDir . DIRECTORY_SEPARATOR . $tempName;
        $file->move($tempDir, $tempName);

        $parsed = $service->parseSpreadsheetFile($fullPath, $originalName);

        if (empty($parsed['headers']) || empty($parsed['rows'])) {
            @unlink($fullPath);
            return back()->with('error', 'Yüklenen dosyada okunabilir başlık veya veri satırı bulunamadı. Lütfen .xlsx, .xls veya .csv formatında geçerli bir tablo yükleyin.');
        }

        $headers = $parsed['headers'];
        $sampleRows = array_slice($parsed['rows'], 0, 5);
        $totalRows = count($parsed['rows']);
        $autoMapping = $service->autoDetectMapping($headers);
        $categories = AssetCategory::active()->get();
        $recentBatches = AssetImportBatch::with('uploader')->orderByDesc('created_at')->limit(10)->get();

        return view('inventory.import', [
            'categories'          => $categories,
            'recentBatches'       => $recentBatches,
            'previewMode'         => true,
            'tempFileName'        => $tempName,
            'originalFileName'    => $originalName,
            'importTarget'        => $request->input('import_target', 'inventory'),
            'defaultCategoryId'   => $request->input('default_category_id'),
            'headers'             => $headers,
            'sampleRows'          => $sampleRows,
            'totalRows'           => $totalRows,
            'autoMapping'         => $autoMapping,
        ]);
    }

    /**
     * BT EKİBİ: Eşleştirilen Sütunlarla Excel Verisini Veritabanına Aktar
     * POST /inventory/import/execute
     */
    public function importExecute(Request $request, InventoryCustodyService $service)
    {
        $this->blockManualInventoryMutation();

        $data = $request->validate([
            'temp_file_name'      => ['required', 'string'],
            'original_file_name'  => ['required', 'string'],
            'import_target'       => ['required', 'in:inventory,ifs_custody'],
            'default_category_id' => ['nullable', 'exists:asset_categories,id'],
            'column_mapping'      => ['required', 'array'],
        ]);

        $fullPath = storage_path('app/temp_imports/' . basename($data['temp_file_name']));
        if (!file_exists($fullPath)) {
            return redirect()->route('inventory.import')
                ->with('error', 'Geçici aktarım dosyası bulunamadı, lütfen dosyayı tekrar yükleyin.');
        }

        $parsed = $service->parseSpreadsheetFile($fullPath, $data['original_file_name']);
        @unlink($fullPath);

        $batch = $service->importMappedRows(
            $parsed['headers'],
            $parsed['rows'],
            $data['column_mapping'],
            $data['import_target'],
            !empty($data['default_category_id']) ? (int) $data['default_category_id'] : null,
            $actor,
            $data['original_file_name']
        );

        return redirect()->route($data['import_target'] === 'ifs_custody' ? 'custody.index' : 'inventory.index')
            ->with(
                'status',
                "🎉 Excel İçe Aktarma Tamamlandı ({$batch->file_name}): {$batch->created_count} yeni kayıt eklendi, {$batch->updated_count} kayıt güncellendi, {$batch->matched_user_count} zimmet e-posta ile otomatik eşleştirildi."
            );
    }

    /**
     * BT EKİBİ: Örnek Excel İçe Aktarma Şablonu İndir (.xls)
     * GET /inventory/import/template
     */
    public function downloadTemplate()
    {
        $this->blockManualInventoryMutation();

        $filename = 'OpsDock_BT_Envanter_ve_Zimmet_Sablonu.xls';

        return response()->streamDownload(function () {
            echo view('inventory.excel_template')->render();
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    /**
     * BT EKİBİ: Envanter ve Zimmet Listesini Excel'e Aktar (.xls)
     * GET /inventory/export
     */
    public function exportExcel(Request $request)
    {
        $this->ensureCanManage();

        $assets = Asset::with(['category', 'assignedUser.department', 'department'])
            ->orderBy('category_id')
            ->orderBy('asset_tag')
            ->get();

        $ifsItems = IfsCustodyItem::with(['matchedUser.department'])
            ->where('status', 'active')
            ->orderBy('employee_name')
            ->get();

        $filename = 'OpsDock_BT_Envanter_ve_Zimmet_' . date('Y-m-d_Hi') . '.xls';

        return response()->streamDownload(function () use ($assets, $ifsItems) {
            echo view('inventory.excel_export', compact('assets', 'ifsItems'))->render();
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    /**
     * BT EKİBİ: IFS API Entegrasyon & Dokümantasyon Merkezi
     * GET /inventory/ifs-settings
     */
    public function ifsSettings()
    {
        $this->ensureCanManageIfs();

        $apiToken = SystemSetting::get('ifs_api_token', '');
        if ($apiToken === '') {
            $apiToken = 'opsdock_ifs_' . Str::random(36);
            SystemSetting::set('ifs_api_token', $apiToken, 'ifs');
        }

        $apiEnabled = SystemSetting::get('ifs_api_enabled', 'true') === 'true';

        $ifsStats = [
            'total'          => IfsCustodyItem::count(),
            'active'         => IfsCustodyItem::where('status', 'active')->count(),
            'matched'        => IfsCustodyItem::whereNotNull('matched_user_id')->count(),
            'unmatched'      => IfsCustodyItem::whereNull('matched_user_id')->count(),
            'last_synced_at' => IfsCustodyItem::max('last_synced_at'),
        ];

        $recentIfsItems = IfsCustodyItem::with('matchedUser.department')
            ->orderByDesc('updated_at')
            ->limit(15)
            ->get();

        $lastKeys = json_decode((string) SystemSetting::get('ifs_last_received_keys', '[]'), true) ?: [];
        $lastSample = json_decode((string) SystemSetting::get('ifs_last_received_sample', '{}'), true) ?: [];
        $fieldMap = app(InventoryCustodyService::class)->getIfsFieldMapping();
        $opsdockFields = self::opsdockIfsFields();

        $gatewayConfig = config('ifs');
        $lastPersonnelSyncAt = SystemSetting::get('ifs_last_personnel_sync_at');
        $lastEquipmentSyncAt = SystemSetting::get('ifs_last_equipment_sync_at');
        $lastCustodySyncAt   = SystemSetting::get('ifs_last_custody_sync_at');
        $personnelSyncedCount = SystemSetting::get('ifs_personnel_synced_count', '0');
        $equipmentSyncedCount = SystemSetting::get('ifs_equipment_synced_count', '0');
        $custodySyncedCount   = SystemSetting::get('ifs_custody_synced_count', '0');

        return view('inventory.ifs_settings', compact(
            'apiToken',
            'apiEnabled',
            'ifsStats',
            'recentIfsItems',
            'lastKeys',
            'lastSample',
            'fieldMap',
            'opsdockFields',
            'gatewayConfig',
            'lastPersonnelSyncAt',
            'lastEquipmentSyncAt',
            'lastCustodySyncAt',
            'personnelSyncedCount',
            'equipmentSyncedCount',
            'custodySyncedCount'
        ));
    }

    /**
     * Canlı IFS sunucusuna bağlanıp personel veya ekipman senkronizasyonunu tetikler.
     */
    public function triggerLiveSync(Request $request, \App\Services\Ifs\IfsSyncService $syncService)
    {
        $this->ensureCanManage();

        $type  = $request->input('type', 'personnel');
        $limit = (int) $request->input('limit', 0);

        if ($type === 'personnel') {
            $result = $syncService->syncPersonnel($limit, true, true);
            if ($result['success'] ?? false) {
                return back()->with('status', "✅ IFS Personel senkronizasyonu tamamlandı. Çekilen: {$result['total_fetched']}, Eşleşen Kullanıcı: {$result['matched']}.");
            }
            return back()->with('error', 'Personel senkronizasyonunda hata oluştu: ' . ($result['error'] ?? 'Bilinmeyen hata'));
        }

        $formatIfsError = function (?string $rawError): string {
            $err = $rawError ?? 'Bilinmeyen hata';
            if (str_contains($err, 'already logged in') || str_contains($err, 'FndLicenseException')) {
                return 'IFS ERP kullanıcı oturumu (OpsDock) şu anda arka plan zamanlayıcısı veya başka bir işlem tarafından kullanılıyor. IFS tekli oturum lisansına sahip olduğu için lütfen 1-2 dakika sonra tekrar deneyin.';
            }
            if (str_contains($err, 'Showing a modal dialog box')) {
                return 'IFS oturum doğrulamasında çakışma oluştu. Lütfen birkaç saniye sonra tekrar deneyin.';
            }
            return $err;
        };

        if ($type === 'equipment') {
            $result = $syncService->syncEquipment($limit);
            if ($result['success'] ?? false) {
                return back()->with('status', "✅ IFS Donanım/Ekipman senkronizasyonu tamamlandı. Çekilen: {$result['total_fetched']}, Yeni Eklenen: {$result['assets_created']}, Güncellenen: {$result['assets_updated']}.");
            }
            return back()->with('error', 'Donanım senkronizasyonunda hata oluştu: ' . $formatIfsError($result['error'] ?? null));
        }

        if ($type === 'custody') {
            $result = $syncService->syncCustody($limit);
            if ($result['success'] ?? false) {
                return back()->with('status', "✅ IFS Zimmet senkronizasyonu tamamlandı. Çekilen: {$result['total_fetched']}, Aktif Zimmet: {$result['active_custody']}, İade: {$result['returned_custody']}, Atanan IT: {$result['assets_assigned']}, Depoya İade Alınan IT: {$result['assets_unassigned']}.");
            }
            return back()->with('error', 'Zimmet senkronizasyonunda hata oluştu: ' . $formatIfsError($result['error'] ?? null));
        }

        if ($type === 'all') {
            $pRes = $syncService->syncPersonnel($limit, true, false);
            $eRes = $syncService->syncEquipment($limit);
            $cRes = $syncService->syncCustody($limit);

            $msg = "✅ Tam IFS Senkronizasyonu Tamamlandı: " .
                "Personel ({$pRes['total_fetched']} çekildi, {$pRes['matched']} eşleşti), " .
                "IT Donanım ({$eRes['total_fetched']} nesne işlendi), " .
                "Zimmet ({$cRes['total_fetched']} kayıt, {$cRes['assets_assigned']} cihaza atandı, {$cRes['assets_unassigned']} depoya iade alındı).";

            return back()->with('status', $msg);
        }

        return redirect()->route('inventory.ifs-settings')->with('error', 'Geçersiz senkronizasyon tipi.');
    }

    /**
     * Canlı IFS sunucu bağlantısını test eder.
     */
    public function testLiveConnection(\App\Services\Ifs\IfsSyncService $syncService)
    {
        $this->ensureCanManageIfs();
        $result = $syncService->testConnection();

        if ($result['success'] ?? false) {
            return redirect()->route('inventory.ifs-settings')
                ->with('status', '✅ ' . ($result['message'] ?? 'IFS Sunucu bağlantısı başarılı.'));
        }

        return redirect()->route('inventory.ifs-settings')
            ->with('error', '❌ IFS Bağlantı Hatası: ' . ($result['error'] ?? 'Bağlantı kurulamadı.'));
    }

    /**
     * OpsDock tarafında IFS zimmet kayıtları için eşleştirilebilecek hedef alanlar.
     */
    public static function opsdockIfsFields(): array
    {
        return [
            'zimmet_no'       => ['Zimmet No (Tekil Anahtar)', true],
            'kisi'            => ['Kişi / Sicil No', true],
            'kisi_adi'        => ['Kişi Adı', true],
            'email'           => ['E-Posta (Varsa)', false],
            'ekipman_kodu'    => ['Ekipman Kodu', true],
            'ekipman_adi'     => ['Ekipman Adı', true],
            'serial_no'       => ['Seri No (Ayrı Alan Varsa)', false],
            'teslim_eden'     => ['Teslim Eden (Sicil)', false],
            'teslim_eden_adi' => ['Teslim Eden Adı', false],
            'teslim_alan'     => ['Teslim Alan (Sicil)', false],
            'teslim_alan_adi' => ['Teslim Alan Adı', false],
            'onaylayan'       => ['Onaylayan (Sicil)', false],
            'onaylayan_adi'   => ['Onaylayan Adı', false],
            'teslim_tarihi'   => ['Teslim Tarihi', false],
            'iade_eden'       => ['İade Eden (Sicil)', false],
            'iade_eden_kisi'  => ['İade Eden Kişi', false],
            'iade_alan'       => ['İade Alan (Sicil)', false],
            'iade_alan_kisi'  => ['İade Alan Kişi', false],
            'iade_tarihi'     => ['İade Tarihi', false],
            'proje_no'        => ['Proje No', false],
            'proje_adi'       => ['Proje Adı', false],
            'taseron'         => ['Taşeron', false],
            'taseron_adi'     => ['Taşeron Adı', false],
            'aciklama'        => ['Açıklama', false],
            'statu'           => ['Statü', false],
            'not'             => ['Not', false],
        ];
    }

    /**
     * BT EKİBİ: IFS'ten gelen ham alanları OpsDock alanlarına eşleştirmeyi kaydet ve mevcut veriyi yeniden işle.
     * POST /inventory/ifs-settings/mapping
     */
    public function saveIfsMapping(Request $request, InventoryCustodyService $service)
    {
        $this->ensureCanManageIfs();

        $input = (array) $request->input('map', []);
        $allowed = array_keys(self::opsdockIfsFields());
        $clean = [];
        foreach ($input as $target => $sourceKey) {
            $sourceKey = trim((string) $sourceKey);
            if (in_array($target, $allowed, true) && $sourceKey !== '') {
                $clean[$target] = $sourceKey;
            }
        }

        SystemSetting::set('ifs_api_field_map', json_encode($clean, JSON_UNESCAPED_UNICODE), 'ifs');

        $res = $service->reprocessAllIfsRawPayloads();

        AuditService::log(
            'ifs.mapping_updated',
            'IFS API alan eşleştirmesi güncellendi (' . count($clean) . ' alan). Mevcut kayıtlar yeniden işlendi.',
            'inventory',
            'info',
            null,
            null,
            $clean
        );

        return back()->with(
            'status',
            "✅ Alan eşleştirmesi kaydedildi. Mevcut IFS kayıtları yeni kurala göre yeniden işlendi ({$res['updated']} güncellendi, {$res['matched']} personel eşleşti)."
        );
    }

    /**
     * BT EKİBİ: Test amaçlı ham JSON yapıştırıp API'ye gönderilmiş gibi işle.
     * POST /inventory/ifs-settings/test-payload
     */
    public function testIfsPayload(Request $request, InventoryCustodyService $service)
    {
        $this->ensureCanManageIfs();

        $raw = trim((string) $request->input('payload', ''));
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return back()->with('error', 'Geçersiz JSON. Lütfen IFS\'ten gelen örnek çıktıyı olduğu gibi yapıştırın.');
        }

        $items = $decoded['items'] ?? $decoded['value'] ?? $decoded['data'] ?? $decoded['records'] ?? null;
        if (!is_array($items)) {
            $items = isset($decoded[0]) ? $decoded : [$decoded];
        }

        $res = $service->syncIfsCustodyItems($items);

        return back()->with(
            'status',
            "🧪 Test paketi işlendi: {$res['created']} yeni, {$res['updated']} güncellendi, {$res['matched']} personel eşleşti, {$res['unmatched']} eşleşmedi. Aşağıda gelen alanlar listelendi; gerekirse eşleştirmeyi düzenleyin."
        );
    }

    /**
     * BT EKİBİ: IFS API Anahtarını Yenile
     * POST /inventory/ifs-settings/regenerate-token
     */
    public function regenerateIfsToken()
    {
        $this->ensureCanManageIfs();

        $newToken = 'opsdock_ifs_' . Str::random(36);
        SystemSetting::set('ifs_api_token', $newToken, 'ifs');

        AuditService::log(
            'ifs.token_regenerated',
            'IFS API güvenlik anahtarı (Bearer Token) yenilendi.'
        );

        return back()->with('status', '🔑 Yeni IFS API Güvenlik Anahtarı oluşturuldu. Lütfen yeni anahtarı IFS ekibine iletin.');
    }

    /**
     * BT EKİBİ: Tek Tıkla Canlı IFS Veri Simülasyonu / Testi
     * POST /inventory/ifs-settings/simulate
     */
    public function simulateIfsPush(Request $request, InventoryCustodyService $service)
    {
        $actor = $this->ensureCanManageIfs();

        $sampleItems = [
            [
                'zimmet_no'       => '12681',
                'aciklama'        => '',
                'taseron'         => 'YLV_SHIPYARD',
                'taseron_adi'     => 'OpsDock',
                'kisi'            => '18125',
                'kisi_adi'        => 'DEMO USER',
                'ekipman_kodu'    => 'FN105113',
                'ekipman_adi'     => 'LOGITECH M220 SLIENT KABLOSUZ MOUSE',
                'teslim_eden'     => '13067',
                'teslim_eden_adi' => 'TANER ZAİM',
                'teslim_alan'     => '18125',
                'teslim_alan_adi' => 'DEMO USER',
                'onaylayan'       => '13067',
                'onaylayan_adi'   => 'TANER ZAİM',
                'teslim_tarihi'   => '11.05.2026',
                'statu'           => 'Zimmet Verildi',
                'not'             => '2433ZEK9GR38',
            ],
            [
                'zimmet_no'       => '12680',
                'aciklama'        => '',
                'taseron'         => 'YLV_SHIPYARD',
                'taseron_adi'     => 'OpsDock',
                'kisi'            => '18125',
                'kisi_adi'        => 'DEMO USER',
                'ekipman_kodu'    => 'FN103789',
                'ekipman_adi'     => 'LOGITECH K295 KABLOSUZ KLAVYE',
                'teslim_eden'     => '13067',
                'teslim_eden_adi' => 'TANER ZAİM',
                'teslim_alan'     => '18125',
                'teslim_alan_adi' => 'DEMO USER',
                'onaylayan'       => '13067',
                'onaylayan_adi'   => 'TANER ZAİM',
                'teslim_tarihi'   => '11.05.2026',
                'statu'           => 'Zimmet Verildi',
                'not'             => '2247SY07MNZ8',
            ],
            [
                'zimmet_no'       => '12679',
                'aciklama'        => '',
                'taseron'         => 'YLV_SHIPYARD',
                'taseron_adi'     => 'OpsDock',
                'kisi'            => '18125',
                'kisi_adi'        => 'DEMO USER',
                'ekipman_kodu'    => 'FN100175',
                'ekipman_adi'     => 'F22238FQ0 LENOVO MONİTÖR 23.8',
                'teslim_eden'     => '13067',
                'teslim_eden_adi' => 'TANER ZAİM',
                'teslim_alan'     => '18125',
                'teslim_alan_adi' => 'DEMO USER',
                'onaylayan'       => '13067',
                'onaylayan_adi'   => 'TANER ZAİM',
                'teslim_tarihi'   => '11.05.2026',
                'statu'           => 'Zimmet Verildi',
                'not'             => 'UPP01DC4',
            ],
            [
                'zimmet_no'       => '12678',
                'aciklama'        => '',
                'taseron'         => 'YLV_SHIPYARD',
                'taseron_adi'     => 'OpsDock',
                'kisi'            => '18125',
                'kisi_adi'        => 'DEMO USER',
                'ekipman_kodu'    => 'FN100862',
                'ekipman_adi'     => '05342270206',
                'teslim_eden'     => '13067',
                'teslim_eden_adi' => 'TANER ZAİM',
                'teslim_alan'     => '18125',
                'teslim_alan_adi' => 'DEMO USER',
                'onaylayan'       => '13067',
                'onaylayan_adi'   => 'TANER ZAİM',
                'teslim_tarihi'   => '11.05.2026',
                'statu'           => 'Zimmet Verildi',
                'not'             => '05342270206 / 5080 Sim hattı teslim edilmiştir.',
            ],
            [
                'zimmet_no'       => '12677',
                'aciklama'        => '',
                'taseron'         => 'YLV_SHIPYARD',
                'taseron_adi'     => 'OpsDock',
                'kisi'            => '18125',
                'kisi_adi'        => 'DEMO USER',
                'ekipman_kodu'    => 'FN100075',
                'ekipman_adi'     => 'SAMSUNG M33',
                'teslim_eden'     => '13067',
                'teslim_eden_adi' => 'TANER ZAİM',
                'teslim_alan'     => '18125',
                'teslim_alan_adi' => 'DEMO USER',
                'onaylayan'       => '13067',
                'onaylayan_adi'   => 'TANER ZAİM',
                'teslim_tarihi'   => '11.05.2026',
                'statu'           => 'Zimmet Verildi',
                'not'             => '353449370129191 İmei nolu cep telefonu, silikon kılıf ve şarj aleti teslim edilmiştir.',
            ],
            [
                'zimmet_no'       => '12633',
                'aciklama'        => '',
                'taseron'         => 'YLV_SHIPYARD',
                'taseron_adi'     => 'OpsDock',
                'kisi'            => '18125',
                'kisi_adi'        => 'DEMO USER',
                'ekipman_kodu'    => 'FN100235',
                'ekipman_adi'     => 'ASUS VIVOBOOK 15 X571LI INTEL I7 10870H GTX1650TI 15.6',
                'teslim_eden'     => '13067',
                'teslim_eden_adi' => 'TANER ZAİM',
                'teslim_alan'     => '18125',
                'teslim_alan_adi' => 'DEMO USER',
                'onaylayan'       => '13067',
                'onaylayan_adi'   => 'TANER ZAİM',
                'teslim_tarihi'   => '11.05.2026',
                'statu'           => 'Zimmet Verildi',
                'not'             => 'MCN0CX28X94251C notebook bilgisayar, sırt çantası ve şarj adaptörü teslim edilmiştir.',
            ],
        ];

        $res = $service->syncIfsCustodyItems($sampleItems);

        return back()->with(
            'status',
            "✅ IFS Zimmet Verileri Başarıyla Aktarıldı! (Zimmet No: 12681..12633 — 18125 DEMO USER: {$res['matched']} kayıt eşleştirildi, {$res['created']} yeni, {$res['updated']} güncellendi)."
        );
    }

    /**
     * BT EKİBİ: Bekleyen Tüm Kayıtları E-Posta Üzerinden Yeniden Eşleştir
     * POST /inventory/reconcile-emails
     */
    public function reconcileEmails(InventoryCustodyService $service)
    {
        $this->ensureCanManageIfs();

        $res = $service->reconcileAllByEmail();

        return back()->with(
            'status',
            "🔄 E-Posta Eşleştirme Taraması Tamamlandı: {$res['assets_matched']} BT envanter kaydı ve {$res['ifs_matched']} IFS zimmet kaydı kullanıcılarla eşleştirildi."
        );
    }

    /**
     * BT EKİBİ: Eşleşmemiş IFS Kaydını Manuel Olarak Kullanıcıya Bağla (Ve E-Postasını Güncelle)
     * POST /custody/ifs/{item}/link-user
     */
    public function linkIfsItemUser(Request $request, IfsCustodyItem $item)
    {
        $this->blockManualInventoryMutation();

        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
        ]);

        $user = User::findOrFail($data['user_id']);
        $item->update([
            'matched_user_id' => $user->id,
            'email'           => $user->email ?: $item->email,
            'employee_name'   => $item->employee_name ?: $user->full_name,
            'department_name' => $user->department?->name ?: $item->department_name,
        ]);

        return back()->with('status', "✅ '{$item->item_name}' IFS zimmet kaydı {$user->full_name} ({$user->email}) kullanıcısına bağlandı.");
    }
}
