<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Printer extends Model
{
    use HasFactory;

    protected $fillable = [
        'location',
        'model_id',
        'serial_no',
        'ip_address',
        'snmp_version',
        'snmp_community',
        'has_color',
        'status',
        'monthly_rent',
        'rent_currency',
        'installed_at',
        'retired_at',
        'inventory_no',
        'notes',
    ];

    protected $casts = [
        'snmp_community' => 'encrypted',
        'has_color' => 'boolean',
        'monthly_rent' => 'decimal:2',
        'installed_at' => 'datetime',
        'retired_at' => 'datetime',
    ];

    public function model(): BelongsTo
    {
        return $this->belongsTo(PrinterModel::class, 'model_id');
    }

    public function readings(): HasMany
    {
        return $this->hasMany(PrinterReading::class, 'printer_id');
    }

    public function pollLogs(): HasMany
    {
        return $this->hasMany(PrinterPollLog::class, 'printer_id');
    }

    public function counterAdjustments(): HasMany
    {
        return $this->hasMany(PrinterCounterAdjustment::class, 'printer_id');
    }

    public function isRetired(): bool
    {
        return $this->status === 'retired';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function latestPoll(): ?PrinterPollLog
    {
        return $this->pollLogs()->latest('polled_at')->first();
    }
}
