<?php

namespace App\Services\Ifs;

use App\Models\Asset;
use App\Models\IfsCustodyItem;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\InventoryCustodyService;
use Illuminate\Support\Facades\Log;

class IfsSyncService
{
    protected IfsGatewayClient $client;
    protected InventoryCustodyService $custodyService;

    public function __construct(IfsGatewayClient $client, InventoryCustodyService $custodyService)
    {
        $this->client = $client;
        $this->custodyService = $custodyService;
    }

    /**
     * Test connection to IFS.
     */
    public function testConnection(): array
    {
        return $this->client->testConnection();
    }

    /**
     * Synchronize personnel from IFS into OpsDock users.
     */
    public function syncPersonnel(int $limit = 0, bool $activeOnly = false, bool $withUserIdOnly = false): array
    {
        $response = $this->client->fetchPersonnel($limit, $activeOnly, $withUserIdOnly);

        if (!$response['success']) {
            return [
                'success' => false,
                'error'   => $response['error'] ?? 'Personnel fetch failed.',
            ];
        }

        $records = $response['data'] ?? [];
        $matchedCount = 0;
        $updatedIdsCount = 0;
        $offboardingAlerts = [];

        // Preload all OpsDock users to memory for instant O(1) matching (avoids 9,000 DB queries)
        $allUsers = User::all();
        $usersByIfsPersonId = [];
        $usersByEmployeeNo = [];
        $usersByUsername = [];
        $usersByEmailPrefix = [];

        $trMap = [
            'İ' => 'i', 'I' => 'i', 'ı' => 'i',
            'Ğ' => 'g', 'ğ' => 'g',
            'Ü' => 'u', 'ü' => 'u',
            'Ş' => 's', 'ş' => 's',
            'Ö' => 'o', 'ö' => 'o',
            'Ç' => 'c', 'ç' => 'c',
        ];

        $normalizeWord = function ($w) {
            return match ($w) {
                'muhammed', 'muhammet' => 'muhammed',
                'ahmed', 'ahmet'       => 'ahmed',
                'mehmed', 'mehmet'     => 'mehmed',
                default                => $w,
            };
        };

        foreach ($allUsers as $u) {
            if (!empty($u->ifs_person_id)) {
                $usersByIfsPersonId[$u->ifs_person_id] = $u;
            }
            if (!empty($u->employee_no)) {
                $usersByEmployeeNo[$u->employee_no] = $u;
            }
            if (!empty($u->username)) {
                $usersByUsername[strtolower($u->username)] = $u;
            }
            if (!empty($u->email)) {
                $pfx = strtolower(explode('@', $u->email)[0]);
                $usersByEmailPrefix[$pfx] = $u;
            }
        }

        foreach ($records as $row) {
            $personId  = trim((string) ($row['person_id'] ?? ''));
            $userId    = trim((string) ($row['user_id'] ?? ''));
            $fullName  = trim((string) ($row['name'] ?? ''));
            $title     = trim((string) ($row['title'] ?? ''));
            $isInactive = strtoupper(trim((string) ($row['inactive'] ?? 'FALSE'))) === 'TRUE';

            if ($personId === '' && $userId === '') {
                continue;
            }

            // 1. Try match by person_id (ifs_person_id or employee_no)
            $user = null;
            if ($personId !== '') {
                $user = $usersByIfsPersonId[$personId] ?? ($usersByEmployeeNo[$personId] ?? null);
            }

            // 2. Try match by IFS user_id == OpsDock username
            if (!$user && $userId !== '') {
                $user = $usersByUsername[strtolower($userId)] ?? null;
            }

            // 3. Try match by email prefix matching IFS user_id (Örn: s.karamanli@... == S.KARAMANLI)
            if (!$user && $userId !== '') {
                $user = $usersByEmailPrefix[strtolower($userId)] ?? null;
            }

            // 4. Try match by initial.surname heuristic (Örn: Y.KOTILOGLU -> initial Y, surname KOTILOGLU)
            if (!$user && $userId !== '' && str_contains($userId, '.')) {
                $parts = explode('.', strtolower($userId));
                if (count($parts) === 2) {
                    $initial = $parts[0];
                    $surname = $parts[1];
                    foreach ($allUsers as $cand) {
                        $candSurnameNorm = strtolower(strtr((string)$cand->surname, $trMap));
                        if ($candSurnameNorm === $surname) {
                            $candInit = strtolower(substr(strtr((string)$cand->name, $trMap), 0, 1));
                            if ($candInit === $initial) {
                                $user = $cand;
                                break;
                            }
                        }
                    }
                }
            }

            // 5. Try match by full name algorithm (with Turkish & middle name tolerance)
            if (!$user && $fullName !== '') {
                $asciiName = strtolower(strtr($fullName, $trMap));
                $inputWords = array_values(array_filter(explode(' ', preg_replace('/\s+/', ' ', trim($asciiName)))));
                if (count($inputWords) >= 2) {
                    $normInput = array_map($normalizeWord, $inputWords);
                    foreach ($allUsers as $cand) {
                        $candFull = strtolower(strtr($cand->full_name, $trMap));
                        $candWords = array_values(array_filter(explode(' ', preg_replace('/\s+/', ' ', trim($candFull)))));
                        if (count($candWords) >= 2) {
                            $normCand = array_map($normalizeWord, $candWords);
                            $intersect = array_intersect($normCand, $normInput);
                            $candSurname = end($normCand);
                            if (count($intersect) === count($normCand) && in_array($candSurname, $normInput)) {
                                $user = $cand;
                                break;
                            }
                        }
                    }
                }
            }

            if ($user) {
                $matchedCount++;
                $updates = [];

                if (empty($user->ifs_person_id) && $personId !== '') {
                    $updates['ifs_person_id'] = $personId;
                }
                if (empty($user->employee_no) && $personId !== '') {
                    $updates['employee_no'] = $personId;
                }
                if (!empty($title) && empty($user->title)) {
                    $updates['title'] = $title;
                }

                if (!empty($updates)) {
                    $user->updateQuietly($updates);
                    $updatedIdsCount++;
                    if (!empty($user->ifs_person_id)) {
                        $usersByIfsPersonId[$user->ifs_person_id] = $user;
                    }
                    if (!empty($user->employee_no)) {
                        $usersByEmployeeNo[$user->employee_no] = $user;
                    }
                }

                // Check for Offboarding Risk: Person is inactive in IFS, but has active custody items in OpsDock!
                if ($isInactive) {
                    $activeCustodyCount = IfsCustodyItem::where('matched_user_id', $user->id)
                        ->where('status', 'active')
                        ->count();

                    $activeAssetCount = Asset::where('assigned_user_id', $user->id)
                        ->where('status', 'assigned')
                        ->count();

                    $totalHoldings = $activeCustodyCount + $activeAssetCount;

                    if ($totalHoldings > 0) {
                        $offboardingAlerts[] = [
                            'user_id'            => $user->id,
                            'name'               => $user->full_name ?: $fullName,
                            'person_id'          => $personId,
                            'total_holdings'     => $totalHoldings,
                            'ifs_custody_count'  => $activeCustodyCount,
                            'it_asset_count'     => $activeAssetCount,
                        ];
                    }
                }
            }
        }

        // Save last sync time
        SystemSetting::set('ifs_last_personnel_sync_at', now()->toDateTimeString(), 'ifs');
        SystemSetting::set('ifs_personnel_synced_count', (string) count($records), 'ifs');

        return [
            'success'            => true,
            'total_fetched'      => count($records),
            'matched'            => $matchedCount,
            'ids_linked'         => $updatedIdsCount,
            'offboarding_alerts' => $offboardingAlerts,
            'synced_at'          => now()->toDateTimeString(),
        ];
    }

