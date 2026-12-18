<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ItContract extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'public_id',
        'document_no',
        'document_description',
        'vendor_name',
        'vendor_no',
        'company_code',
        'valid_from',
        'valid_to',
        'amount',
        'currency',
        'document_type',
        'license_type',
        'license_source',
        'quantity',
        'status',
        'notes',
        'raw_payload',
        'last_synced_at',
    ];

    protected $casts = [
        'valid_from'     => 'date',
        'valid_to'       => 'date',
        'amount'         => 'decimal:2',
        'quantity'       => 'integer',
        'raw_payload'    => 'array',
        'last_synced_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->public_id)) {
                $model->public_id = (string) Str::uuid();
            }
        });
    }

    /**
     * Kalan Gün Sayısı
     */
    public function getDaysRemainingAttribute(): ?int
    {
        if (!$this->valid_to) {
            return null;
        }

        $today = Carbon::today();
        return (int) $today->diffInDays($this->valid_to, false);
    }

    /**
     * Otomatik Durum Kontrolü (Expired / Expiring Soon / Active)
     */
    public function getCalculatedStatusAttribute(): string
    {
        if (!$this->valid_to) {
            return $this->status ?: 'active';
        }

        $days = $this->days_remaining;

        if ($days < 0) {
            return 'expired';
        } elseif ($days <= 30) {
            return 'expiring_soon';
        }

        return 'active';
    }

    /**
     * Durum Rozeti (HTML Badge)
     */
    public function getStatusBadgeAttribute(): string
    {
        $status = $this->calculated_status;
        $days = $this->days_remaining;

        switch ($status) {
            case 'expired':
                $daysAgo = abs($days);
                return '<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1"><i class="bi bi-x-circle-fill me-1"></i>Süresi Doldu (' . $daysAgo . ' gün önce)</span>';
            case 'expiring_soon':
                return '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Yenileme Yaklaştı (' . $days . ' gün kaldı)</span>';
            case 'active':
            default:
                $text = $days !== null ? $days . ' gün kaldı' : 'Süresiz / Aktif';
                return '<span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="bi bi-check-circle-fill me-1"></i>Aktif (' . $text . ')</span>';
        }
    }

    /**
     * Formatlı Tutar (Örn: 15.000,00 USD)
     */
    public function getFormattedAmountAttribute(): string
    {
        if ($this->amount === null) {
            return '-';
        }

        return number_format($this->amount, 2, ',', '.') . ' ' . ($this->currency ?: 'TRY');
    }

    public function isExpired(): bool
    {
        return $this->calculated_status === 'expired';
    }

    public function isExpiringSoon(int $days = 30): bool
    {
        return $this->calculated_status === 'expiring_soon';
    }

    public function daysUntilExpiration(): ?int
    {
        return $this->days_remaining;
    }

    /* Scopes */
    public function scopeActive($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('valid_to')->orWhere('valid_to', '>=', Carbon::today());
        });
    }

    public function scopeExpiringSoon($query, $days = 30)
    {
        return $query->whereNotNull('valid_to')
            ->where('valid_to', '>=', Carbon::today())
            ->where('valid_to', '<=', Carbon::today()->addDays($days));
    }

    public function scopeExpired($query)
    {
        return $query->whereNotNull('valid_to')
            ->where('valid_to', '<', Carbon::today());
    }
}
