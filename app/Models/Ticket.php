<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Enums\TicketStatus;
use App\Enums\ServiceModule;

class Ticket extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'public_id',
        'ticket_no',
        'module',
        'ticket_type',
        'requester_id',
        'department_id',
        'target_department_id',
        'asset_id',
        'assigned_to',
        'category',
        'subject',
        'description',
        'priority',
        'status',
        'approval_status',
        'approval_stage',
        'approval_token',
        'approved_by',
        'approval_note',
        'approved_at',
        'target_approval_token',
        'target_approved_by',
        'target_approval_note',
        'target_approved_at',
        'due_at',
        'solved_at',
        'closed_at',
        'resolution_summary',
        'satisfaction_rating',
        'satisfaction_comment',
    ];

    public function isIncident(): bool
    {
        return ($this->ticket_type ?? 'incident') === 'incident';
    }

    public function isServiceRequest(): bool
    {
        return ($this->ticket_type ?? 'incident') === 'service_request';
    }

    public function getModuleEnumAttribute(): ServiceModule
    {
        return ServiceModule::fromSafe($this->module);
    }

    public function getModuleNameAttribute(): string
    {
        return $this->module_enum->label();
    }

    public function scopeForModule($query, $module)
    {
        if ($module instanceof ServiceModule) {
            $module = $module->value;
        }
        if (!empty($module)) {
            return $query->where('module', $module);
        }
        return $query;
    }

    public function transferToModule(ServiceModule|string $newModule, User $actor, ?string $reason = null): bool
    {
        $targetModule = $newModule instanceof ServiceModule ? $newModule->value : $newModule;
        $oldModule = $this->module;
        $oldModuleName = $this->module_enum->label();
        $newModuleEnum = ServiceModule::fromSafe($targetModule);
        $newModuleName = $newModuleEnum->label();

        $oldStatus = $this->status;
        $this->module = $targetModule;
        $this->assigned_to = null; // Havuz değiştiği için atamayı sıfırla
        if (in_array($this->status, ['assigned', 'in_progress'], true)) {
            $this->status = 'new'; // Yeni modülün atanmamış havuzuna düşmesi için 'new' durumuna çek
        }
        $this->save();

        // Sistem loguna ve talebe transfer yorumu ekle
        $commentText = "🔄 Bu talep {$actor->full_name} tarafından [{$oldModuleName}] masasından [{$newModuleName}] masasına transfer edildi.";
        if (!empty($reason)) {
            $commentText .= " Gerekçe: " . $reason;
        }

        $this->comments()->create([
            'user_id' => $actor->id,
            'comment' => $commentText,
            'type' => 'status_change',
            'is_internal' => false,
        ]);

        \App\Services\AuditService::logTicket(
            $this,
            'ticket.transferred',
            "{$this->ticket_no} numaralı talep [{$oldModuleName}] masasından [{$newModuleName}] masasına transfer edildi.",
            ['module' => $oldModule, 'status' => $oldStatus],
            ['module' => $targetModule, 'status' => $this->status]
        );

        return true;
    }

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'target_approved_at' => 'datetime',
            'due_at' => 'datetime',
            'solved_at' => 'datetime',
            'closed_at' => 'datetime',
            'approval_stage' => 'integer',
        ];
    }

    public function getStatusEnumAttribute(): ?TicketStatus
    {
        return TicketStatus::tryFrom($this->status);
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->status_enum?->label() ?? $this->status;
    }

    public function getStatusShortLabelAttribute(): string
    {
        return $this->status_enum?->shortLabel() ?? $this->status;
    }

    public function getStatusBadgeColorAttribute(): string
    {
        return $this->status_enum?->badgeColor() ?? '#0284c7';
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return $this->status_enum?->badgeClass() ?? 'bg-secondary';
    }

    public function getStatusDotClassAttribute(): string
    {
        return $this->status_enum?->dotClass() ?? 'dot-new';
    }

    public function getIsClosedAttribute(): bool
    {
        return $this->status_enum?->isClosed() ?? in_array($this->status, ['solved', 'closed', 'cancelled']);
    }

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function targetDepartment()
    {
        return $this->belongsTo(Department::class, 'target_department_id');
    }

    public function asset()
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function targetApprover()
    {
        return $this->belongsTo(User::class, 'target_approved_by');
    }

    public function comments()
    {
        return $this->hasMany(TicketComment::class)->orderBy('created_at', 'asc');
    }

    public function attachments()
    {
        return $this->hasMany(TicketAttachment::class)->orderBy('created_at', 'asc');
    }
}
