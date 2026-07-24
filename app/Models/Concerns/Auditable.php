<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Append-only audit trail for legally/financially sensitive models.
 * Records who changed what (old/new values) on create, update and delete.
 */
trait Auditable
{
    protected static function bootAuditable(): void
    {
        static::created(fn (Model $model) => static::writeAudit($model, 'created', [], $model->auditableValues($model->getAttributes())));

        static::updated(function (Model $model) {
            $changes = $model->auditableValues($model->getChanges());

            if ($changes === []) {
                return;
            }

            $old = $model->auditableValues(
                array_intersect_key($model->getOriginal(), $changes)
            );

            static::writeAudit($model, 'updated', $old, $changes);
        });

        static::deleted(fn (Model $model) => static::writeAudit($model, 'deleted', $model->auditableValues($model->getAttributes()), []));
    }

    /**
     * Attributes that must never reach the audit log.
     *
     * @return list<string>
     */
    protected function auditExcluded(): array
    {
        return array_merge(
            ['password', 'remember_token', 'updated_at', 'created_at'],
            $this->getHidden(),
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    protected function auditableValues(array $attributes): array
    {
        return array_diff_key($attributes, array_flip($this->auditExcluded()));
    }

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    protected static function writeAudit(Model $model, string $event, array $old, array $new): void
    {
        AuditLog::query()->create([
            'workspace_id' => $model->workspace_id ?? Auth::user()?->workspace_id,
            'user_id' => Auth::id(),
            'action' => Str::snake(class_basename($model)).'.'.$event,
            'auditable_type' => $model->getMorphClass(),
            'auditable_id' => $model->getKey(),
            'old_values' => $old === [] ? null : $old,
            'new_values' => $new === [] ? null : $new,
            'request_id' => request()?->attributes->get('request_id'),
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'created_at' => now(),
        ]);
    }
}
