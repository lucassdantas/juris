<?php

namespace App\Models;

use App\Enums\HolidayScope;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\Concerns\HasPublicUuid;
use Carbon\CarbonImmutable;
use Database\Factories\HolidayFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A non-working day the workspace itself declared: a state or municipal
 * holiday, or a day the local court suspended business by portaria.
 *
 * National holidays are NOT stored here — they are computed (NationalHolidays).
 * These rows are what no algorithm and no public API can know for a given
 * office, which is exactly why the lawyer has to be able to type them in.
 *
 * Changing one of these MOVES DEADLINE DATES, so writes are audited and
 * restricted to admin/lawyer by HolidayPolicy.
 */
class Holiday extends Model
{
    /** @use HasFactory<HolidayFactory> */
    use Auditable, BelongsToWorkspace, HasFactory, HasPublicUuid;

    protected $fillable = [
        'date',
        'name',
        'scope',
        'recurs_annually',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'scope' => HolidayScope::class,
            'recurs_annually' => 'boolean',
        ];
    }

    /**
     * Stored as a bare 'Y-m-d' string, deliberately NOT as an Eloquent date
     * cast. The date cast writes "2026-08-12 00:00:00", which Postgres silently
     * truncates into its DATE column while SQLite keeps verbatim — so the same
     * `unique` validation and the same BETWEEN would behave differently on the
     * two engines (portability rule of CLAUDE.md). A day has no time of day
     * here; keeping the string canonical makes both engines agree.
     */
    protected function date(): Attribute
    {
        return Attribute::make(
            get: fn (string $value) => CarbonImmutable::parse($value)->startOfDay(),
            set: fn (mixed $value) => CarbonImmutable::parse($value)->toDateString(),
        );
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The date this holiday occupies in $year: its own date, or the same
     * month/day of that year when it repeats annually.
     */
    public function dateIn(int $year): ?CarbonImmutable
    {
        if ($this->recurs_annually) {
            return CarbonImmutable::create($year, $this->date->month, $this->date->day, 0, 0, 0);
        }

        return $this->date->year === $year ? $this->date : null;
    }

    /**
     * Rows that can affect the given year range: recurring ones always, plus
     * the one-off ones dated inside it.
     */
    public function scopeAffectingYears(Builder $query, int $fromYear, int $toYear): Builder
    {
        return $query->where(function (Builder $query) use ($fromYear, $toYear) {
            $query->where('recurs_annually', true)
                ->orWhereBetween('date', ["{$fromYear}-01-01", "{$toYear}-12-31"]);
        });
    }
}
