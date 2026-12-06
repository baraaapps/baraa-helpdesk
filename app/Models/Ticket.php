<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    use HasFactory;

    public const STATUSES = ['open', 'in_progress', 'waiting', 'on_hold', 'resolved', 'closed'];

    public const PRIORITIES = ['low', 'normal', 'high', 'urgent'];

    public const OPEN_STATUSES = ['open', 'in_progress', 'waiting', 'on_hold'];

    /** خريطة الانتقالات المسموحة بين الحالات. */
    public const TRANSITIONS = [
        'open' => ['in_progress', 'waiting', 'on_hold', 'resolved'],
        'in_progress' => ['waiting', 'on_hold', 'resolved'],
        'waiting' => ['in_progress', 'resolved'],
        'on_hold' => ['in_progress', 'resolved'],
        'resolved' => ['closed', 'open'],
        'closed' => ['open'],
    ];

    public const STATUS_LABELS = [
        'open' => 'مفتوحة',
        'in_progress' => 'قيد المعالجة',
        'waiting' => 'بانتظار العميل',
        'on_hold' => 'معلّقة',
        'resolved' => 'تم حلّها',
        'closed' => 'مغلقة',
    ];

    public const PRIORITY_LABELS = [
        'low' => 'منخفضة',
        'normal' => 'عادية',
        'high' => 'عالية',
        'urgent' => 'عاجلة',
    ];

    protected $fillable = [
        'number', 'customer_id', 'agent_id', 'department_id', 'category_id',
        'subject', 'priority', 'status', 'source',
        'first_response_at', 'resolved_at', 'closed_at',
        'first_response_due_at', 'resolution_due_at',
        'sla_first_response_breached', 'sla_resolution_breached',
        'csat_rating', 'csat_comment',
    ];

    protected function casts(): array
    {
        return [
            'first_response_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'first_response_due_at' => 'datetime',
            'resolution_due_at' => 'datetime',
            'sla_first_response_breached' => 'boolean',
            'sla_resolution_breached' => 'boolean',
            'csat_rating' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(TicketReply::class)->orderBy('created_at');
    }

    /** الردود العامة الظاهرة للعميل. */
    public function publicReplies(): HasMany
    {
        return $this->hasMany(TicketReply::class)->where('is_internal', false)->orderBy('created_at');
    }

    /** الملاحظات الداخلية (للوكلاء فقط — لا تظهر للعميل أبداً). */
    public function internalNotes(): HasMany
    {
        return $this->hasMany(TicketReply::class)->where('is_internal', true)->orderBy('created_at');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    /** التذاكر غير المنتهية (مفتوحة/قيد المعالجة/بانتظار العميل/معلّقة). */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', self::OPEN_STATUSES);
    }

    /** التذاكر المتأخرة عن موعد الاستجابة أو الحل ولم تُحلّ بعد. */
    public function scopeOverdue(Builder $query): Builder
    {
        return $query->whereNotIn('status', ['resolved', 'closed'])
            ->where(function (Builder $q) {
                $q->where('first_response_due_at', '<', now())
                    ->orWhere('resolution_due_at', '<', now());
            });
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function priorityLabel(): string
    {
        return self::PRIORITY_LABELS[$this->priority] ?? $this->priority;
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    public function isOverdue(): bool
    {
        if (! $this->isOpen()) {
            return false;
        }

        return ($this->first_response_due_at && $this->first_response_due_at->isPast())
            || ($this->resolution_due_at && $this->resolution_due_at->isPast());
    }
}
