<?php

namespace App\Jobs;

use App\Models\WorkspaceExport;
use App\Notifications\WorkspaceExportReady;
use App\Support\Exports\WorkspaceArchive;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Builds the ZIP behind a WorkspaceExport and marks the row ready — off the
 * request/response cycle, because reading every table and copying every
 * document file for a real office takes minutes, not milliseconds, and a
 * synchronous request here would tie up a PHP-FPM worker (or time out) long
 * before it's done.
 */
class BuildWorkspaceExport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 600;

    public function __construct(public WorkspaceExport $export) {}

    public function handle(WorkspaceArchive $archive): void
    {
        $this->export->markProcessing();

        Storage::disk('exports')->makeDirectory('');

        $path = "{$this->export->uuid}.zip";
        $sizeBytes = $archive->build($this->export->workspace, Storage::disk('exports')->path($path));

        $this->export->markReady('exports', $path, $sizeBytes);

        $this->export->requestedBy?->notify(new WorkspaceExportReady($this->export));
    }

    /**
     * A failed row is a promise kept, not a silent hang: the admin who asked
     * sees "Falhou" instead of "Na fila" forever.
     */
    public function failed(Throwable $exception): void
    {
        $this->export->markFailed($exception->getMessage());
    }
}
