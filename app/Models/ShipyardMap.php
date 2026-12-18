<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShipyardMap extends Model
{
    protected $fillable = [
        'name',
        'type',
        'parent_building_item_id',
        'floor_order',
        'image_path',
        'is_default',
        'created_by',
    ];

    protected $casts = [
        'is_default'  => 'boolean',
        'floor_order' => 'integer',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(ShipyardMapItem::class, 'map_id');
    }

    public function links(): HasMany
    {
        return $this->hasMany(ShipyardMapLink::class, 'map_id');
    }

    public function parentBuilding(): BelongsTo
    {
        return $this->belongsTo(ShipyardMapItem::class, 'parent_building_item_id');
    }
}
