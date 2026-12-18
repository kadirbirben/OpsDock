<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssetCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'ifs_object_no',
        'name',
        'slug',
        'code_prefix',
        'icon',
        'color',
        'spec_fields',
        'is_active',
        'display_order',
    ];

    protected function casts(): array
    {
        return [
            'spec_fields' => 'array',
            'is_active' => 'boolean',
            'display_order' => 'integer',
        ];
    }

    public function assets()
    {
        return $this->hasMany(Asset::class, 'category_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('display_order');
    }
}
