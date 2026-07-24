<?php

namespace App\Models;

use App\Enums\WorkspacePlan;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasPublicUuid;
use Database\Factories\WorkspaceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Workspace extends Model
{
    /** @use HasFactory<WorkspaceFactory> */
    use Auditable, HasFactory, HasPublicUuid;

    protected $fillable = [
        'name',
        'plan',
        'trial_ends_at',
        'is_founding_partner',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'plan' => WorkspacePlan::class,
            'trial_ends_at' => 'datetime',
            'is_founding_partner' => 'boolean',
            'settings' => 'array',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
