<?php

namespace App\Models;

use App\Enums\WorkspaceExportStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\Concerns\HasPublicUuid;
use Carbon\CarbonImmutable;
use Database\Factories\WorkspaceExportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One request to download the whole workspace — every pessoa, processo,
 * andamento, compromisso, lançamento and document file, zipped. The single
 * most sensitive artifact the app ever produces, so it is guarded exactly
 * like a document (ADR 005): private disk, random path, download only
 * through the authenticated route, and here also a short expiry.
 */
class WorkspaceExport extends Model
{
    /** @use HasFactory<WorkspaceExportFactory> */
    use Auditable, BelongsToWorkspace, HasFactory, HasPublicUuid;

    protected $fillable = [
        'requested_by',
        'status',
        'disk',
        'path',
        'size_bytes',
        'error',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => WorkspaceExportStatus::class,
            'expires_at' => 'datetime',
        ];
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function markProcessing(): void
    {
        $this->update(['status' => WorkspaceExportStatus::Processing]);
    }

    public function markReady(string $disk, string $path, int $sizeBytes): void
    {
        $this->update([
            'status' => WorkspaceExportStatus::Ready,
            'disk' => $disk,
            'path' => $path,
            'size_bytes' => $sizeBytes,
            'expires_at' => CarbonImmutable::now()->addHours(72),
        ]);
    }

    public function markFailed(string $error): void
    {
        $this->update([
            'status' => WorkspaceExportStatus::Failed,
            'error' => $error,
        ]);
    }
}
