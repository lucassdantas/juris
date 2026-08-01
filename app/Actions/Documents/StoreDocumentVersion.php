<?php

namespace App\Actions\Documents;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Writes an uploaded file to the private disk and records it as the next
 * version of a document.
 *
 * The stored name is random and the folder comes from UUIDs — nothing the user
 * typed ever becomes part of a path. That kills path traversal ("../../.env"),
 * collisions between two "contrato.pdf", and guessing a neighbour's file by
 * name. The original name survives only as a column, used when serving the
 * download.
 */
class StoreDocumentVersion
{
    public const DISK = 'documents';

    public function execute(Document $document, UploadedFile $file, User $actor): DocumentVersion
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $directory = "{$document->workspace->uuid}/{$document->uuid}";
        $filename = Str::random(40).'.'.$extension;

        $path = $file->storeAs($directory, $filename, ['disk' => self::DISK]);

        // workspace_id is intentionally absent from $fillable (same as every
        // other tenant-scoped model) — the BelongsToWorkspace trait fills it
        // from the authenticated user. Passing it explicitly here would throw,
        // since Eloquent rejects silently-discarded mass-assigned attributes
        // (AppServiceProvider::boot()).
        return DocumentVersion::query()->create([
            'document_id' => $document->id,
            'version' => $this->nextVersionFor($document),
            'disk' => self::DISK,
            'path' => $path,
            'original_name' => $this->sanitizeName($file->getClientOriginalName()),
            // From the content (finfo), already cross-checked by SafeUpload.
            'mime_type' => (string) $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            // Lets us prove later that the bytes were not swapped underneath.
            'checksum' => hash_file('sha256', $file->getRealPath()),
            'uploaded_by' => $actor->id,
        ]);
    }

    private function nextVersionFor(Document $document): int
    {
        return (int) $document->versions()->max('version') + 1;
    }

    /**
     * The original name is echoed back in the Content-Disposition header on
     * download, so it must not carry a path or control characters.
     */
    private function sanitizeName(string $name): string
    {
        return Str::limit(basename(str_replace('\\', '/', $name)), 255, '');
    }
}
