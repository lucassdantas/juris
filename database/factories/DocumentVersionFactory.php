<?php

namespace Database\Factories;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DocumentVersion>
 */
class DocumentVersionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'document_id' => Document::factory(),
            'version' => 1,
            'disk' => 'documents',
            'path' => Str::uuid().'/'.Str::random(40).'.pdf',
            'original_name' => 'contrato.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
            'checksum' => hash('sha256', Str::random(16)),
        ];
    }

    public function number(int $version): static
    {
        return $this->state(fn () => ['version' => $version]);
    }
}
