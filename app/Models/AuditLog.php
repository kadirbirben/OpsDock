<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'user_name',
        'ip_address',
        'user_agent',
        'category',
        'action',
        'severity',
        'model_type',
        'model_id',
        'description',
        'old_values',
        'new_values',
        'is_suspicious',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'is_suspicious' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Kategoriye özel rozet verisi
     */
    public function getCategoryBadgeAttribute(): array
    {
        return match ($this->category) {
            'auth' => ['label' => 'Güvenlik / Giriş', 'color' => 'primary', 'icon' => 'bi-shield-lock'],
            'ticket' => ['label' => 'Destek Talebi', 'color' => 'info', 'icon' => 'bi-ticket-perforated'],
            'user' => ['label' => 'Kullanıcı & Yetki', 'color' => 'success', 'icon' => 'bi-people'],
            'department' => ['label' => 'Departman', 'color' => 'secondary', 'icon' => 'bi-diagram-3'],
            'ldap' => ['label' => 'Active Directory', 'color' => 'dark', 'icon' => 'bi-hdd-network'],
            'mail' => ['label' => 'E-Posta İletimi', 'color' => 'warning', 'icon' => 'bi-envelope'],
            'system' => ['label' => 'Sistem Ayarları', 'color' => 'secondary', 'icon' => 'bi-gear'],
            default => ['label' => strtoupper($this->category), 'color' => 'secondary', 'icon' => 'bi-activity'],
        };
    }

    /**
     * Kategoriye özel HTML rozeti
     */
    public function getCategoryBadgeHtmlAttribute(): string
    {
        $badge = $this->category_badge;
        return "<span class=\"badge bg-{$badge['color']}-subtle text-{$badge['color']} border border-{$badge['color']}-subtle\"><i class=\"bi {$badge['icon']} me-1\"></i>{$badge['label']}</span>";
    }

    /**
     * Kritiklik seviyesine özel stil
     */
    public function getSeverityBadgeAttribute(): array
    {
        return match ($this->severity) {
            'critical' => ['label' => 'KRİTİK', 'class' => 'bg-danger text-white border-0'],
            'danger' => ['label' => 'TEHLİKE', 'class' => 'bg-danger-subtle text-danger border border-danger-subtle'],
            'warning' => ['label' => 'UYARI', 'class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'],
            default => ['label' => 'BİLGİ', 'class' => 'bg-info-subtle text-info border border-info-subtle'],
        };
    }

    /**
     * Kritiklik seviyesine özel HTML rozeti
     */
    public function getSeverityBadgeHtmlAttribute(): string
    {
        $badge = $this->severity_badge;
        return "<span class=\"badge {$badge['class']}\">{$badge['label']}</span>";
    }
}
