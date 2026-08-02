<?php

namespace App\Console\Commands;

use App\Models\WorkspaceExport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * A full-workspace ZIP sitting on disk indefinitely is pure liability — this
 * deletes the file and the row together once expires_at passes. Refazer a
 * exportação depois é barato; guardar cópias completas do escritório não é.
 */
class PruneWorkspaceExports extends Command
{
    protected $signature = 'exports:prune';

    protected $description = 'Apaga exportações de dados do workspace expiradas — arquivo e linha juntos.';

    public function handle(): int
    {
        $expired = WorkspaceExport::query()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->get();

        foreach ($expired as $export) {
            if ($export->disk !== null && $export->path !== null) {
                Storage::disk($export->disk)->delete($export->path);
            }

            $export->delete();
        }

        $this->info("{$expired->count()} exportação(ões) expirada(s) removida(s).");

        return self::SUCCESS;
    }
}
