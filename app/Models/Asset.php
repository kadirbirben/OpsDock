<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'public_id',
        'asset_tag',
        'ifs_mch_code',
        'ifs_sup_mch_code',
        'group_id',
        'serial_number',
        'category_id',
        'name',
        'brand',
        'model',
        'part_no',
        'status',
        'operational_status',
        'assigned_user_id',
        'assigned_email',
        'assigned_person_name',
        'department_id',
        'location',
        'cost_center',
        'purchase_date',
        'purchase_price',
        'currency',
        'warranty_expires_at',
        'is_fixed_asset',
        'is_rented',
        'assigned_at',
        'ifs_item_code',
        'specs',
        'notes',
        'raw_payload',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date'       => 'date',
            'warranty_expires_at' => 'date',
            'assigned_at'         => 'datetime',
            'last_synced_at'      => 'datetime',
            'purchase_price'      => 'decimal:2',
            'is_fixed_asset'      => 'boolean',
            'is_rented'           => 'boolean',
            'specs'               => 'array',
            'raw_payload'         => 'array',
        ];
    }

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function category()
    {
        return $this->belongsTo(AssetCategory::class, 'category_id');
    }

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function assignments()
    {
        return $this->hasMany(AssetAssignment::class, 'asset_id')->orderByDesc('assigned_at');
    }

    public function activeAssignment()
    {
        return $this->hasOne(AssetAssignment::class, 'asset_id')
            ->whereNull('returned_at')
            ->latestOfMany('assigned_at');
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class, 'asset_id')->orderByDesc('created_at');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'assigned'  => 'Zimmetli (Kullanımda)',
            'in_stock'  => 'Depoda (Boşta)',
            'in_repair' => 'Arızalı / Serviste',
            'retired'   => 'Hurda / Kullanım Dışı',
            'lost'      => 'Kayıp / Çalıntı',
            default     => 'Bilinmiyor',
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'assigned'  => 'bg-emerald-subtle text-emerald border-emerald-subtle',
            'in_stock'  => 'bg-sky-subtle text-sky border-sky-subtle',
            'in_repair' => 'bg-amber-subtle text-amber border-amber-subtle',
            'retired'   => 'bg-slate-subtle text-slate border-slate-subtle',
            'lost'      => 'bg-rose-subtle text-rose border-rose-subtle',
            default     => 'bg-secondary-subtle text-secondary',
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'assigned'  => '#059669',
            'in_stock'  => '#0284c7',
            'in_repair' => '#d97706',
            'retired'   => '#64748b',
            'lost'      => '#dc2626',
            default     => '#64748b',
        };
    }

    public function getHolderDisplayNameAttribute(): string
    {
        if ($this->assignedUser) {
            return $this->assignedUser->full_name;
        }

        if (!empty($this->assigned_person_name)) {
            return $this->assigned_person_name;
        }

        if (!empty($this->assigned_email)) {
            return $this->assigned_email;
        }

        return '— (Zimmetsiz / Depoda)';
    }

    public function getHolderEmailDisplayAttribute(): ?string
    {
        return $this->assignedUser?->email ?? $this->assigned_email;
    }

    /**
     * Otomatik yeni envanter etiketi (Asset Tag) üretir: Örn. YS-NB-00042
     */
    public static function generateNextTag(?int $categoryId = null): string
    {
        $prefix = 'IT';
        if ($categoryId) {
            $cat = AssetCategory::find($categoryId);
            if ($cat && !empty($cat->code_prefix)) {
                $prefix = strtoupper($cat->code_prefix);
            }
        }

        $nextId = ((int) static::withTrashed()->max('id')) + 1;
        $tag = sprintf('YS-%s-%04d', $prefix, $nextId);

        while (static::withTrashed()->where('asset_tag', $tag)->exists()) {
            $nextId++;
            $tag = sprintf('YS-%s-%04d', $prefix, $nextId);
        }

        return $tag;
    }
}
