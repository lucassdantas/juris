<?php

namespace App\Actions\Documents;

use App\Models\Document;

/**
 * Soft delete: the document leaves the listing, the rows and the files stay.
 *
 * Deliberately NOT erasing the bytes — the same reasoning that archives a case
 * instead of dropping it. A document may be evidence, and "someone deleted it
 * by mistake three months ago" has to be recoverable. The deletion itself is
 * recorded in audit_logs, and only admin/lawyer can do it (DocumentPolicy).
 */
class DeleteDocument
{
    public function execute(Document $document): void
    {
        $document->delete();
    }
}
