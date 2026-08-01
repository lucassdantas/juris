<?php

namespace App\Actions\Documents;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\LegalCase;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Copies a template into a case as a brand-new document at v1.
 *
 * The FILE is copied, not shared: editing the copy later (a new version) must
 * never touch the template every other case starts from. Sharing one path
 * between documents would also mean deleting one could break the others.
 */
class DuplicateTemplate
{
    public function execute(Document $template, LegalCase $case, User $actor, ?string $title = null): Document
    {
        $source = $template->currentVersion;

        if ($source === null) {
            throw new RuntimeException('O modelo não tem arquivo para copiar.');
        }

        return DB::transaction(function () use ($template, $case, $actor, $title, $source) {
            $document = Document::query()->create([
                'legal_case_id' => $case->id,
                'title' => $title ?: $template->title,
                'description' => $template->description,
                'is_template' => false,
                'created_by' => $actor->id,
            ]);

            $extension = pathinfo($source->path, PATHINFO_EXTENSION);
            $path = "{$document->workspace->uuid}/{$document->uuid}/".Str::random(40).'.'.$extension;

            Storage::disk($source->disk)->copy($source->path, $path);

            // workspace_id intentionally absent — see StoreDocumentVersion.
            DocumentVersion::query()->create([
                'document_id' => $document->id,
                'version' => 1,
                'disk' => $source->disk,
                'path' => $path,
                'original_name' => $source->original_name,
                'mime_type' => $source->mime_type,
                'size_bytes' => $source->size_bytes,
                // Same bytes, same hash — copied, not re-uploaded.
                'checksum' => $source->checksum,
                'uploaded_by' => $actor->id,
            ]);

            return $document->load('currentVersion');
        });
    }
}
