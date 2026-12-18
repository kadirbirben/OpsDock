<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShipyardMapItem extends Model
{
    protected $fillable = [
        'map_id',
        'type',
        'name',
        'code',
        'x_percent',
        'y_percent',
        'fov_angle',
        'fov_spread',
        'fov_range',
        'fov_color',
        'parent_item_id',
        'ip_address',
        'mac_address',
        'model_info',
        'port_info',
        'zabbix_host_id',
        'zabbix_host_name',
        'zabbix_status',
        'zabbix_last_checked_at',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'x_percent'              => 'float',
        'y_percent'              => 'float',
        'fov_angle'              => 'float',
        'fov_spread'             => 'float',
        'fov_range'              => 'float',
        'zabbix_last_checked_at' => 'datetime',
    ];

    public function map(): BelongsTo
    {
        return $this->belongsTo(ShipyardMap::class, 'map_id');
    }

    public function parentItem(): BelongsTo
    {
        return $this->belongsTo(ShipyardMapItem::class, 'parent_item_id');
    }

    public function childItems(): HasMany
    {
        return $this->hasMany(ShipyardMapItem::class, 'parent_item_id');
    }

    public function floorMaps(): HasMany
    {
        return $this->hasMany(ShipyardMap::class, 'parent_building_item_id')
            ->orderBy('floor_order')
            ->orderBy('id');
    }
}
