<?php

namespace App\Models;

use App\Enums\CasePartyRole;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\CasePartyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The role a person plays in a specific case — never on the person itself,
 * since the same person can be a client in one case and a witness in another.
 */
class CaseParty extends Model
{
    /** @use HasFactory<CasePartyFactory> */
    use Auditable, BelongsToWorkspace, HasFactory;

    protected $fillable = [
        'legal_case_id',
        'person_id',
        'role',
        'is_client',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'role' => CasePartyRole::class,
            'is_client' => 'boolean',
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
}
