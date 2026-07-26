<?php

namespace App\Http\Controllers\Documents;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DocumentVersion;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The ONLY door to the bytes of a document.
 *
 * The disk lives outside the webroot, has no public URL and the stored name is
 * random, so there is no way around this route — and this route always runs
 * `auth` + `verified`, the workspace global scope (another firm's document is a
 * 404, never a 403) and the DocumentPolicy.
 */
class DocumentDownloadController extends Controller
{
    /** The current version — what "download this document" means. */
    public function current(Document $document): StreamedResponse
    {
        $this->authorize('view', $document);

        return $this->stream($document->currentVersion);
    }

    /** A specific older version; scoped bindings keep it inside the document. */
    public function version(Document $document, DocumentVersion $version): StreamedResponse
    {
        $this->authorize('view', $document);

        abort_unless($version->document_id === $document->id, 404);

        return $this->stream($version);
    }

    private function stream(?DocumentVersion $version): StreamedResponse
    {
        abort_if($version === null || ! $version->exists(), 404);

        return Storage::disk($version->disk)->download(
            $version->path,
            $version->original_name,
            [
                // Never let a browser sniff its way into treating an upload as
                // something executable; always a download, never a render.
                'X-Content-Type-Options' => 'nosniff',
                'Content-Type' => $version->mime_type,
            ],
        );
    }
}
