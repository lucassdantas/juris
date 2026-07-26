<?php

namespace App\Models;

use App\Enums\CalendarEventType;
use App\Enums\DeadlineState;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\Concerns\HasPublicUuid;
use App\Support\Deadlines\DeadlineStatusCalculator;
use Carbon\CarbonInterface;
use Database\Factories\CalendarEventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An entry in the agenda: a fatal deadline, a hearing, a meeting or a reminder,
 * optionally tied to a case. The semáforo state (danger/warning/ok) is derived
 * at runtime from starts_at + completed_at — never stored (see DeadlineStatusCalculator).
 */
class CalendarEvent extends Model
{
    /** @use HasFactory<CalendarEventFactory> */
    use Auditable, BelongsToWorkspace, HasFactory, HasPublicUuid;

    protected $fillable = [
        'legal_case_id',
        'type',
        'title',
        'location',
        'notes',
        'starts_at',
        'ends_at',
        'completed_at',
        'assigned_to',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => CalendarEventType::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
        ];
    }

    public function legalCase(): BelongsTo
    {
        return $this->belongsTo(LegalCase::class);
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(TeamMember::class, 'assigned_to');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    public function countsAsDeadline(): bool
    {
        return $this->type->countsAsDeadline();
    }

    /**
     * The semáforo state for this event, or null when it is not a deadline type
     * or is already fulfilled.
     */
    public function deadlineState(?CarbonInterface $now = null): ?DeadlineState
    {
        if (! $this->countsAsDeadline()) {
            return null;
        }

        return DeadlineStatusCalculator::stateFor($this->starts_at, $this->completed_at, $now ?? now());
    }

    /** Only the two unmissable types color a case (fatal deadline, hearing). */
    public function scopeDeadlineType(Builder $query): Builder
    {
        return $query->whereIn('type', [
            CalendarEventType::FatalDeadline->value,
            CalendarEventType::Hearing->value,
        ]);
    }

    /** Not yet fulfilled. */
    public function scopePending(Builder $query): Builder
    {
        return $query->whereNull('completed_at');
    }

    /** Events whose start falls within [$from, $to] — used by the weekly agenda. */
    public function scopeBetween(Builder $query, CarbonInterface $from, CarbonInterface $to): Builder
    {
        return $query->whereBetween('starts_at', [$from, $to]);
    }
}