    /**
     * Synchronize equipment from IFS into OpsDock custody items.
     */
    public function syncEquipment(int $limit = 0): array
    {
        $response = $this->client->fetchEquipment($limit);

        if (!$response['success']) {
            return [
                'success' => false,
                'error'   => $response['error'] ?? 'Equipment fetch failed.',
            ];
        }

        $records = $response['data'] ?? [];
        $payloads = [];

        // 900-916 IFS IT Kategori Eşleme Tablosu
        $catMap = [
            '900' => 'Bilgisayar (PC & Laptop)',
            '901' => 'Cep Telefonu',
            '902' => 'Sim Hattı & Data',
            '903' => 'Monitör / Ekran',
            '904' => 'Donanımlar & Çevre Birimleri',
            '905' => 'Tablet',
            '906' => 'Dahili Telefonlar (IP / Sabit)',
            '907' => 'Harddisk & Depolama',
            '908' => 'Klavye',
            '909' => 'Mouse / Fare',
            '910' => 'Dönüştürücüler & Adaptörler',
            '911' => 'Televizyon / Sunum Ekranı',
            '912' => 'Yazıcılar & Plotter',
            '913' => 'Access Point (Wi-Fi)',
            '914' => 'Ağ Anahtarı (Switch)',
            '915' => 'Server / Fiziksel Sunucu',
            '916' => 'Projeksiyon & Kamera',
        ];

        foreach ($records as $row) {
            $mchCode = trim((string) ($row['mch_code'] ?? ''));
            if ($mchCode === '') {
                continue;
            }

            $supMchCode = trim((string) ($row['sup_mch_code'] ?? ''));
            $catName = $catMap[$supMchCode] ?? trim((string) ($row['group_id'] ?: ($row['category_id'] ?: 'Donanım')));

            $payloads[] = [
                'ifs_external_id' => $mchCode,
                'item_code'       => $mchCode,
                'item_name'       => trim((string) ($row['mch_name'] ?? $mchCode)),
                'serial_no'       => trim((string) ($row['serial_no'] ?? '')),
                'category_name'   => $catName,
                'department_name' => trim((string) ($row['cost_center'] ?? '')),
                'aciklama'        => trim((string) ($row['note'] ?: ($row['mch_loc'] ?? ''))),
                'status'          => 'active',
                'statu_text'      => 'IFS Envanter Kaydı',
                'raw_payload'     => $row,
            ];
        }

        // 1. Resmi IT Envanter Tablosuna (assets) 900-916 kategorileriyle senkronize et
        $assetSyncResult = $this->custodyService->syncAssetsFromIfs($records);

        // 2. Zimmet takip tablosuna (ifs_custody_items) senkronize et
        $syncResult = $this->custodyService->syncIfsCustodyItems($payloads);

        SystemSetting::set('ifs_last_equipment_sync_at', now()->toDateTimeString(), 'ifs');
        SystemSetting::set('ifs_equipment_synced_count', (string) count($payloads), 'ifs');

        return array_merge([
            'success'        => true,
            'total_fetched'  => count($records),
            'assets_created' => $assetSyncResult['created'] ?? 0,
            'assets_updated' => $assetSyncResult['updated'] ?? 0,
        ], $syncResult);
    }

