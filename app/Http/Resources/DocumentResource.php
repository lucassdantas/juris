<?php

namespace App\Http\Resources;

use App\Models\Document;
use App\Models\DocumentVersion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Document
 */
class DocumentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'title' => $this->title,
            'description' => $this->description,
            'is_template' => $this->is_template,
            'created_at' => $this->created_at?->toIso8601String(),
            'current_version' => $this->whenLoaded(
                'currentVersion',
                fn () => self::version($this->currentVersion),
            ),
            'versions' => $this->whenLoaded(
                'versions',
                fn () => $this->versions->map(fn (DocumentVersion $v) => self::version($v))->all(),
            ),
            'legal_case' => $this->whenLoaded('legalCase', fn () => $this->legalCase ? [
                'uuid' => $this->legalCase->uuid,
                'title' => $this->legalCase->title,
            ] : null),
            'created_by' => $this->whenLoaded('createdBy', fn () => $this->createdBy?->name),
        ];
    }

    /**
     * The file path and the disk are deliberately NOT exposed: the only way to
     * the bytes is the authenticated download route.
     *
     * @return array<string, mixed>|null
     */
    public static function version(?DocumentVersion $version): ?array
    {
        if ($version === null) {
            return null;
        }

        return [
            'version' => $version->version,
            'original_name' => $version->original_name,
            'mime_type' => $version->mime_type,
            'size_bytes' => $version->size_bytes,
            'uploaded_at' => $version->created_at?->toIso8601String(),
            'uploaded_by' => $version->relationLoaded('uploadedBy') ? $version->uploadedBy?->name : null,
        ];
    }
}
