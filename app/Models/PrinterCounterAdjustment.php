<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrinterCounterAdjustment extends Model
{
    use HasFactory;

    protected $fillable = [
        'printer_id',
        'counter_type',
        'effective_from',
        'reason',
        'offset',
    ];

    protected $casts = [
        'effective_from' => 'datetime',
        'offset' => 'integer',
    ];

    public function printer(): BelongsTo
    {
        return $this->belongsTo(Printer::class, 'printer_id');
    }
}
