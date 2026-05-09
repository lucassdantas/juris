<?php

namespace App\Models\Traits;

use App\Models\Workspace;
use Illuminate\Database\Eloquent\Builder;

trait BelongsToWorkspace
{
    public static function bootBelongsToWorkspace()
    {
        static::addGlobalScope('workspace', function (Builder $builder) {
            if (app()->bound('workspace')) {
            $builder->where('workspace_id', app('workspace')->id);
            }
        });

        static::creating(function ($model) {
            if (app()->bound('workspace') && !$model->workspace_id) {
            $model->workspace_id = app('workspace')->id;
            }
        });
    }

    public function workspace()
    {
        return $this->belongsTo(Workspace::class);
    }
}
