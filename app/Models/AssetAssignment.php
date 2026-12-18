<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssetAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'asset_id',
        'user_id',
        'person_email',
        'person_name_snapshot',
        'department_name_snapshot',
        'assigned_by',
        'assigned_at',
        'returned_at',
        'returned_to',
        'return_reason',
        'accessories',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    public function asset()
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assignedByUser()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function returnedToUser()
    {
        return $this->belongsTo(User::class, 'returned_to');
    }

    public function getReturnReasonLabelAttribute(): string
    {
        return match ($this->return_reason) {
            'normal_return' => 'Normal İade (Depoya Alındı)',
            'transfer'      => 'Başka Personele Devir',
            'faulty'        => 'Arıza / Onarım İçin Teslim Alındı',
            'resignation'   => 'İşten Ayrılış / İlişik Kesme',
            'retired'       => 'Hurdaya Ayrıldı',
            default         => 'İade Alındı',
        };
    }
}
