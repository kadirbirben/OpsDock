<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcessedInboxMessage extends Model
{
    protected $fillable = [
        "message_id",
        "ticket_id",
        "ticket_no",
        "sender_email",
        "subject",
        "action",
        "details",
        "received_at",
        "processed_at",
    ];

    protected function casts(): array
    {
        return [
            "received_at" => "datetime",
            "processed_at" => "datetime",
        ];
    }

    public function ticket()
    {
        return $this->belongsTo(Ticket::class);
    }
}
