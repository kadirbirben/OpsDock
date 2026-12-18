<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrinterPollLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'printer_id',
        'polled_at',
        'success',
        'error_message',
        'duration_ms',
    ];

    protected $casts = [
        'polled_at' => 'datetime',
        'success' => 'boolean',
        'duration_ms' => 'integer',
    ];

    public function printer(): BelongsTo
    {
        return $this->belongsTo(Printer::class, 'printer_id');
    }
}
