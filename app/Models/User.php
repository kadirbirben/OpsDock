<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasUuids, SoftDeletes, HasRoles;

    protected $fillable = [
        'public_id',
        'department_id',
        'manager_id',
        'name',
        'surname',
        'username',
        'ifs_person_id',
        'employee_no',
        'email',
        'is_custom_email',
        'phone',
        'password',
        'title',
        'status',
        'can_handle_tickets',
        'is_ldap_user',
        'dn',
        'objectguid',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'status' => 'boolean',
            'can_handle_tickets' => 'boolean',
            'is_custom_email' => 'boolean',
            'is_ldap_user' => 'boolean',
        ];
    }

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    protected static function booted(): void
    {
        static::saving(function ($user) {
            if ($user->manager_id && (int)$user->manager_id === (int)$user->id) {
                $user->manager_id = null;
            }
        });

        static::saved(function ($user) {
            if (!empty($user->email)) {
                $cleanEmail = strtolower(trim($user->email));
                try {
                    Asset::whereNull('assigned_user_id')
                        ->whereRaw('LOWER(assigned_email) = ?', [$cleanEmail])
                        ->update(['assigned_user_id' => $user->id]);

                    IfsCustodyItem::whereNull('matched_user_id')
                        ->whereRaw('LOWER(email) = ?', [$cleanEmail])
                        ->update(['matched_user_id' => $user->id]);
                } catch (\Throwable $e) {
                    // Tablo henüz migrate edilmemişse sessizce geç
                }
            }
        });
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    /**
     * Kullanıcının onay yöneticisini dinamik olarak döndürür:
     * 1. Öncelik: Sistem üzerinden veya AD'den kullanıcıya doğrudan atanan manager_id
     * 2. Öncelik: Kullanıcının bağlı olduğu departmanın sistemde atanan yöneticisi (department.manager_id)
     */
    public function getEffectiveManagerAttribute(): ?User
    {
        // Kural: Şefler ve Departman Yöneticileri doğrudan yetkilidir, kendileri için onay süreci işletilmez!
        if ($this->isManager()) {
            return null;
        }

        if ($this->manager_id && $this->manager_id !== $this->id) {
            $directManager = $this->relationLoaded('manager') ? $this->manager : User::find($this->manager_id);
            if ($directManager && $directManager->id !== $this->id) {
                return $directManager;
            }
        }

        if ($this->department_id) {
            $dept = $this->relationLoaded('department') ? $this->department : Department::find($this->department_id);
            if ($dept && $dept->manager_id && $dept->manager_id !== $this->id) {
                return $dept->relationLoaded('manager') ? $dept->manager : User::find($dept->manager_id);
            }
        }

        return null;
    }

    public function directReports()
    {
        return $this->hasMany(User::class, 'manager_id');
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class, 'requester_id');
    }

    public function assignedAssets()
    {
        return $this->hasMany(Asset::class, 'assigned_user_id')->where('status', 'assigned');
    }

    public function allAssets()
    {
        return $this->hasMany(Asset::class, 'assigned_user_id');
    }

    public function assetAssignments()
    {
        return $this->hasMany(AssetAssignment::class, 'user_id')->orderByDesc('assigned_at');
    }

    public function ifsCustodyItems()
    {
        return $this->hasMany(IfsCustodyItem::class, 'matched_user_id')->where('status', 'active');
    }

    /**
     * Kullanıcının üzerindeki gerçek tekil (deduplicated) zimmet sayısı.
     * BT Envanter ve IFS ERP çift sayımlarını önler.
     */
    public function getUniqueCustodyCountAttribute(): int
    {
        if (isset($this->attributes['unique_custody_count'])) {
            return (int)$this->attributes['unique_custody_count'];
        }

        $itAssets = $this->relationLoaded('assignedAssets') ? $this->assignedAssets : $this->assignedAssets()->get();
        $ifsItems = $this->relationLoaded('ifsCustodyItems') ? $this->ifsCustodyItems : $this->ifsCustodyItems()->get();

        $itCodes = $itAssets->pluck('asset_tag')
            ->merge($itAssets->pluck('ifs_mch_code'))
            ->map(fn($v) => strtoupper(trim((string)$v)))
            ->filter()
            ->unique()
            ->toArray();

        $otherIfsCount = $ifsItems->reject(function ($item) use ($itCodes) {
            return in_array(strtoupper(trim((string)$item->item_code)), $itCodes);
        })->count();

        return $itAssets->count() + $otherIfsCount;
    }

    /**
     * BT Envanteri ile eşleşmeyen harici / ek IFS zimmet kalemleri
     */
    public function getOtherIfsItemsAttribute()
    {
        $itAssets = $this->relationLoaded('assignedAssets') ? $this->assignedAssets : $this->assignedAssets()->get();
        $ifsItems = $this->relationLoaded('ifsCustodyItems') ? $this->ifsCustodyItems : $this->ifsCustodyItems()->get();

        $itCodes = $itAssets->pluck('asset_tag')
            ->merge($itAssets->pluck('ifs_mch_code'))
            ->map(fn($v) => strtoupper(trim((string)$v)))
            ->filter()
            ->unique()
            ->toArray();

        return $ifsItems->reject(function ($item) use ($itCodes) {
            return in_array(strtoupper(trim((string)$item->item_code)), $itCodes);
        });
    }

    public function canManageInventory(): bool
    {
        return $this->isSuperAdmin() || $this->isItManager() || $this->isItStaff();
    }

    /**
     * 🌐 IFS ERP Entegrasyon & API Yönetim Yetkisi (Yalnızca Sistem Yöneticisi)
     */
    public function canManageIfsIntegration(): bool
    {
        return $this->isSuperAdmin();
    }

    /**
     * 📋 Genel Zimmet Listesini İnceleme Yetkisi (BT + ERP Ekibi)
     */
    public function canViewCustody(): bool
    {
        return $this->canManageInventory() || $this->canManageIfsIntegration();
    }

    public function canViewPrinters(): bool
    {
        if ($this->isSuperAdmin() || $this->isItManager() || $this->isItStaff()) {
            return true;
        }
        try {
            return $this->hasPermissionTo('printer.view');
        } catch (\Throwable) {
            return false;
        }
    }

    public function canManagePrinters(): bool
    {
        if ($this->isSuperAdmin() || $this->isItManager() || $this->isItStaff()) {
            return true;
        }
        try {
            return $this->hasPermissionTo('printer.manage');
        } catch (\Throwable) {
            return false;
        }
    }

    public function canWritePrinterReadings(): bool
    {
        if ($this->isSuperAdmin() || $this->isItManager() || $this->isItStaff()) {
            return true;
        }
        try {
            return $this->hasPermissionTo('printer.reading.write');
        } catch (\Throwable) {
            return false;
        }
    }

    public function canExportPrinterReports(): bool
    {
        if ($this->isSuperAdmin() || $this->isItManager() || $this->isItStaff()) {
            return true;
        }
        try {
            return $this->hasPermissionTo('printer.report.export');
        } catch (\Throwable) {
            return false;
        }
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->name} {$this->surname}");
    }

    public function getDepartmentNameAttribute(): ?string
    {
        return $this->department?->name;
    }

    /**
     * 👑 Super Admin Kontrolü (Yalnızca resmi super_admin rolü)
     */
    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    /**
     * 💼 IT Manager / BT Yöneticisi Kontrolü
     */
    public function isItManager(): bool
    {
        return $this->hasRole('it_manager') 
            || $this->isSuperAdmin();
    }

    /**
     * 🎯 Personelin Destek Taleplerini Karşılama Yetkisi (Resolver Durumu)
     * False ise personel hiçbir modülün operasyonel uzman havuzunda yer almaz.
     */
    public function canHandleTickets(): bool
    {
        return (bool) ($this->can_handle_tickets ?? true);
    }

    /**
     * 🛠️ IT Specialist / BT Personeli Kontrolü (Rol veya Active Directory: OU=IT Önceliği)
     */
    public function isItStaff(): bool
    {
        if (!$this->canHandleTickets()) {
            return false;
        }

        if ($this->hasAnyRole(['super_admin', 'it_manager', 'it_specialist'])) {
            return true;
        }

        // 🛡️ Active Directory DN (OU=IT) Öncelikli Kuralı
        if (!empty($this->dn)) {
            $normDn = strtolower($this->dn);
            if (str_contains($normDn, 'ou=it,')) {
                return true;
            }
        }

        return false;
    }

    /**
     * 📊 ERP Specialist / ERP & Yazılım Ekibi Kontrolü (Rol veya Active Directory: ou=erp Önceliği)
     */
    public function isErpStaff(): bool
    {
        if (!$this->canHandleTickets()) {
            return false;
        }

        if ($this->hasAnyRole(['erp_manager', 'erp_specialist'])) {
            return true;
        }

        // 🛡️ Active Directory DN (ou=erp) Öncelikli Kuralı
        if (!empty($this->dn)) {
            $normDn = strtolower($this->dn);
            if (str_contains($normDn, 'ou=erp')) {
                return true;
            }
        }

        return false;
    }

    /**
     * 🏢 Administrative Staff / İdari İşler Ekibi Kontrolü (Rol veya Active Directory: ou=administrative Önceliği)
     */
    public function isAdminAffairsStaff(): bool
    {
        if (!$this->canHandleTickets()) {
            return false;
        }

        if ($this->hasAnyRole(['administrative_manager', 'administrative_specialist'])) {
            return true;
        }

        // 🛡️ Active Directory DN (ou=administrative) Öncelikli Kuralı
        if (!empty($this->dn)) {
            $normDn = strtolower($this->dn);
            if (str_contains($normDn, 'ou=administrative')) {
                return true;
            }
        }

        return false;
    }

    /**
     * 🏢 Kullanıcının talep karşılayan 3 ana servis departmanından birine ait olup olmadığını belirler.
     * (Spatie Rolleri veya Active Directory OU Önceliği)
     */
    public function getServiceModule(): ?string
    {
        if ($this->hasAnyRole(['it_specialist', 'it_manager', 'super_admin'])) {
            return 'it';
        }
        if ($this->hasAnyRole(['erp_specialist', 'erp_manager'])) {
            return 'erp';
        }
        if ($this->hasAnyRole(['administrative_specialist', 'administrative_manager'])) {
            return 'administrative';
        }

        // Active Directory OU Önceliği
        if (!empty($this->dn)) {
            $normDn = strtolower($this->dn);
            if (str_contains($normDn, 'ou=it,')) {
                return 'it';
            }
            if (str_contains($normDn, 'ou=erp')) {
                return 'erp';
            }
            if (str_contains($normDn, 'ou=administrative')) {
                return 'administrative';
            }
        }

        return null;
    }

    /**
     * Kullanıcı talep çözücü bir servis departmanına (BT, ERP, İdari İşler) mensup mu?
     */
    public function isInServiceDepartment(): bool
    {
        return $this->getServiceModule() !== null;
    }

    /**
     * 🔐 Kullanıcının Belirli Bir Modülü Yönetme / Havuz Yetkisi
     */
    public function canManageModule(\App\Enums\ServiceModule|string|null $module): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $modValue = $module instanceof \App\Enums\ServiceModule ? $module->value : ($module ?? 'it');

        return match ($modValue) {
            'it' => $this->isItStaff(),
            'erp' => $this->isErpStaff(),
            'administrative' => $this->isAdminAffairsStaff(),
            default => false,
        };
    }

    /**
     * 👔 Birim Yöneticisi Kontrolü
     */
    public function isManager(): bool
    {
        return $this->hasRole('department_manager')
            || Department::where('manager_id', $this->id)->exists()
            || User::where('manager_id', $this->id)->where('id', '!=', $this->id)->exists();
    }

    /**
     * Yöneticinin sorumlu olduğu tüm departman ID'leri
     */
    public function getManagedDepartmentIds(): array
    {
        return Department::where('manager_id', $this->id)
            ->pluck('id')
            ->push($this->department_id)
            ->filter()
            ->unique()
            ->values()
            ->toArray();
    }

    /**
     * Yöneticiye doğrudan veya departman üzerinden bağlı personel ID'leri
     */
    public function getSubordinateUserIds(): array
    {
        $deptIds = $this->getManagedDepartmentIds();

        return User::where('manager_id', $this->id)
            ->when(!empty($deptIds), fn ($q) => $q->orWhereIn('department_id', $deptIds))
            ->pluck('id')
            ->push($this->id)
            ->filter()
            ->unique()
            ->values()
            ->toArray();
    }

    /**
     * 🛡️ Kullanıcının belirli bir bileti görüntüleme / yorum yazma yetkisi var mı?
     */
    public function canViewTicket(Ticket $ticket): bool
    {
        if ($this->isSuperAdmin() || $this->canManageModule($ticket->module)) {
            return true;
        }

        if ($ticket->requester_id === $this->id || $ticket->assigned_to === $this->id) {
            return true;
        }

        if ($this->isManager()) {
            $managedDepts = $this->getManagedDepartmentIds();
            $subordinates = $this->getSubordinateUserIds();

            if (
                in_array($ticket->department_id, $managedDepts, true) ||
                in_array($ticket->target_department_id, $managedDepts, true) ||
                in_array($ticket->requester_id, $subordinates, true) ||
                $ticket->approved_by === $this->id ||
                $ticket->target_approved_by === $this->id
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * 🛡️ Kullanıcının onay bekleyen (waiting_manager) bir bileti mevcut aşamasında onaylama/reddetme yetkisi var mı?
     */
    public function canApproveTicket(Ticket $ticket): bool
    {
        if ($ticket->status !== 'waiting_manager') {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        if (!$this->isManager()) {
            return false;
        }

        $managedDepts = $this->getManagedDepartmentIds();
        $subordinates = $this->getSubordinateUserIds();

        // 2. Aşama (Çapraz Departman Hedef Birim Onayı): Sadece hedef departmanın yöneticisi onaylayabilir
        if ((int) $ticket->approval_stage === 2) {
            return $ticket->target_department_id && in_array($ticket->target_department_id, $managedDepts, true);
        }

        // 1. Aşama (Talep Edenin Birim Yöneticisi Onayı): Talep edenin kendi departman yöneticisi veya doğrudan amiri onaylayabilir
        return in_array($ticket->department_id, $managedDepts, true)
            || in_array($ticket->requester_id, $subordinates, true);
    }

    /**
     * 👤 Standart Personel Kontrolü
     */
    public function isStandardUser(): bool
    {
        return !$this->isItStaff() && !$this->isErpStaff() && !$this->isAdminAffairsStaff() && !$this->isSuperAdmin();
    }

    /**
     * UI için Rol Başlığı Metni
     */
    public function getRoleBadgeAttribute(): string
    {
        if ($this->isSuperAdmin()) {
            return 'Sistem Yöneticisi';
        }
        if ($this->hasRole('it_manager')) {
            return 'BT Yöneticisi';
        }
        if ($this->hasRole('erp_manager')) {
            return 'ERP Yöneticisi';
        }
        if ($this->hasRole('administrative_manager')) {
            return 'İdari İşler Müdürü';
        }
        if ($this->isItStaff()) {
            return 'BT Uzmanı';
        }
        if ($this->isErpStaff()) {
            return 'ERP Uzmanı';
        }
        if ($this->isAdminAffairsStaff()) {
            return 'İdari İşler';
        }
        if ($this->isManager()) {
            return 'Birim Yöneticisi';
        }
        return 'Personel';
    }
}
