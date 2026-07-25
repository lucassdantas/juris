<?php

namespace App\Http\Resources;

use App\Models\CaseMovement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CaseMovement
 */
class CaseMovementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'occurred_on' => $this->occurred_on->toDateString(),
            'title' => $this->title,
            'description' => $this->description,
            'source' => $this->source->value,
            'source_label' => $this->source->label(),
            'author' => $this->when($this->author, fn () => $this->author->name),
        ];
    }
}
