<?php

namespace App\Models;

use App\Enums\CaseArea;
use App\Enums\CasePhase;
use App\Enums\CaseStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\Concerns\HasPublicUuid;
use App\ValueObjects\Cnj;
use Database\Factories\LegalCaseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A legal case (litigious or consultive). May start pré-processual (no CNJ
 * number yet) and gain one later without losing its history.
 */
class LegalCase extends Model
{
    /** @use HasFactory<LegalCaseFactory> */
    use Auditable, BelongsToWorkspace, HasFactory, HasPublicUuid, SoftDeletes;

    protected $fillable = [
        'title',
        'cnj_number',
        'status',
        'phase',
        'area',
        'area_detail',
        'court',
        'claim_amount_cents',
        'responsible_id',
        'client_id',
        'description',
        'monitoring_enabled',
    ];

    protected function casts(): array
    {
        return [
            'status' => CaseStatus::class,
            'phase' => CasePhase::class,
            'area' => CaseArea::class,
            'monitoring_enabled' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'client_id');
    }

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(TeamMember::class, 'responsible_id');
    }

    public function parties(): HasMany
    {
        return $this->hasMany(CaseParty::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(CaseMovement::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(CalendarEvent::class);
    }

    /**
     * The single most urgent PENDING deadline of this case: the earliest
     * fatal deadline or hearing not yet fulfilled. Eager-load it with
     * `with('nextDeadline')` so the case list stays free of N+1 queries.
     * An overdue, uncompleted deadline has the smallest starts_at, so it is
     * correctly the one surfaced — exactly the item that must scream red.
     */
    public function nextDeadline(): HasOne
    {
        return $this->hasOne(CalendarEvent::class)->ofMany(
            ['starts_at' => 'min'],
            fn (Builder $query) => $query->deadlineType()->pending()
        );
    }

    /**
     * The validated CNJ number, or null when the case is pré-processual.
     */
    public function cnj(): ?Cnj
    {
        return Cnj::tryFrom($this->cnj_number);
    }

    public function cnjFormatted(): ?string
    {
        return $this->cnj()?->formatted();
    }

    /**
     * Free-text search over title and CNJ number. Digits are stripped from
     * the term so a partial, unformatted CNJ still matches.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        $like = '%'.trim($term).'%';
        $digits = preg_replace('/\D/', '', $term) ?? '';

        return $query->where(function (Builder $query) use ($like, $digits) {
            $query->where('title', 'like', $like);

            if ($digits !== '') {
                $query->orWhere('cnj_number', 'like', '%'.$digits.'%');
            }
        });
    }

    /**
     * @param  array{status?: string, area?: string, phase?: string, responsible_id?: int}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['area'] ?? null, fn (Builder $q, string $area) => $q->where('area', $area))
            ->when($filters['phase'] ?? null, fn (Builder $q, string $phase) => $q->where('phase', $phase))
            ->when($filters['responsible_id'] ?? null, fn (Builder $q, int $id) => $q->where('responsible_id', $id));
    }
}
