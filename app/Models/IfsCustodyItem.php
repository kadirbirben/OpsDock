<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IfsCustodyItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'ifs_external_id',
        'zimmet_no',
        'aciklama',
        'taseron',
        'taseron_adi',
        'ifs_person_id',
        'email',
        'employee_name',
        'matched_user_id',
        'department_name',
        'item_code',
        'item_name',
        'category_name',
        'serial_no',
        'quantity',
        'unit',
        'teslim_eden',
        'teslim_eden_adi',
        'teslim_alan',
        'teslim_alan_adi',
        'onaylayan',
        'onaylayan_adi',
        'assigned_date',
        'iade_eden',
        'iade_eden_kisi',
        'iade_alan',
        'iade_alan_kisi',
        'proje_no',
        'proje_adi',
        'return_date',
        'status',
        'statu_text',
        'notes',
        'raw_payload',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'assigned_date' => 'date',
            'return_date' => 'date',
            'raw_payload' => 'array',
            'last_synced_at' => 'datetime',
        ];
    }

    public function matchedUser()
    {
        return $this->belongsTo(User::class, 'matched_user_id');
    }

    public function getHolderDisplayNameAttribute(): string
    {
        if ($this->matchedUser) {
            return $this->matchedUser->full_name;
        }

        return $this->employee_name ?: ($this->teslim_alan_adi ?: ($this->email ?: 'Bilinmeyen Personel'));
    }
}
