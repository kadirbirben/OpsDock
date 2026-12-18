<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TicketCategory extends Model
{
    protected $fillable = [
        'module',
        'ticket_type',
        'name',
        'requires_approval',
        'approval_scope',
        'is_active',
        'display_order',
    ];

    protected $casts = [
        'requires_approval' => 'boolean',
        'is_active'         => 'boolean',
    ];

    // ─── Scopes ────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForModule($query, string $module)
    {
        return $query->where('module', $module);
    }

    public function scopeForType($query, string $type)
    {
        return $query->where('ticket_type', $type);
    }

    // ─── Helpers ────────────────────────────────────────────────

    /**
     * Belirli modül + talep türüne ait aktif kategori isimlerini döndürür.
     * ServiceModule::incidentCategories() ve serviceRequestCategories() yerine kullanılır.
     */
    public static function namesFor(string $module, string $ticketType): array
    {
        return static::active()
            ->forModule($module)
            ->forType($ticketType)
            ->orderBy('display_order')
            ->pluck('name')
            ->toArray();
    }

    /**
     * Onay gerektiren kategori isimlerini döndürür (TicketController::store() için).
     */
    public static function requiresApprovalNames(string $module, string $ticketType): array
    {
        return static::active()
            ->forModule($module)
            ->forType($ticketType)
            ->where('requires_approval', true)
            ->pluck('name')
            ->toArray();
    }
}