    /**
     * Synchronize actual custody assignments from IFS asyst_zimmet (tbwAsystZimmetSatir / frmAsystZimmet).
     */
    public function syncCustody(int $limit = 0): array
    {
        $response = $this->client->fetchCustody($limit);

        if (!$response['success']) {
            return [
                'success' => false,
                'error'   => $response['error'] ?? 'Custody fetch failed.',
            ];
        }

        $records = $response['data'] ?? [];
        $activeCount = 0;
        $returnedCount = 0;
        $assetsAssigned = 0;
        $matchedUsersCount = 0;

        // Preload all users by ifs_person_id, employee_no, and username
        $allUsers = User::with('department')->get();
        $usersByPersonId = [];
        $usersByEmployeeNo = [];
        $usersByUsername = [];

        foreach ($allUsers as $u) {
            if (!empty($u->ifs_person_id)) {
                $usersByPersonId[$u->ifs_person_id] = $u;
            }
            if (!empty($u->employee_no)) {
                $usersByEmployeeNo[$u->employee_no] = $u;
            }
            if (!empty($u->username)) {
                $usersByUsername[strtolower($u->username)] = $u;
            }
        }

        // Preload all assets by ifs_mch_code and serial_number
        $allAssets = Asset::all();
        $assetsByMch = [];
        $assetsBySerial = [];
        foreach ($allAssets as $a) {
            if (!empty($a->ifs_mch_code)) {
                $assetsByMch[$a->ifs_mch_code] = $a;
            }
            if (!empty($a->serial_number)) {
                $assetsBySerial[strtoupper(trim($a->serial_number))] = $a;
            }
        }

        $processedActiveAssets = [];

        foreach ($records as $row) {
            $debitNo       = trim((string) ($row['debit_no'] ?? ''));
            $mchCode       = trim((string) ($row['mch_code'] ?? ''));
            $personId      = trim((string) ($row['person_id'] ?? ''));
            $personName    = trim((string) ($row['person_name'] ?? ''));
            $serialNo      = trim((string) ($row['serial_no'] ?? ''));
            $equipmentName = trim((string) ($row['equipment_name'] ?? ''));
            $objstate      = trim((string) ($row['objstate'] ?? ''));
            $deliveryDate  = trim((string) ($row['delivery_date'] ?? ''));
            $returnDate    = trim((string) ($row['return_date'] ?? ''));

            if ($debitNo === '' && $mchCode === '') {
                continue;
            }

            // 1. Resolve User
            $user = null;
            if ($personId !== '') {
                $user = $usersByPersonId[$personId] ?? ($usersByEmployeeNo[$personId] ?? null);
            }
            if (!$user && $personName !== '') {
                $user = $this->custodyService->resolveUserForIfs('', $personId, $personName);
            }

            if ($user) {
                $matchedUsersCount++;
            }

            $isActive = ($objstate === 'ZimmetVerildi');
            if ($isActive) {
                $activeCount++;
            } else {
                $returnedCount++;
            }

            $parsedDelivery = null;
            if (!empty($deliveryDate)) {
                $cleanDate = substr($deliveryDate, 0, 10);
                if (strtotime($cleanDate)) {
                    $parsedDelivery = $cleanDate;
                }
            }
            $parsedReturn = null;
            if (!empty($returnDate)) {
                $cleanDate = substr($returnDate, 0, 10);
                if (strtotime($cleanDate)) {
                    $parsedReturn = $cleanDate;
                }
            }

            // 2. Update Asset (if active zimmet)
            $asset = $assetsByMch[$mchCode] ?? ($assetsBySerial[strtoupper($serialNo)] ?? null);
            if ($asset && $isActive && !isset($processedActiveAssets[$asset->id])) {
                $asset->update([
                    'status'               => 'assigned',
                    'assigned_user_id'     => $user?->id,
                    'assigned_person_name' => $user?->full_name ?: $personName,
                    'assigned_email'       => $user?->email,
                    'department_id'        => $user?->department_id,
                    'assigned_at'          => $parsedDelivery ? ($parsedDelivery . ' 09:00:00') : now(),
                    'last_synced_at'       => now(),
                ]);
                $processedActiveAssets[$asset->id] = true;
                $assetsAssigned++;
            }

            // 2b. Cihaz Yaşam Döngüsü ve Zimmet Tarihçesi (AssetAssignment)
            if ($asset) {
                $deliveryId = trim((string)($row['delivery_id'] ?? ''));
                $assignedByUser = $usersByPersonId[$deliveryId] ?? ($usersByEmployeeNo[$deliveryId] ?? null);

                $iadeAlanId = trim((string)($row['return_receipient_id'] ?? ''));
                $returnedToUser = $usersByPersonId[$iadeAlanId] ?? ($usersByEmployeeNo[$iadeAlanId] ?? null);

                $noteParts = [];
                $noteParts[] = "IFS Zimmet No: #{$debitNo}";
                if (!empty($row['delivery_name'])) {
                    $noteParts[] = "Teslim Eden: " . trim((string)$row['delivery_name']);
                }
                if (!empty($row['return_receipient_name'])) {
                    $noteParts[] = "İade Alan: " . trim((string)$row['return_receipient_name']);
                }
                if (!empty($row['note']) && $row['note'] !== $serialNo) {
                    $noteParts[] = "Not: " . trim((string)$row['note']);
                }
                $noteStr = implode(' | ', $noteParts);

                $existingAssignment = \App\Models\AssetAssignment::where('asset_id', $asset->id)
                    ->where('notes', 'like', "%#{$debitNo}%")
                    ->first();

                $assignmentData = [
                    'asset_id'                 => $asset->id,
                    'user_id'                  => $user?->id,
                    'person_email'             => $user?->email,
                    'person_name_snapshot'     => $personName ?: ($row['receiver_name'] ?? 'Personel'),
                    'department_name_snapshot' => $user?->department?->name ?? '',
                    'assigned_by'              => $assignedByUser?->id,
                    'assigned_at'              => $parsedDelivery ? ($parsedDelivery . ' 09:00:00') : ($asset->created_at ?: now()),
                    'returned_at'              => $parsedReturn ? ($parsedReturn . ' 17:00:00') : null,
                    'returned_to'              => $returnedToUser?->id,
                    'return_reason'            => $parsedReturn ? 'normal_return' : null,
                    'notes'                    => $noteStr,
                ];

                if ($existingAssignment) {
                    $existingAssignment->update($assignmentData);
                } else {
                    \App\Models\AssetAssignment::create($assignmentData);
                }
            }

            // 3. Save into IfsCustodyItem
            IfsCustodyItem::updateOrCreate(
                ['ifs_external_id' => 'IFS-ZIM-' . $debitNo],
                [
                    'zimmet_no'        => $debitNo,
                    'item_code'        => $mchCode,
                    'item_name'        => $equipmentName ?: $mchCode,
                    'serial_no'        => $serialNo,
                    'ifs_person_id'    => $personId ?: null,
                    'employee_name'    => $personName ?: null,
                    'email'            => $user?->email,
                    'matched_user_id'  => $user?->id,
                    'department_name'  => $user?->department?->name ?? '',
                    'teslim_eden'      => $row['delivery_id'] ?? null,
                    'teslim_eden_adi'  => $row['delivery_name'] ?? null,
                    'teslim_alan'      => $row['receiver_id'] ?? ($personId ?: null),
                    'teslim_alan_adi'  => $row['receiver_name'] ?? ($personName ?: null),
                    'onaylayan'        => $row['approver_id'] ?? null,
                    'onaylayan_adi'    => $row['approver_name'] ?? null,
                    'iade_eden'        => $row['returner_id'] ?? null,
                    'iade_eden_kisi'   => $row['returner_name'] ?? null,
                    'iade_alan'        => $row['return_receipient_id'] ?? null,
                    'iade_alan_kisi'   => $row['return_receipient_name'] ?? null,
                    'assigned_date'    => $parsedDelivery,
                    'return_date'      => $parsedReturn,
                    'status'           => $isActive ? 'active' : 'returned',
                    'statu_text'       => $row['state'] ?? ($isActive ? 'Zimmet Verildi' : 'İade Alındı'),
                    'aciklama'         => $row['note'] ?? null,
                    'taseron'          => $row['contract'] ?? '130',
                    'taseron_adi'      => 'OpsDock',
                    'raw_payload'      => $row,
                    'last_synced_at'   => now(),
                ]
            );
        }

        // 4. IFS'te iade edilmiş veya artık aktif zimmeti kalmamış cihazları OpsDock Envanterinde depoya al (Boşa çıkar)
        // Yalnızca tam senkronizasyonda (limit belirtilmediğinde veya tüm kayıtlar çekildiğinde) çalıştırılır.
        $assetsUnassignedCount = 0;
        if (empty($limit) || $limit >= count($records)) {
            $assetsToReturn = Asset::where(function ($q) {
                    $q->whereNotNull('ifs_mch_code')
                      ->orWhereHas('assignments', fn($as) => $as->where('notes', 'like', '%IFS Zimmet No:%'));
                })
                ->where('status', 'assigned')
                ->whereNotIn('id', array_keys($processedActiveAssets))
                ->get();

            foreach ($assetsToReturn as $a) {
                $a->update([
                    'status'               => 'in_stock',
                    'assigned_user_id'     => null,
                    'assigned_person_name' => null,
                    'assigned_email'       => null,
                    'assigned_at'          => null,
                    'last_synced_at'       => now(),
                ]);

                // Kapatılmamış açık bir atama kaydı varsa onu da depoya iade olarak kapat
                $openAssignment = $a->assignments()->whereNull('returned_at')->orderByDesc('id')->first();
                if ($openAssignment) {
                    $openAssignment->update([
                        'returned_at'   => now(),
                        'return_reason' => 'normal_return',
                    ]);
                }

                $assetsUnassignedCount++;
            }
        }

        SystemSetting::set('ifs_last_custody_sync_at', now()->toDateTimeString(), 'ifs');
        SystemSetting::set('ifs_custody_synced_count', (string) count($records), 'ifs');

        return [
            'success'           => true,
            'total_fetched'     => count($records),
            'active_custody'    => $activeCount,
            'returned_custody'  => $returnedCount,
            'assets_assigned'   => $assetsAssigned,
            'assets_unassigned' => $assetsUnassignedCount,
            'users_matched'     => $matchedUsersCount,
        ];
    }

