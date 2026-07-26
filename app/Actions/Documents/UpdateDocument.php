<?php

namespace App\Actions\Documents;

use App\Models\Document;

/**
 * Edits the metadata of a document (title, description, case, template flag).
 * The file itself is never touched here — replacing it means a new version.
 */
class UpdateDocument
{
    /**
     * @param  array<string, mixed>  $data  already validated
     */
    public function execute(Document $document, array $data): Document
    {
        $document->update($data);

        return $document;
    }
}
