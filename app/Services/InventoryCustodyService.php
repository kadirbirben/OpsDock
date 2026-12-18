<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetCategory;
use App\Models\AssetImportBatch;
use App\Models\Department;
use App\Models\IfsCustodyItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InventoryCustodyService
{
    /**
     * E-posta adresi üzerinden OpsDock (Active Directory) kullanıcısını bulur.
     */
    public function resolveUserByEmail(?string $emailOrUsername): ?User
    {
        $clean = strtolower(trim((string) $emailOrUsername));
        if ($clean === '') {
            return null;
        }

        // 1. Doğrudan e-posta eşleşmesi (Ana Kural)
        $user = User::whereRaw('LOWER(email) = ?', [$clean])->first();
        if ($user) {
            return $user;
        }

        // 2. E-posta yerine AD kullanıcı adı girilmişse (örn: admin.user)
        if (!str_contains($clean, '@')) {
            $user = User::whereRaw('LOWER(username) = ?', [$clean])->first();
            if ($user) {
                return $user;
            }
        } else {
            // @ öncesi kullanıcı adı kontrolü (aynı kurumsal domain ise yedek kontrol)
            $localPart = explode('@', $clean)[0];
            if (!empty($localPart)) {
                $user = User::whereRaw('LOWER(username) = ?', [$localPart])->first();
                if ($user && empty($user->email)) {
                    return $user;
                }
            }
        }

        return null;
    }

    /**
     * Cihazı bir kullanıcıya (veya e-posta adresine) zimmetler ve zimmet tarihçesi oluşturur.
     */
    public function assignAsset(
        Asset $asset,
        ?User $targetUser,
        ?string $email,
        ?string $personName,
        User $actor,
        array $options = []
    ): AssetAssignment {
        return DB::transaction(function () use ($asset, $targetUser, $email, $personName, $actor, $options) {
            $cleanEmail = strtolower(trim((string) ($targetUser?->email ?: $email)));
            if (!$targetUser && $cleanEmail !== '') {
                $targetUser = $this->resolveUserByEmail($cleanEmail);
            }

            $assignedAt = !empty($options['assigned_at'])
                ? \Carbon\Carbon::parse($options['assigned_at'])
                : now();

            // Eğer cihaz zaten başka birinde aktif zimmetliyse, önceki zimmeti kapat
            $activeAssignment = $asset->activeAssignment()->first();
            if ($activeAssignment) {
                $activeAssignment->update([
                    'returned_at'   => $assignedAt,
                    'returned_to'   => $actor->id,
                    'return_reason' => 'transfer',
                    'notes'         => trim(($activeAssignment->notes ? $activeAssignment->notes . "\n" : '') . 'Yeni zimmet ataması nedeniyle otomatik devir alındı.'),
                ]);
            }

            $resolvedName = $targetUser?->full_name ?: ($personName ?: $cleanEmail);
            $resolvedDeptId = $targetUser?->department_id ?: ($options['department_id'] ?? $asset->department_id);
            $resolvedDeptName = $targetUser?->department?->name
                ?: ($resolvedDeptId ? Department::find($resolvedDeptId)?->name : null);

            $asset->update([
                'status'               => 'assigned',
                'assigned_user_id'     => $targetUser?->id,
                'assigned_email'       => $cleanEmail ?: null,
                'assigned_person_name' => $resolvedName,
                'department_id'        => $resolvedDeptId,
                'assigned_at'          => $assignedAt,
                'location'             => $options['location'] ?? $asset->location,
            ]);

            $assignment = AssetAssignment::create([
                'asset_id'                 => $asset->id,
                'user_id'                  => $targetUser?->id,
                'person_email'             => $cleanEmail ?: null,
                'person_name_snapshot'     => $resolvedName,
                'department_name_snapshot' => $resolvedDeptName,
                'assigned_by'              => $actor->id,
                'assigned_at'              => $assignedAt,
                'accessories'              => $options['accessories'] ?? null,
                'notes'                    => $options['notes'] ?? null,
            ]);

            AuditService::log(
                'asset.assigned',
                "{$asset->asset_tag} ({$asset->name}) cihazı {$resolvedName} ({$cleanEmail}) personeline zimmetlendi.",
                'inventory',
                'info',
                $asset,
                null,
                [
                    'asset_tag'     => $asset->asset_tag,
                    'serial_number' => $asset->serial_number,
                    'target_user'   => $resolvedName,
                    'target_email'  => $cleanEmail,
                ]
            );

            return $assignment;
        });
    }

    /**
     * Cihazın üzerindeki aktif zimmeti sonlandırır (Depoya, Tamire veya Hurdaya çeker).
     */
    public function returnAsset(
        Asset $asset,
        User $actor,
        string $nextStatus = 'in_stock',
        string $returnReason = 'normal_return',
        ?string $notes = null
    ): void {
        DB::transaction(function () use ($asset, $actor, $nextStatus, $returnReason, $notes) {
            $previousHolder = $asset->holder_display_name;
            $previousEmail = $asset->holder_email_display;

            $activeAssignment = $asset->activeAssignment()->first();
            if ($activeAssignment) {
                $activeAssignment->update([
                    'returned_at'   => now(),
                    'returned_to'   => $actor->id,
                    'return_reason' => $returnReason,
                    'notes'         => trim(($activeAssignment->notes ? $activeAssignment->notes . "\n" : '') . ($notes ?? '')),
                ]);
            }

            if (!in_array($nextStatus, ['in_stock', 'in_repair', 'retired', 'lost'], true)) {
                $nextStatus = 'in_stock';
            }

            $asset->update([
                'status'               => $nextStatus,
                'assigned_user_id'     => null,
                'assigned_email'       => null,
                'assigned_person_name' => null,
                'assigned_at'          => null,
            ]);

            AuditService::log(
                'asset.returned',
                "{$asset->asset_tag} ({$asset->name}) cihazı {$previousHolder} personelinden iade alındı. Yeni durum: {$asset->status_label}.",
                'inventory',
                'info',
                $asset,
                null,
                [
                    'asset_tag'       => $asset->asset_tag,
                    'previous_holder' => $previousHolder,
                    'previous_email'  => $previousEmail,
                    'next_status'     => $nextStatus,
                    'return_reason'   => $returnReason,
                ]
            );
        });
    }

    /**
     * IFS personelini e-posta, IFS Kişi Kodu (18125) veya Kişi Adı (DEMO USER) üzerinden bulur.
     */
    public function resolveUserForIfs(?string $email, ?string $personId, ?string $personName): ?User
    {
        // 1. Öncelik: E-Posta veya AD Kullanıcı Adı
        if (!empty($email)) {
            $user = $this->resolveUserByEmail($email);
            if ($user) {
                return $user;
            }
        }

        // 2. Öncelik: Daha önce eşleşmiş IFS Kişi Kodu (Örn: 18125)
        $cleanPersonId = trim((string) $personId);
        if ($cleanPersonId !== '') {
            $user = User::where('ifs_person_id', $cleanPersonId)
                ->orWhere('employee_no', $cleanPersonId)
                ->first();
            if ($user) {
                return $user;
            }
        }

        // 3. Öncelik: IFS Kişi Adı / Teslim Alan Adı (Örn: "DEMO USER" -> "admin.user" veya Ad Soyad)
        $cleanName = trim((string) $personName);
        if ($cleanName !== '') {
            $trMap = [
                'İ' => 'i', 'I' => 'i', 'ı' => 'i',
                'Ğ' => 'g', 'ğ' => 'g',
                'Ü' => 'u', 'ü' => 'u',
                'Ş' => 's', 'ş' => 's',
                'Ö' => 'o', 'ö' => 'o',
                'Ç' => 'c', 'ç' => 'c',
            ];
            $asciiName = strtolower(strtr($cleanName, $trMap));
            $asciiName = preg_replace('/\s+/', ' ', trim($asciiName));
            $dotUsername = str_replace(' ', '.', $asciiName);

            // 3a. AD username (admin.user) veya e-posta başlangıcı (admin.user@...)
            $user = User::whereRaw('LOWER(username) = ?', [$dotUsername])
                ->orWhereRaw('LOWER(email) LIKE ?', [$dotUsername . '@%'])
                ->first();
            if ($user) {
                return $user;
            }

            // 3b. Ad + Soyad normalize karşılaştırma (tekil eşleşme varsa)
            $candidates = User::where('status', true)->get()->filter(function ($u) use ($asciiName, $trMap) {
                $uFull = strtolower(strtr($u->full_name, $trMap));
                $uFull = preg_replace('/\s+/', ' ', trim($uFull));
                return $uFull === $asciiName;
            });

            if ($candidates->count() === 1) {
                return $candidates->first();
            }

            // 3c. Kelime kümesi ve göbek adı toleranslı eşleşme (Örn: "Serkan KARAMANLI" <-> "SERKAN SATILMIŞ KARAMANLI")
            $inputWords = array_values(array_filter(explode(' ', $asciiName)));
            if (count($inputWords) >= 2) {
                $normalizeWord = function ($w) {
                    return match ($w) {
                        'muhammed', 'muhammet' => 'muhammed',
                        'ahmed', 'ahmet'       => 'ahmed',
                        'mehmed', 'mehmet'     => 'mehmed',
                        default                => $w,
                    };
                };

                $normInput = array_map($normalizeWord, $inputWords);

                $candidates = User::where('status', true)->get()->filter(function ($u) use ($normInput, $normalizeWord, $trMap) {
                    $uFull = strtolower(strtr($u->full_name, $trMap));
                    $uWords = array_values(array_filter(explode(' ', preg_replace('/\s+/', ' ', trim($uFull)))));
                    if (count($uWords) < 2) {
                        return false;
                    }

                    $normUser = array_map($normalizeWord, $uWords);
                    $intersect = array_intersect($normUser, $normInput);
                    $userSurname = end($normUser);

                    // Kullanıcının tüm isim parçaları IFS isminde varsa ve soyadı kümede yer alıyorsa
                    return count($intersect) === count($normUser) && in_array($userSurname, $normInput);
                });

                if ($candidates->count() === 1) {
                    return $candidates->first();
                }
            }
        }

        return null;
    }

    /**
     * Yönetim panelinde kayıtlı özel IFS API alan eşleştirme (Mapping) kurallarını döndürür.
     */
    public function getIfsFieldMapping(): array
    {
        $raw = \App\Models\SystemSetting::get('ifs_api_field_map', '');
        $decoded = $raw ? json_decode($raw, true) : [];

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Gelen ham IFS JSON satırından (hangi kolon adıyla gelirse gelsin) ilgili alanı büyük/küçük harf,
     * boşluk, alt çizgi ve CF$_ (IFS Custom Field) önekine duyarsız olarak çeker.
     */
    protected function extractIfsField(array $row, string $targetField, array $customMap, array $aliases): string
    {
        // 1. Admin panelden özel bir JSON alanı seçtiyse önce ona bak
        if (!empty($customMap[$targetField])) {
            $mappedKey = trim((string) $customMap[$targetField]);
            if (array_key_exists($mappedKey, $row) && !is_array($row[$mappedKey])) {
                return trim((string) $row[$mappedKey]);
            }
            array_unshift($aliases, $mappedKey);
        }

        // Satır anahtarlarını normalize edilmiş haritaya çevir (Örn: "CF$_EKIPMAN_KODU" -> "ekipmankodu")
        $normalizedRow = [];
        foreach ($row as $k => $v) {
            if (is_array($v) || is_object($v)) {
                continue;
            }
            $normKey = $this->normalizeFieldKey((string) $k);
            $normalizedRow[$normKey] = trim((string) $v);
            // CF$_ veya C_ önekli IFS özel alanlarının öneksiz halini de ekle
            $strippedKey = preg_replace('/^(cf\$_|cf_|c_)/i', '', (string) $k);
            $normalizedRow[$this->normalizeFieldKey($strippedKey)] = trim((string) $v);
        }

        foreach ($aliases as $alias) {
            if (array_key_exists($alias, $row) && !is_array($row[$alias])) {
                $val = trim((string) $row[$alias]);
                if ($val !== '') {
                    return $val;
                }
            }
            $normAlias = $this->normalizeFieldKey($alias);
            if (isset($normalizedRow[$normAlias]) && $normalizedRow[$normAlias] !== '') {
                return $normalizedRow[$normAlias];
            }
        }

        return '';
    }

    protected function normalizeFieldKey(string $key): string
    {
        $trMap = [
            'İ' => 'i', 'I' => 'i', 'ı' => 'i',
            'Ğ' => 'g', 'ğ' => 'g',
            'Ü' => 'u', 'ü' => 'u',
            'Ş' => 's', 'ş' => 's',
            'Ö' => 'o', 'ö' => 'o',
            'Ç' => 'c', 'ç' => 'c',
        ];
        $clean = strtolower(strtr($key, $trMap));

        return preg_replace('/[^a-z0-9]/', '', $clean);
    }

    /**
     * IFS API veya IFS Excel'den gelen zimmet satırlarını (Şemasız Esnek Mapping ile) işler.
     */
    public function syncIfsCustodyItems(array $items): array
    {
        $created = 0;
        $updated = 0;
        $matched = 0;
        $unmatched = 0;
        $now = now();
        $customMap = $this->getIfsFieldMapping();

        // Son gelen paketin kolon isimlerini ve ilk örnek satırını kaydet (Panelde Mapping için)
        if (!empty($items[0]) && is_array($items[0])) {
            $sampleRow = $items[0];
            $detectedKeys = array_keys($sampleRow);
            \App\Models\SystemSetting::set('ifs_last_received_keys', json_encode($detectedKeys, JSON_UNESCAPED_UNICODE), 'ifs');
            \App\Models\SystemSetting::set('ifs_last_received_sample', json_encode($sampleRow, JSON_UNESCAPED_UNICODE), 'ifs');
        }

        DB::transaction(function () use ($items, $customMap, &$created, &$updated, &$matched, &$unmatched, $now) {
            foreach ($items as $row) {
                if (!is_array($row) || empty($row)) {
                    continue;
                }

                $zimmetNo      = $this->extractIfsField($row, 'zimmet_no', $customMap, ['zimmet_no', 'Zimmet No', 'ZIMMET_NO', 'custody_no', 'custody_id', 'issue_id', 'ifs_external_id', 'record_id', 'objid', 'id']);
                $aciklama      = $this->extractIfsField($row, 'aciklama', $customMap, ['aciklama', 'Açıklama', 'ACIKLAMA', 'description_2', 'remark']);
                $taseron       = $this->extractIfsField($row, 'taseron', $customMap, ['taseron', 'Taşeron', 'TASERON', 'subcontractor', 'company', 'supplier_id']);
                $taseronAdi    = $this->extractIfsField($row, 'taseron_adi', $customMap, ['taseron_adi', 'Taşeron Adı', 'TASERON_ADI', 'subcontractor_name', 'company_name']);
                $personId      = $this->extractIfsField($row, 'kisi', $customMap, ['kisi', 'Kişi', 'KISI', 'ifs_person_id', 'person_id', 'emp_no', 'employee_id', 'employee_no', 'teslim_alan']);
                $empName       = $this->extractIfsField($row, 'kisi_adi', $customMap, ['kisi_adi', 'Kişi Adı', 'KISI_ADI', 'person_name', 'employee_name', 'emp_name', 'full_name', 'teslim_alan_adi']);
                $email         = strtolower($this->extractIfsField($row, 'email', $customMap, ['email', 'e_posta', 'eposta', 'mail', 'person_email', 'work_email', 'comm_data']));
                $itemCode      = $this->extractIfsField($row, 'ekipman_kodu', $customMap, ['ekipman_kodu', 'Ekipman Kodu', 'EKIPMAN_KODU', 'equipment_code', 'mch_code', 'object_id', 'item_code', 'part_no', 'asset_code']);
                $itemName      = $this->extractIfsField($row, 'ekipman_adi', $customMap, ['ekipman_adi', 'Ekipman Adı', 'EKIPMAN_ADI', 'equipment_name', 'mch_name', 'object_desc', 'item_name', 'part_desc', 'description']);
                $teslimEden    = $this->extractIfsField($row, 'teslim_eden', $customMap, ['teslim_eden', 'Teslim Eden', 'TESLIM_EDEN', 'delivered_by', 'issued_by']);
                $teslimEdenAdi = $this->extractIfsField($row, 'teslim_eden_adi', $customMap, ['teslim_eden_adi', 'Teslim Eden Adı', 'TESLIM_EDEN_ADI', 'delivered_by_name', 'issued_by_name']);
                $teslimAlan    = $this->extractIfsField($row, 'teslim_alan', $customMap, ['teslim_alan', 'Teslim Alan', 'TESLIM_ALAN', 'received_by']) ?: $personId;
                $teslimAlanAdi = $this->extractIfsField($row, 'teslim_alan_adi', $customMap, ['teslim_alan_adi', 'Teslim Alan Adı', 'TESLIM_ALAN_ADI', 'received_by_name']) ?: $empName;
                $onaylayan     = $this->extractIfsField($row, 'onaylayan', $customMap, ['onaylayan', 'Onaylayan', 'ONAYLAYAN', 'approved_by']);
                $onaylayanAdi  = $this->extractIfsField($row, 'onaylayan_adi', $customMap, ['onaylayan_adi', 'Onaylayan Adı', 'ONAYLAYAN_ADI', 'approved_by_name']);
                $teslimTarihi  = $this->extractIfsField($row, 'teslim_tarihi', $customMap, ['teslim_tarihi', 'Teslim Tarihi', 'TESLIM_TARIHI', 'assigned_date', 'issue_date', 'delivery_date']);
                $iadeEden      = $this->extractIfsField($row, 'iade_eden', $customMap, ['iade_eden', 'İade Eden', 'IADE_EDEN', 'returned_by']);
                $iadeEdenKisi  = $this->extractIfsField($row, 'iade_eden_kisi', $customMap, ['iade_eden_kisi', 'İade Eden Kişi', 'IADE_EDEN_KISI', 'returned_by_name']);
                $iadeAlan      = $this->extractIfsField($row, 'iade_alan', $customMap, ['iade_alan', 'İade Alan', 'IADE_ALAN', 'return_received_by']);
                $iadeAlanKisi  = $this->extractIfsField($row, 'iade_alan_kisi', $customMap, ['iade_alan_kisi', 'İade Alan Kişi', 'IADE_ALAN_KISI', 'return_received_by_name']);
                $projeNo       = $this->extractIfsField($row, 'proje_no', $customMap, ['proje_no', 'Proje No', 'PROJE_NO', 'project_id', 'project_no']);
                $projeAdi      = $this->extractIfsField($row, 'proje_adi', $customMap, ['proje_adi', 'Proje Adı', 'PROJE_ADI', 'project_name']);
                $iadeTarihi    = $this->extractIfsField($row, 'iade_tarihi', $customMap, ['iade_tarihi', 'İade Tarihi', 'IADE_TARIHI', 'return_date']);
                $statuRaw      = $this->extractIfsField($row, 'statu', $customMap, ['statu', 'Statü', 'STATU', 'status', 'state', 'objstate']) ?: 'Zimmet Verildi';
                $not           = $this->extractIfsField($row, 'not', $customMap, ['not', 'Not', 'NOT', 'notes', 'note', 'note_text']);
                $serialNo      = $this->extractIfsField($row, 'serial_no', $customMap, ['serial_no', 'serial_number', 'seri_no', 'SERI_NO']);

                // Şemasız gelen veride hiçbir standart alan adı tutmasa bile kaydı reddetme, ham veriden başlık üret!
                if ($itemName === '' && $itemCode === '') {
                    $scalarVals = array_values(array_filter($row, fn($v) => is_scalar($v) && trim((string) $v) !== ''));
                    $itemCode = (string) ($scalarVals[0] ?? 'IFS-KAYIT');
                    $itemName = (string) ($scalarVals[1] ?? $itemCode);
                } elseif ($itemName === '') {
                    $itemName = $itemCode;
                }

                // Eğer seri no ayrı gönderilmemiş ama "Not" alanında tek kelime seri no varsa (Örn: 2433ZEK9GR38 veya UPP01DC4)
                if ($serialNo === '' && $not !== '' && preg_match('/^([A-Z0-9\-]{6,25})(\s|$)/i', $not, $m)) {
                    $serialNo = $m[1];
                }

                // Tekil IFS anahtarı (Öncelikle Zimmet No: Örn. 12681)
                $externalId = $zimmetNo !== ''
                    ? ('IFS-ZIM-' . $zimmetNo)
                    : md5(json_encode($row, JSON_UNESCAPED_UNICODE));

                // Kullanıcıyı E-Posta, IFS Kişi Kodu (18125) veya Kişi Adı (DEMO USER) ile bul
                $user = $this->resolveUserForIfs($email, $personId, $empName ?: $teslimAlanAdi);
                if ($user) {
                    $matched++;
                    if ($personId !== '' && empty($user->ifs_person_id)) {
                        $user->updateQuietly(['ifs_person_id' => $personId]);
                    }
                } else {
                    $unmatched++;
                }

                $statuLower = mb_strtolower($statuRaw, 'UTF-8');
                $status = 'active';
                if (
                    $statuLower === 'returned'
                    || str_contains($statuLower, 'iade')
                    || str_contains($statuLower, 'iptal')
                    || $iadeTarihi !== ''
                ) {
                    $status = 'returned';
                }

                $assignedDate = null;
                if ($teslimTarihi !== '') {
                    try {
                        $assignedDate = \Carbon\Carbon::parse(str_replace('/', '.', $teslimTarihi))->format('Y-m-d');
                    } catch (\Throwable $e) {
                        $assignedDate = null;
                    }
                }

                $returnDate = null;
                if ($iadeTarihi !== '') {
                    try {
                        $returnDate = \Carbon\Carbon::parse(str_replace('/', '.', $iadeTarihi))->format('Y-m-d');
                    } catch (\Throwable $e) {
                        $returnDate = null;
                    }
                }

                $existing = IfsCustodyItem::where('ifs_external_id', $externalId)
                    ->orWhere(function ($q) use ($zimmetNo) {
                        if ($zimmetNo !== '') {
                            $q->where('zimmet_no', $zimmetNo);
                        }
                    })
                    ->first();

                $payload = [
                    'zimmet_no'       => $zimmetNo ?: null,
                    'aciklama'        => $aciklama ?: null,
                    'taseron'         => $taseron ?: 'YLV_SHIPYARD',
                    'taseron_adi'     => $taseronAdi ?: 'OpsDock',
                    'ifs_person_id'   => $personId ?: null,
                    'email'           => $email ?: ($user?->email ? strtolower($user->email) : null),
                    'employee_name'   => $empName ?: ($teslimAlanAdi ?: $user?->full_name),
                    'matched_user_id' => $user?->id,
                    'department_name' => $row['department_name'] ?? $row['department'] ?? $user?->department?->name,
                    'item_code'       => $itemCode ?: null,
                    'item_name'       => $itemName,
                    'category_name'   => $row['category_name'] ?? $row['category'] ?? 'IFS Ekipman Zimmeti',
                    'serial_no'       => $serialNo ?: null,
                    'quantity'        => is_numeric($row['quantity'] ?? null) ? (float) $row['quantity'] : 1,
                    'unit'            => strtoupper(trim((string) ($row['unit'] ?? 'ADET'))),
                    'teslim_eden'     => $teslimEden ?: null,
                    'teslim_eden_adi' => $teslimEdenAdi ?: null,
                    'teslim_alan'     => $teslimAlan ?: null,
                    'teslim_alan_adi' => $teslimAlanAdi ?: null,
                    'onaylayan'       => $onaylayan ?: null,
                    'onaylayan_adi'   => $onaylayanAdi ?: null,
                    'assigned_date'   => $assignedDate,
                    'iade_eden'       => $iadeEden ?: null,
                    'iade_eden_kisi'  => $iadeEdenKisi ?: null,
                    'iade_alan'       => $iadeAlan ?: null,
                    'iade_alan_kisi'  => $iadeAlanKisi ?: null,
                    'proje_no'        => $projeNo ?: null,
                    'proje_adi'       => $projeAdi ?: null,
                    'return_date'     => $returnDate,
                    'status'          => $status,
                    'statu_text'      => $statuRaw ?: ($status === 'active' ? 'Zimmet Verildi' : 'İade Edildi'),
                    'notes'           => $not ?: null,
                    'raw_payload'     => $row,
                    'last_synced_at'  => $now,
                ];

                if ($existing) {
                    $existing->update($payload);
                    $updated++;
                } else {
                    IfsCustodyItem::create(array_merge(['ifs_external_id' => $externalId], $payload));
                    $created++;
                }
            }
        });

        return [
            'created'   => $created,
            'updated'   => $updated,
            'matched'   => $matched,
            'unmatched' => $unmatched,
        ];
    }

    /**
     * Panelden alan eşleştirmesi (Field Mapping) güncellendiğinde veritabanındaki mevcut
     * ham IFS paketlerini (raw_payload) yeni eşleştirmeyle tekrar işler!
     */
    public function reprocessAllIfsRawPayloads(): array
    {
        $rawRows = IfsCustodyItem::whereNotNull('raw_payload')
            ->pluck('raw_payload')
            ->filter(fn($r) => is_array($r) && !empty($r))
            ->values()
            ->all();

        if (empty($rawRows)) {
            return ['created' => 0, 'updated' => 0, 'matched' => 0, 'unmatched' => 0];
        }

        return $this->syncIfsCustodyItems($rawRows);
    }

    /**
     * Bekleyen (eşleşmemiş) envanter ve IFS zimmet kayıtlarını e-posta adresi üzerinden tekrar tarayıp kullanıcılara bağlar.
     */
    public function reconcileAllByEmail(): array
    {
        $assetsMatched = 0;
        $ifsMatched = 0;

        $unmatchedAssets = Asset::whereNull('assigned_user_id')
            ->whereNotNull('assigned_email')
            ->get();

        foreach ($unmatchedAssets as $asset) {
            $user = $this->resolveUserByEmail($asset->assigned_email);
            if ($user) {
                $asset->update([
                    'assigned_user_id'     => $user->id,
                    'assigned_person_name' => $user->full_name,
                    'department_id'        => $user->department_id ?? $asset->department_id,
                ]);
                AssetAssignment::where('asset_id', $asset->id)
                    ->whereNull('user_id')
                    ->update([
                        'user_id'                  => $user->id,
                        'person_name_snapshot'     => $user->full_name,
                        'department_name_snapshot' => $user->department?->name,
                    ]);
                $assetsMatched++;
            }
        }

        $unmatchedIfs = IfsCustodyItem::whereNull('matched_user_id')->get();

        foreach ($unmatchedIfs as $item) {
            $user = $this->resolveUserForIfs($item->email, $item->ifs_person_id, $item->employee_name ?: $item->teslim_alan_adi);
            if ($user) {
                $item->update([
                    'matched_user_id' => $user->id,
                    'email'           => $item->email ?: strtolower((string) $user->email),
                    'employee_name'   => $item->employee_name ?: $user->full_name,
                    'department_name' => $item->department_name ?: $user->department?->name,
                ]);
                if (!empty($item->ifs_person_id) && empty($user->ifs_person_id)) {
                    $user->updateQuietly(['ifs_person_id' => $item->ifs_person_id]);
                }
                $ifsMatched++;
            }
        }

        return [
            'assets_matched' => $assetsMatched,
            'ifs_matched'    => $ifsMatched,
        ];
    }

    /**
     * Yüklenen Excel (.xlsx, .xls) veya CSV (.csv) dosyasını okuyup [headers, rows] olarak döndürür.
     * Harici paket gerektirmez; PHP yerleşik ZipArchive + SimpleXML + DOM/CSV okuyucu kullanır.
     */
    public function parseSpreadsheetFile(string $filePath, string $originalName): array
    {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        // 1. Gerçek .xlsx (OpenXML ZIP paketi) kontrolü
        $firstBytes = file_get_contents($filePath, false, null, 0, 4);
        if ($firstBytes === "PK\x03\x04" || $ext === 'xlsx') {
            $parsed = $this->parseXlsx($filePath);
            if (!empty($parsed['headers'])) {
                return $parsed;
            }
        }

        // 2. HTML Tablo veya XML Spreadsheet (.xls olarak kaydedilmiş dosyalar)
        $rawContent = file_get_contents($filePath);
        if (stripos($rawContent, '<table') !== false || stripos($rawContent, '<Row') !== false) {
            $parsed = $this->parseHtmlOrXmlXls($rawContent);
            if (!empty($parsed['headers'])) {
                return $parsed;
            }
        }

        // 3. CSV / TSV / Noktalı Virgül Ayrılmış Dosya (.csv / .txt)
        return $this->parseCsv($filePath);
    }

    protected function parseXlsx(string $filePath): array
    {
        if (!class_exists(\ZipArchive::class)) {
            return ['headers' => [], 'rows' => []];
        }

        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            return ['headers' => [], 'rows' => []];
        }

        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $sx = @simplexml_load_string($sharedXml);
            if ($sx && isset($sx->si)) {
                foreach ($sx->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $text = '';
                        foreach ($si->r as $run) {
                            $text .= (string) $run->t;
                        }
                        $sharedStrings[] = $text;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            return ['headers' => [], 'rows' => []];
        }

        $sx = @simplexml_load_string($sheetXml);
        if (!$sx || !isset($sx->sheetData->row)) {
            return ['headers' => [], 'rows' => []];
        }

        $allRows = [];
        foreach ($sx->sheetData->row as $row) {
            $rowData = [];
            $maxColIndex = 0;
            foreach ($row->c as $c) {
                $cellRef = (string) $c['r']; // Örn: A1, B1, AA1
                $colLetters = preg_replace('/[0-9]+/', '', $cellRef);
                $colIndex = $this->columnLettersToIndex($colLetters);
                $maxColIndex = max($maxColIndex, $colIndex);

                $type = (string) $c['t'];
                $val = '';
                if ($type === 's') {
                    $idx = (int) $c->v;
                    $val = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) ($c->is->t ?? '');
                } else {
                    $val = (string) ($c->v ?? '');
                }
                $rowData[$colIndex] = trim($val);
            }

            if (!empty($rowData)) {
                $normalizedRow = [];
                for ($i = 0; $i <= $maxColIndex; $i++) {
                    $normalizedRow[$i] = $rowData[$i] ?? '';
                }
                if ( count(array_filter($normalizedRow, fn($v) => $v !== '')) > 0 ) {
                    $allRows[] = $normalizedRow;
                }
            }
        }

        if (empty($allRows)) {
            return ['headers' => [], 'rows' => []];
        }

        $headers = array_shift($allRows);
        return ['headers' => $headers, 'rows' => $allRows];
    }

    protected function columnLettersToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return max(0, $index - 1);
    }

    protected function parseHtmlOrXmlXls(string $content): array
    {
        $allRows = [];
        if (stripos($content, '<table') !== false) {
            $dom = new \DOMDocument();
            @$dom->loadHTML('<?xml encoding="UTF-8">' . $content);
            $trs = $dom->getElementsByTagName('tr');
            foreach ($trs as $tr) {
                $row = [];
                foreach ($tr->childNodes as $cell) {
                    if (in_array(strtolower($cell->nodeName), ['td', 'th'], true)) {
                        $row[] = trim($cell->textContent);
                    }
                }
                if (count(array_filter($row, fn($v) => $v !== '')) > 0) {
                    $allRows[] = $row;
                }
            }
        }

        if (empty($allRows)) {
            return ['headers' => [], 'rows' => []];
        }

        $headers = array_shift($allRows);
        return ['headers' => $headers, 'rows' => $allRows];
    }

    protected function parseCsv(string $filePath): array
    {
        $raw = file_get_contents($filePath);
        // UTF-8 BOM temizle
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);

        // Türkçe Windows-1254 / ISO-8859-9 ise UTF-8'e çevir
        if (!mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1254, ISO-8859-9, ISO-8859-1');
        }

        $lines = preg_split('/\r\n|\r|\n/', trim($raw));
        if (empty($lines)) {
            return ['headers' => [], 'rows' => []];
        }

        // Ayırıcıyı (; veya , veya \t) ilk satırdan tespit et
        $firstLine = $lines[0];
        $delimiter = ';';
        if (substr_count($firstLine, "\t") > substr_count($firstLine, ';') && substr_count($firstLine, "\t") > substr_count($firstLine, ',')) {
            $delimiter = "\t";
        } elseif (substr_count($firstLine, ',') > substr_count($firstLine, ';')) {
            $delimiter = ',';
        }

        $allRows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $parsed = str_getcsv($line, $delimiter);
            $parsed = array_map(fn($v) => trim((string) $v), $parsed);
            if (count(array_filter($parsed, fn($v) => $v !== '')) > 0) {
                $allRows[] = $parsed;
            }
        }

        if (empty($allRows)) {
            return ['headers' => [], 'rows' => []];
        }

        $headers = array_shift($allRows);
        return ['headers' => $headers, 'rows' => $allRows];
    }

    /**
     * Excel sütun başlıklarını okuyarak sistem alanlarıyla otomatik eşleştirir.
     */
    public function autoDetectMapping(array $headers): array
    {
        $mapping = [];
        foreach ($headers as $idx => $header) {
            $h = mb_strtolower(trim((string) $header), 'UTF-8');
            $hAscii = str_replace(['ı', 'ğ', 'ü', 'ş', 'ö', 'ç', 'İ'], ['i', 'g', 'u', 's', 'o', 'c', 'i'], $h);

            if (preg_match('/(envanter|demirbas|asset\s*tag|barkod|cihaz\s*kodu|ekipman\s*kod)/', $hAscii)) {
                $mapping[$idx] = 'asset_tag';
            } elseif (preg_match('/(seri\s*no|serial|s\/n|sn\b|iccid)/', $hAscii)) {
                $mapping[$idx] = 'serial_number';
            } elseif (preg_match('/(kategori|tur\b|cinsi|tipi|category)/', $hAscii)) {
                $mapping[$idx] = 'category';
            } elseif (preg_match('/(cihaz\s*adi|ekipman\s*adi|urun\s*adi|malzeme\s*adi|donanim|aciklama|tanim|name)/', $hAscii)) {
                $mapping[$idx] = 'name';
            } elseif (preg_match('/(marka|brand|uretici)/', $hAscii)) {
                $mapping[$idx] = 'brand';
            } elseif (preg_match('/(model)/', $hAscii)) {
                $mapping[$idx] = 'model';
            } elseif (preg_match('/(mail|e-posta|eposta|email)/', $hAscii)) {
                $mapping[$idx] = 'assigned_email';
            } elseif (preg_match('/(zimmetli|kullanici|personel|kisi\s*adi|ad\s*soyad|teslim\s*alan\s*adi)/', $hAscii)) {
                $mapping[$idx] = 'assigned_person_name';
            } elseif (preg_match('/(departman|bolum|birim|department)/', $hAscii)) {
                $mapping[$idx] = 'department';
            } elseif (preg_match('/(konum|lokasyon|bina|ofis|location)/', $hAscii)) {
                $mapping[$idx] = 'location';
            } elseif (preg_match('/(durum|statu|status)/', $hAscii)) {
                $mapping[$idx] = 'status';
            } elseif (preg_match('/(ifs\s*kod|ifs\s*no|part\s*no)/', $hAscii)) {
                $mapping[$idx] = 'ifs_item_code';
            } elseif (preg_match('/(not\b|notlar|aciklama\s*2|notes)/', $hAscii)) {
                $mapping[$idx] = 'notes';
            } else {
                // Diğer tüm sütunları teknik özellik (JSONB Spec) olarak koru!
                $mapping[$idx] = 'spec:' . trim((string) $header);
            }
        }

        return $mapping;
    }

    /**
     * Eşleştirilen Excel satırlarını BT Envanterine (assets) veya IFS Zimmet tablosuna aktarır.
     */
    public function importMappedRows(
        array $headers,
        array $rows,
        array $columnMapping,
        string $importTarget,
        ?int $defaultCategoryId,
        User $actor,
        string $fileName
    ): AssetImportBatch {
        $created = 0;
        $updated = 0;
        $matchedUsers = 0;
        $unmatchedUsers = 0;

        if ($importTarget === 'ifs_custody') {
            $ifsItems = [];
            foreach ($rows as $row) {
                $item = [];
                foreach ($headers as $colIdx => $rawHeader) {
                    $val = trim((string) ($row[$colIdx] ?? ''));
                    if ($val !== '') {
                        $item[$rawHeader] = $val;
                    }
                }
                foreach ($columnMapping as $colIdx => $field) {
                    $val = trim((string) ($row[$colIdx] ?? ''));
                    if ($val === '' || $field === 'ignore') {
                        continue;
                    }
                    match ($field) {
                        'assigned_email'       => $item['email'] = $val,
                        'assigned_person_name' => $item['kisi_adi'] = $val,
                        'ifs_item_code', 'asset_tag' => $item['ekipman_kodu'] = $val,
                        'name'                 => $item['ekipman_adi'] = $val,
                        'category'             => $item['category_name'] = $val,
                        'serial_number'        => $item['serial_no'] = $val,
                        'department'           => $item['department_name'] = $val,
                        'status'               => $item['statu'] = $val,
                        'notes'                => $item['not'] = $val,
                        default                => null,
                    };
                }
                if (!empty($item['ekipman_adi']) || !empty($item['ekipman_kodu']) || !empty($item['item_name']) || !empty($item['item_code'])) {
                    $ifsItems[] = $item;
                }
            }

            $res = $this->syncIfsCustodyItems($ifsItems);

            return AssetImportBatch::create([
                'uploaded_by'        => $actor->id,
                'file_name'          => $fileName,
                'import_target'      => 'ifs_custody',
                'total_rows'         => count($rows),
                'created_count'      => $res['created'],
                'updated_count'      => $res['updated'],
                'matched_user_count' => $res['matched'],
                'unmatched_count'    => $res['unmatched'],
                'summary'            => $res,
            ]);
        }

        // BT Envanteri (assets) İçe Aktarma
        $categories = AssetCategory::all();
        $departments = Department::all();

        DB::transaction(function () use (
            $headers,
            $rows,
            $columnMapping,
            $defaultCategoryId,
            $actor,
            $fileName,
            $categories,
            $departments,
            &$created,
            &$updated,
            &$matchedUsers,
            &$unmatchedUsers
        ) {
            foreach ($rows as $row) {
                $data = [
                    'specs' => [],
                ];

                foreach ($columnMapping as $colIdx => $field) {
                    $val = trim((string) ($row[$colIdx] ?? ''));
                    if ($val === '' || $field === 'ignore') {
                        continue;
                    }

                    if (str_starts_with($field, 'spec:')) {
                        $specLabel = substr($field, 5) ?: ($headers[$colIdx] ?? 'Özellik');
                        $data['specs'][$specLabel] = $val;
                    } else {
                        $data[$field] = $val;
                    }
                }

                // Tamamen boş satırları atla
                if (empty($data['name']) && empty($data['serial_number']) && empty($data['brand']) && empty($data['model']) && empty($data['asset_tag'])) {
                    continue;
                }

                // Kategori çözümle
                $categoryId = $defaultCategoryId;
                if (!empty($data['category'])) {
                    $catInput = mb_strtolower($data['category'], 'UTF-8');
                    $matchedCat = $categories->first(function ($c) use ($catInput) {
                        return str_contains(mb_strtolower($c->name, 'UTF-8'), $catInput)
                            || str_contains($catInput, mb_strtolower($c->slug, 'UTF-8'));
                    });
                    if ($matchedCat) {
                        $categoryId = $matchedCat->id;
                    }
                }
                if (!$categoryId) {
                    $categoryId = $categories->first()?->id;
                }

                // Cihaz adını oluştur (Boşsa Marka + Model veya Kategori)
                $name = $data['name'] ?? trim(($data['brand'] ?? '') . ' ' . ($data['model'] ?? ''));
                if ($name === '') {
                    $catObj = $categories->firstWhere('id', $categoryId);
                    $name = ($catObj?->name ?? 'BT Cihazı') . (!empty($data['serial_number']) ? ' (' . $data['serial_number'] . ')' : '');
                }

                // E-Posta üzerinden zimmetli kullanıcıyı bul
                $email = strtolower(trim((string) ($data['assigned_email'] ?? '')));
                $personName = trim((string) ($data['assigned_person_name'] ?? ''));

                // Eğer personName alanına yanlışlıkla e-posta yazılmışsa otomatik algıla
                if ($email === '' && str_contains($personName, '@')) {
                    $email = strtolower($personName);
                }

                $user = $this->resolveUserByEmail($email);
                if ($user) {
                    $matchedUsers++;
                    $email = strtolower((string) $user->email);
                    $personName = $user->full_name;
                } elseif ($email !== '' || $personName !== '') {
                    $unmatchedUsers++;
                }

                // Departman çözümle
                $departmentId = $user?->department_id;
                if (!$departmentId && !empty($data['department'])) {
                    $deptInput = mb_strtolower($data['department'], 'UTF-8');
                    $matchedDept = $departments->first(fn($d) => str_contains(mb_strtolower($d->name, 'UTF-8'), $deptInput));
                    if ($matchedDept) {
                        $departmentId = $matchedDept->id;
                    }
                }

                // Durum (Status) çözümle
                $hasAssignee = ($user !== null || $email !== '' || $personName !== '');
                $status = $hasAssignee ? 'assigned' : 'in_stock';
                if (!empty($data['status'])) {
                    $stInput = mb_strtolower($data['status'], 'UTF-8');
                    if (str_contains($stInput, 'ariza') || str_contains($stInput, 'arıza') || str_contains($stInput, 'tamir') || str_contains($stInput, 'servis')) {
                        $status = 'in_repair';
                    } elseif (str_contains($stInput, 'hurda') || str_contains($stInput, 'emekli') || str_contains($stInput, 'pasif')) {
                        $status = 'retired';
                    } elseif (str_contains($stInput, 'depo') || str_contains($stInput, 'bosta') || str_contains($stInput, 'boşta')) {
                        $status = $hasAssignee ? 'assigned' : 'in_stock';
                    }
                }

                // Mevcut cihaz kontrolü (Asset Tag veya Seri No üzerinden Upsert)
                $existingAsset = null;
                if (!empty($data['asset_tag'])) {
                    $existingAsset = Asset::withTrashed()->where('asset_tag', $data['asset_tag'])->first();
                }
                if (!$existingAsset && !empty($data['serial_number'])) {
                    $existingAsset = Asset::withTrashed()->where('serial_number', $data['serial_number'])->first();
                }

                $payload = [
                    'category_id'          => $categoryId,
                    'name'                 => $name,
                    'brand'                => $data['brand'] ?? $existingAsset?->brand,
                    'model'                => $data['model'] ?? $existingAsset?->model,
                    'serial_number'        => $data['serial_number'] ?? $existingAsset?->serial_number,
                    'status'               => $status,
                    'assigned_user_id'     => $status === 'assigned' ? $user?->id : null,
                    'assigned_email'       => $status === 'assigned' ? ($email ?: null) : null,
                    'assigned_person_name' => $status === 'assigned' ? ($personName ?: ($email ?: null)) : null,
                    'department_id'        => $departmentId ?? $existingAsset?->department_id,
                    'location'             => $data['location'] ?? $existingAsset?->location,
                    'ifs_item_code'        => $data['ifs_item_code'] ?? $existingAsset?->ifs_item_code,
                    'specs'                => array_merge($existingAsset?->specs ?? [], $data['specs'] ?? []),
                    'notes'                => $data['notes'] ?? $existingAsset?->notes,
                ];

                if ($existingAsset) {
                    if ($existingAsset->trashed()) {
                        $existingAsset->restore();
                    }
                    if ($status === 'assigned' && !$existingAsset->assigned_at) {
                        $payload['assigned_at'] = now();
                    }
                    $existingAsset->update($payload);
                    $asset = $existingAsset;
                    $updated++;
                } else {
                    $payload['asset_tag'] = !empty($data['asset_tag'])
                        ? $data['asset_tag']
                        : Asset::generateNextTag($categoryId);
                    if ($status === 'assigned') {
                        $payload['assigned_at'] = now();
                    }
                    $asset = Asset::create($payload);
                    $created++;
                }

                // Zimmetli ise ve aktif zimmet kaydı yoksa tarihçeye de işle
                if ($status === 'assigned' && !$asset->activeAssignment()->exists()) {
                    AssetAssignment::create([
                        'asset_id'                 => $asset->id,
                        'user_id'                  => $user?->id,
                        'person_email'             => $email ?: null,
                        'person_name_snapshot'     => $personName ?: ($email ?: 'Personel'),
                        'department_name_snapshot' => $user?->department?->name ?? ($data['department'] ?? null),
                        'assigned_by'              => $actor->id,
                        'assigned_at'              => now(),
                        'notes'                    => 'Excel içe aktarma ile oluşturuldu (' . $fileName . ')',
                    ]);
                }
            }
        });

        $batch = AssetImportBatch::create([
            'uploaded_by'        => $actor->id,
            'file_name'          => $fileName,
            'import_target'      => 'inventory',
            'total_rows'         => count($rows),
            'created_count'      => $created,
            'updated_count'      => $updated,
            'matched_user_count' => $matchedUsers,
            'unmatched_count'    => $unmatchedUsers,
            'summary'            => [
                'created'   => $created,
                'updated'   => $updated,
                'matched'   => $matchedUsers,
                'unmatched' => $unmatchedUsers,
            ],
        ]);

        AuditService::log(
            'inventory.excel_imported',
            "Excel envanter dosyası ({$fileName}) içe aktarıldı: {$created} yeni cihaz, {$updated} güncellenen, {$matchedUsers} e-posta ile eşleşen zimmet.",
            'inventory',
            'info',
            $batch,
            null,
            $batch->summary
        );

        return $batch;
    }

    /**
     * Ham IFS JSON satırında belirtilen takma adlardan (alias) ilk eşleşen değeri bulur.
     */
    public function findValueInRow(array $row, array $aliases): ?string
    {
        $normalizedRow = [];
        foreach ($row as $k => $v) {
            $nk = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string)$k));
            $nk = preg_replace('/^(cf_|cf)/', '', $nk);
            if (!is_array($v)) {
                $normalizedRow[$nk] = trim((string)$v);
            }
        }

        foreach ($aliases as $alias) {
            $na = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string)$alias));
            $na = preg_replace('/^(cf_|cf)/', '', $na);
            if (isset($normalizedRow[$na]) && $normalizedRow[$na] !== '') {
                return $normalizedRow[$na];
            }
        }

        return null;
    }

    /**
     * IFS ERP Fonksiyonel ve Seri Nesnelerini (Envanter Cihazlarını) Şemasız İçeri Alır
     */
    public function syncAssetsFromIfs(array $items): array
    {
        $created = 0;
        $updated = 0;

        foreach ($items as $rawItem) {
            if (!is_array($rawItem) || empty($rawItem)) {
                continue;
            }

            // Normalizasyon ve Alan Çıkarımı
            $mchCode = $this->findValueInRow($rawItem, ['mchcode', 'mch_code', 'nesne_no', 'nesneno', 'ekipman_kodu', 'ekipmankodu', 'object_id', 'asset_tag']);
            $name = $this->findValueInRow($rawItem, ['mchname', 'mch_name', 'nesne_aciklamasi', 'nesneaciklamasi', 'ekipman_adi', 'ekipmanadi', 'description', 'name']);
            $supMchCode = $this->findValueInRow($rawItem, ['supmchcode', 'sup_mch_code', 'ait_oldugu_nesne_no', 'aitoldugunesnono', 'kategori_kodu', 'category_code']);
            $groupId = $this->findValueInRow($rawItem, ['groupid', 'group_id', 'nesne_grubu', 'grup']);
            $serialNo = $this->findValueInRow($rawItem, ['serialno', 'serial_no', 'seri_no', 'serino']);
            $brand = $this->findValueInRow($rawItem, ['manufacturername', 'manufacturer_name', 'marka', 'uretici', 'manufacturerno']);
            $partNo = $this->findValueInRow($rawItem, ['partno', 'part_no', 'model', 'parca_no']);
            $costCenter = $this->findValueInRow($rawItem, ['costcenter', 'cost_center', 'masraf_merkezi', 'masrafmerkezi']);
            $location = $this->findValueInRow($rawItem, ['locationid', 'location_id', 'mchloc', 'mch_loc', 'lokasyon', 'konum', 'mahal']);
            $purchPrice = $this->findValueInRow($rawItem, ['purchprice', 'purch_price', 'fiyat', 'bedel', 'tutar']);
            $purchDate = $this->findValueInRow($rawItem, ['purchdate', 'purch_date', 'satin_alma_tarihi']);
            $warrExp = $this->findValueInRow($rawItem, ['warrexp', 'warr_exp', 'garanti_bitis', 'garantibitis']);
            $operStatus = $this->findValueInRow($rawItem, ['operationalstatus', 'operational_status', 'durum', 'statu']);
            $fixedAsset = $this->findValueInRow($rawItem, ['cf_sabit_kiymet_mi', 'sabit_kiymet', 'demitbas']);
            $rented = $this->findValueInRow($rawItem, ['cf_kiralik_mi', 'kiralik', 'kiralik_mi']);

            if (empty($mchCode) && empty($name)) {
                continue;
            }

            // Kategori Eşleme (900-916 IFS Nesne No)
            $category = null;
            if ($supMchCode) {
                $category = AssetCategory::where('ifs_object_no', $supMchCode)->first();
            }

            $tag = $mchCode ?: ('IT-' . ($category?->code_prefix ?: 'OBJ') . '-' . Str::upper(Str::random(6)));

            $data = [
                'name'                => $name ?: ($mchCode ?: 'İsimsiz Cihaz'),
                'ifs_mch_code'        => $mchCode ?: null,
                'ifs_sup_mch_code'    => $supMchCode ?: null,
                'group_id'            => $groupId ?: 'IT',
                'category_id'         => $category?->id,
                'serial_number'       => $serialNo ?: null,
                'brand'               => $brand ?: null,
                'model'               => $partNo ?: null,
                'part_no'             => $partNo ?: null,
                'cost_center'         => $costCenter ?: null,
                'location'            => $location ?: null,
                'purchase_price'      => is_numeric($purchPrice) ? $purchPrice : null,
                'purchase_date'       => $purchDate ? date('Y-m-d', strtotime($purchDate)) : null,
                'warranty_expires_at' => $warrExp ? date('Y-m-d', strtotime($warrExp)) : null,
                'operational_status'  => $operStatus ?: 'InOperation',
                'is_fixed_asset'      => in_array(strtolower((string)$fixedAsset), ['true', '1', 'evet', 'e', 'yes']),
                'is_rented'           => in_array(strtolower((string)$rented), ['true', '1', 'evet', 'e', 'yes']),
                'raw_payload'         => $rawItem,
                'last_synced_at'      => now(),
            ];

            $asset = Asset::where('ifs_mch_code', $mchCode)->orWhere('asset_tag', $tag)->first();

            if ($asset) {
                $asset->update($data);
                $updated++;
            } else {
                $data['asset_tag'] = $tag;
                $data['status'] = 'in_stock';
                Asset::create($data);
                $created++;
            }
        }

        return ['created' => $created, 'updated' => $updated];
    }

    /**
     * IFS ERP IT Lisans & Sözleşmelerini Şemasız İçeri Alır
     */
    public function syncContractsFromIfs(array $items): array
    {
        $created = 0;
        $updated = 0;

        foreach ($items as $rawItem) {
            if (!is_array($rawItem) || empty($rawItem)) {
                continue;
            }

            // Normalizasyon ve Alan Çıkarımı (13 IFS Kolonu)
            $docNo = $this->findValueInRow($rawItem, ['belgeno', 'belge_no', 'sozlesme_no', 'document_no', 'contract_no']);
            $docDesc = $this->findValueInRow($rawItem, ['belgetanimi', 'belge_tanimi', 'tanim', 'aciklama', 'description', 'document_description']);
            $vendorName = $this->findValueInRow($rawItem, ['cariadi', 'cari_adi', 'tedarikci', 'firma', 'vendor_name', 'supplier_name']);
            $vendorNo = $this->findValueInRow($rawItem, ['carino', 'cari_no', 'tedarikci_kodu', 'vendor_no']);
            $companyCode = $this->findValueInRow($rawItem, ['sirket', 'şirket', 'company_code', 'company']);
            $validFrom = $this->findValueInRow($rawItem, ['gecbastar', 'gec_bas_tar', 'baslangic_tarihi', 'valid_from']);
            $validTo = $this->findValueInRow($rawItem, ['gecbittar', 'gec_bit_tar', 'bitis_tarihi', 'valid_to']);
            $amount = $this->findValueInRow($rawItem, ['tutar', 'bedel', 'amount', 'fiyat']);
            $currency = $this->findValueInRow($rawItem, ['dovizkodu', 'doviz_kodu', 'currency', 'para_birimi']);
            $docType = $this->findValueInRow($rawItem, ['belgeturu', 'belge_turu', 'document_type']);
            $licenseType = $this->findValueInRow($rawItem, ['lisansturu', 'lisans_turu', 'license_type']);
            $licenseSource = $this->findValueInRow($rawItem, ['lisanskaynagi', 'lisans_kaynagi', 'license_source']);
            $quantity = $this->findValueInRow($rawItem, ['adet', 'quantity', 'sayi', 'miktar']);

            if (empty($docNo) && empty($docDesc)) {
                continue;
            }

            $docNo = $docNo ?: ('LİS-' . Str::upper(Str::random(8)));

            $data = [
                'document_no'          => $docNo,
                'document_description' => $docDesc ?: 'Açıklamasız Belge',
                'vendor_name'          => $vendorName ?: 'Belirtilmemiş Cari',
                'vendor_no'            => $vendorNo ?: null,
                'company_code'         => $companyCode ?: '1',
                'valid_from'           => $validFrom ? date('Y-m-d', strtotime($validFrom)) : null,
                'valid_to'             => $validTo ? date('Y-m-d', strtotime($validTo)) : null,
                'amount'               => is_numeric($amount) ? $amount : null,
                'currency'             => $currency ?: 'TRY',
                'document_type'        => $docType ?: 'Sözleşme',
                'license_type'         => $licenseType ?: 'Yıllık',
                'license_source'       => $licenseSource ?: null,
                'quantity'             => is_numeric($quantity) ? (int)$quantity : 1,
                'raw_payload'          => $rawItem,
                'last_synced_at'       => now(),
            ];

            $contract = \App\Models\ItContract::where('document_no', $docNo)->first();

            if ($contract) {
                $contract->update($data);
                $updated++;
            } else {
                \App\Models\ItContract::create($data);
                $created++;
            }
        }

        return ['created' => $created, 'updated' => $updated];
    }
}
