<?php

namespace App\Models;

use App\Enums\MovementSource;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\CaseMovementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A timeline entry for a case ("andamento"). Manual today; Fase 9 adds
 * entries pulled automatically from the court API, deduped by external_id.
 */
class CaseMovement extends Model
{
    /** @use HasFactory<CaseMovementFactory> */
    use Auditable, BelongsToWorkspace, HasFactory;

    protected $fillable = [
        'legal_case_id',
        'occurred_on',
        'title',
        'description',
        'source',
        'external_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'occurred_on' => 'date',
            'source' => MovementSource::class,
        ];
    }

    public function legalCase(): BelongsTo
    {
        return $this->belongsTo(LegalCase::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
