<?php

namespace App\Models;

use App\Enums\TeamMemberStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\Concerns\HasPublicUuid;
use App\Support\Team\TeamMemberStatusCalculator;
use Database\Factories\TeamMemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A lawyer or staff member of the workspace. May or may not have a login
 * (user_id null = "responsável sem acesso" — a free correspondent).
 *
 * Legal cases point here, never directly at User: promoting a responsible
 * to a seat is creating a User and filling user_id, with no need to touch
 * legal_cases.responsible_id.
 */
class TeamMember extends Model
{
    /** @use HasFactory<TeamMemberFactory> */
    use BelongsToWorkspace, HasFactory, HasPublicUuid, SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'oab_number',
        'email',
        'phone',
        'title',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function casesResponsible(): HasMany
    {
        return $this->hasMany(LegalCase::class, 'responsible_id');
    }

    /**
     * Sem acesso/pendente/ativo/desativado, derivado no instante em que é
     * chamado — nunca uma coluna própria (TeamMemberStatusCalculator carrega
     * o raciocínio completo).
     */
    public function status(): TeamMemberStatus
    {
        return TeamMemberStatusCalculator::statusFor(
            $this->user_id !== null,
            $this->user?->email_verified_at,
            $this->user?->deactivated_at,
        );
    }
}
