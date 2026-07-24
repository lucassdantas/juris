<?php

namespace App\Models\Concerns;

use App\Models\Workspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Tenant scoping. Every model holding customer data MUST use this trait.
 *
 * - Global scope: queries only return rows of the authenticated user's workspace.
 * - Creating: workspace_id is filled automatically from the authenticated user.
 *
 * Never disable the scope in application code. The only legitimate bypass is
 * inside jobs/commands that explicitly iterate workspaces via
 * Model::withoutGlobalScope('workspace').
 */
trait BelongsToWorkspace
{
    protected static function bootBelongsToWorkspace(): void
    {
        static::addGlobalScope('workspace', function (Builder $builder) {
            $user = Auth::user();

            if ($user?->workspace_id) {
                $builder->where(
                    $builder->getModel()->qualifyColumn('workspace_id'),
                    $user->workspace_id
                );
            }
        });

        static::creating(function (Model $model) {
            if (blank($model->workspace_id) && Auth::user()?->workspace_id) {
                $model->workspace_id = Auth::user()->workspace_id;
            }
        });
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }
}
