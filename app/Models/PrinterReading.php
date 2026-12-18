<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrinterReading extends Model
{
    use HasFactory;

    protected $fillable = [
        'printer_id',
        'counter_type',
        'period_year',
        'period_month',
        'read_date',
        'read_at',
        'value',
        'source',
        'entered_by',
        'note',
    ];

    protected $casts = [
        'period_year' => 'integer',
        'period_month' => 'integer',
        'read_date' => 'string',
        'read_at' => 'datetime',
        'value' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (PrinterReading $reading) {
            if (empty($reading->read_at)) {
                $reading->read_at = now();
            }
            $carbon = \Carbon\Carbon::parse($reading->read_at);
            if (empty($reading->read_date)) {
                $reading->read_date = $carbon->toDateString();
            } else {
                $reading->read_date = \Carbon\Carbon::parse($reading->read_date)->toDateString();
            }
            if (empty($reading->period_year)) {
                $reading->period_year = $carbon->year;
            }
            if (empty($reading->period_month)) {
                $reading->period_month = $carbon->month;
            }
        });
    }

    public function printer(): BelongsTo
    {
        return $this->belongsTo(Printer::class, 'printer_id');
    }

    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    public function isBw(): bool
    {
        return $this->counter_type === 'bw';
    }

    public function isColor(): bool
    {
        return $this->counter_type === 'color';
    }
}