    /**
     * Get Offboarding Alerts (Inactive employees with unreturned assets/zimmet).
     */
    public function getOffboardingAlerts(): array
    {
        // 1. Fetch inactive personnel from IFS who have a user_id or person_id
        $query = "SELECT person_id, name, user_id FROM person_info WHERE inactive = 'TRUE'";
        $resp = $this->client->rawQuery($query);

        if (!$resp['success']) {
            return [];
        }

        $inactivePersons = $resp['data'] ?? [];
        $alerts = [];

        $personIds = array_filter(array_column($inactivePersons, 'person_id'));
        $userIds   = array_filter(array_column($inactivePersons, 'user_id'));

        if (empty($personIds) && empty($userIds)) {
            return [];
        }

        // Find matching users in OpsDock
        $users = User::where(function ($q) use ($personIds, $userIds) {
            if (!empty($personIds)) {
                $q->whereIn('ifs_person_id', $personIds)
                  ->orWhereIn('employee_no', $personIds);
            }
            if (!empty($userIds)) {
                $q->orWhereIn('username', array_map('strtolower', $userIds));
            }
        })->with(['department'])->get();

        foreach ($users as $user) {
            $ifsItems = IfsCustodyItem::where('matched_user_id', $user->id)
                ->where('status', 'active')
                ->get();

            $itAssets = Asset::where('assigned_user_id', $user->id)
                ->where('status', 'assigned')
                ->get();

            $total = $ifsItems->count() + $itAssets->count();

            if ($total > 0) {
                $alerts[] = [
                    'user'       => $user,
                    'total'      => $total,
                    'ifs_items'  => $ifsItems,
                    'it_assets'  => $itAssets,
                ];
            }
        }

        return $alerts;
    }
}
