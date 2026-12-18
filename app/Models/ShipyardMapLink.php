<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipyardMapLink extends Model
{
    protected $fillable = [
        'map_id',
        'from_item_id',
        'to_item_id',
        'link_type',
        'label',
        'color',
    ];

    public function map(): BelongsTo
    {
        return $this->belongsTo(ShipyardMap::class, 'map_id');
    }

    public function fromItem(): BelongsTo
    {
        return $this->belongsTo(ShipyardMapItem::class, 'from_item_id');
    }

    public function toItem(): BelongsTo
    {
        return $this->belongsTo(ShipyardMapItem::class, 'to_item_id');
    }
}
