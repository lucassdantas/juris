<?php

namespace App\Actions\Documents;

use App\Models\Document;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Creates a document together with its first version (v1).
 *
 * Both in one transaction: a document row with no file would show up in the
 * listing as something impossible to download.
 */
class CreateDocument
{
    public function __construct(private readonly StoreDocumentVersion $storeVersion) {}

    /**
     * @param  array<string, mixed>  $data  already validated
     */
    public function execute(array $data, UploadedFile $file, User $actor): Document
    {
        return DB::transaction(function () use ($data, $file, $actor) {
            $document = Document::query()->create([
                'legal_case_id' => $data['legal_case_id'] ?? null,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'is_template' => (bool) ($data['is_template'] ?? false),
                'created_by' => $actor->id,
            ]);

            $this->storeVersion->execute($document, $file, $actor);

            return $document->load('currentVersion');
        });
    }
}
