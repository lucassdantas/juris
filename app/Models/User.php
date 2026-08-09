<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Models\Concerns\HasPublicUuid;
use App\Notifications\InviteToWorkspace;
use Database\Factories\UserFactory;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * User is workspace-bound but does NOT use the BelongsToWorkspace global
 * scope: authentication needs cross-workspace lookup by e-mail. Any listing
 * of users in the app must scope explicitly (see scopeInWorkspaceOf).
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPublicUuid, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'workspace_id',
        'role',
        'oab_number',
        // Sensíveis, mas nunca alcançados por $request->validated() de um
        // FormRequest de usuário comum — só as Actions da Fase 6
        // (App\Actions\Team) os preenchem, sempre a partir de dados que já
        // passaram por validação própria (papel, existência do convidado).
        'invited_at',
        'invited_by',
        'deactivated_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_staff' => 'boolean',
            'last_login_at' => 'datetime',
            'invited_at' => 'datetime',
            'deactivated_at' => 'datetime',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function teamMember(): HasOne
    {
        return $this->hasOne(TeamMember::class);
    }

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'invited_by');
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isDeactivated(): bool
    {
        return $this->deactivated_at !== null;
    }

    public function isActive(): bool
    {
        return ! $this->isDeactivated();
    }

    /**
     * Convite (fatia 2 da Fase 6) e "esqueci minha senha" (Fase 0) usam o
     * mesmo broker e o mesmo link — só o texto do e-mail muda, conforme o
     * convite já ter sido aceito ou não. Ver
     * docs/decisoes/009-convite-reaproveita-redefinicao-de-senha.md.
     */
    public function sendPasswordResetNotification($token): void
    {
        if ($this->email_verified_at === null) {
            $this->notify(new InviteToWorkspace($token, $this->workspace?->name ?? 'seu escritório'));

            return;
        }

        $this->notify(new ResetPassword($token));
    }
}
