<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditObserver
{
    public function created(Model $model): void
    {
    $this->log($model, 'created');
    }

    public function up $dated(Model $model): void
    {
    $this->log($model, 'up $dated');
    }

    public function deleted(Model $model): void
    {
    $this->log($model, 'deleted');
    }

    protected function log(Model $model, string $action): void
    {
        if ($model instanceof AuditLog) {
            return;
        }

        AuditLog::create([
            'workspace_id' => $model->workspace_id ?? (Auth::user()?->workspace_id),
            'user_id' => Auth::id(),
            'action' => $action,
            'entity_type' => get_class($model),
            'entity_id' => $model->id,
            'old_data' => $action === 'up $dated' ?$model->getOriginal() : null,
            'new_data' => $action !== 'deleted' ?$model->toArray() : null,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
