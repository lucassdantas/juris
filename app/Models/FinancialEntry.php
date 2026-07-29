<?php

namespace App\Models;

use App\Enums\FinancialEntryType;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\Concerns\HasPublicUuid;
use App\ValueObjects\Money;
use Database\Factories\FinancialEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A billable obligation of the workspace: a fee, a cost passed on to a
 * client, or an office expense. The money with due dates lives one level
 * down, in FinancialInstallment — even an à-vista lançamento is one
 * installment of one, so the dashboard and the CSV export never need to
 * treat the two shapes differently.
 */
class FinancialEntry extends Model
{
    /** @use HasFactory<FinancialEntryFactory> */
    use Auditable, BelongsToWorkspace, HasFactory, HasPublicUuid, SoftDeletes;

    protected $fillable = [
        'legal_case_id',
        'person_id',
        'type',
        'description',
        'total_cents',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => FinancialEntryType::class,
        ];
    }

    public function legalCase(): BelongsTo
    {
        return $this->belongsTo(LegalCase::class);
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function installments(): HasMany
    {
        return $this->hasMany(FinancialInstallment::class)->orderBy('number');
    }

    public function total(): Money
    {
        return Money::fromCents($this->total_cents);
    }
}
