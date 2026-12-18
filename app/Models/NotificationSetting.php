<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotificationSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_key',
        'label',
        'description',
        'mail_class',
        'is_enabled',
        'sort_order',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Request döngüsü boyunca gereksiz SQL sorgularını önleyen statik önbellek
     */
    protected static ?array $cachedSettings = null;

    /**
     * Belirtilen bildirim olayının açık olup olmadığını kontrol eder.
     * Ayar bulunamazsa varsayılan olarak true döner.
     */
    public static function isEnabled(string $eventKey): bool
    {
        if (self::$cachedSettings === null) {
            try {
                self::$cachedSettings = self::pluck('is_enabled', 'event_key')->toArray();
            } catch (\Throwable $e) {
                return true; // Tablo henüz yoksa veya DB hatasında akışı kesme
            }
        }

        return self::$cachedSettings[$eventKey] ?? true;
    }

    /**
     * Önbelleği temizler
     */
    public static function clearCache(): void
    {
        self::$cachedSettings = null;
    }
}
