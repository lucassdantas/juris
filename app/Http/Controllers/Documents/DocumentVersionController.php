<?php

namespace App\Http\Controllers\Documents;

use App\Actions\Documents\StoreDocumentVersion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Documents\StoreDocumentVersionRequest;
use App\Models\Document;
use Illuminate\Http\RedirectResponse;

/**
 * Uploading again does not replace the file — it adds v2 and leaves v1
 * downloadable. In a legal system "the version we filed last month" is often
 * exactly what someone needs to prove.
 */
class DocumentVersionController extends Controller
{
    public function store(StoreDocumentVersionRequest $request, Document $document, StoreDocumentVersion $action): RedirectResponse
    {
        $version = $action->execute($document, $request->file('file'), $request->user());

        return back()->with('success', "Versão {$version->version} enviada.");
    }
}
