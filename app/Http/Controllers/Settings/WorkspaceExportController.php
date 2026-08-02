<?php

namespace App\Http\Controllers\Settings;

use App\Enums\WorkspaceExportStatus;
use App\Http\Controllers\Controller;
use App\Jobs\BuildWorkspaceExport;
use App\Models\WorkspaceExport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Configurações → Meus dados: the portability button (LGPD art. 18, V) — a
 * full copy of the workspace's own data, on demand. Distinct from ADR 006's
 * infrastructure backup: this is the office downloading its own data, not
 * you restoring a disaster.
 */
class WorkspaceExportController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', WorkspaceExport::class);

        $exports = WorkspaceExport::query()
            ->where('requested_by', $request->user()->id)
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (WorkspaceExport $export) => [
                'uuid' => $export->uuid,
                'status' => $export->status->value,
                'status_label' => $export->status->label(),
                'size_bytes' => $export->size_bytes,
                'error' => $export->error,
                'requested_at' => $export->created_at->toIso8601String(),
                'expires_at' => $export->expires_at?->toIso8601String(),
                'expired' => $export->isExpired(),
            ]);

        return Inertia::render('settings/data-export', [
            'exports' => $exports,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', WorkspaceExport::class);

        $export = WorkspaceExport::query()->create([
            'requested_by' => $request->user()->id,
            'status' => WorkspaceExportStatus::Queued,
        ]);

        BuildWorkspaceExport::dispatch($export);

        return back()->with('success', 'Exportação solicitada — você recebe um aviso no sino e por e-mail quando estiver pronta.');
    }

    public function download(WorkspaceExport $workspace_export): StreamedResponse
    {
        $this->authorize('download', $workspace_export);

        if ($workspace_export->status !== WorkspaceExportStatus::Ready || $workspace_export->isExpired() || $workspace_export->path === null) {
            abort(404);
        }

        return Storage::disk($workspace_export->disk)->download(
            $workspace_export->path,
            'juris-exportacao-'.$workspace_export->created_at->format('Y-m-d').'.zip',
        );
    }
}
