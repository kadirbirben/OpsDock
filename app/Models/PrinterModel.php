<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PrinterModel extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'manufacturer',
        'oid_total_bw',
        'oid_total_color',
        'oid_serial',
    ];

    public function printers(): HasMany
    {
        return $this->hasMany(Printer::class, 'model_id');
    }
}
