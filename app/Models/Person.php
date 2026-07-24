<?php

namespace App\Models;

use App\Enums\PersonType;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\Concerns\HasPublicUuid;
use App\ValueObjects\Document;
use App\ValueObjects\DocumentFactory;
use Database\Factories\PersonFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A person or company known to the workspace: client, opposing party,
 * external lawyer, expert. The ROLE is defined per legal case, not here —
 * the same person can be a client in one case and a witness in another.
 */
class Person extends Model
{
    /** @use HasFactory<PersonFactory> */
    use Auditable, BelongsToWorkspace, HasFactory, HasPublicUuid, SoftDeletes;

    protected $fillable = [
        'type',
        'name',
        'display_name',
        'document',
        'email',
        'phone',
        'main_contact',
        'notes',
        'address_zip',
        'address_street',
        'address_number',
        'address_complement',
        'address_district',
        'address_city',
        'address_state',
    ];

    protected function casts(): array
    {
        return [
            'type' => PersonType::class,
        ];
    }

    /**
     * The validated document, or null when none was informed.
     */
    public function document(): ?Document
    {
        return DocumentFactory::tryFromString($this->document);
    }

    public function documentFormatted(): ?string
    {
        return $this->document()?->formatted();
    }

    /** Short name for lists and chips ("Delta" instead of "Construtora Delta S.A."). */
    public function shortName(): string
    {
        return $this->display_name ?: $this->name;
    }

    /**
     * Free-text search over name, display name and document.
     * Digits are stripped from the term so "12.345" matches a stored document.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        $like = '%'.trim($term).'%';
        $digits = preg_replace('/\D/', '', $term) ?? '';

        return $query->where(function (Builder $query) use ($like, $digits) {
            $query->where('name', 'like', $like)
                ->orWhere('display_name', 'like', $like);

            if ($digits !== '') {
                $query->orWhere('document', 'like', '%'.$digits.'%');
            }
        });
    }
}
