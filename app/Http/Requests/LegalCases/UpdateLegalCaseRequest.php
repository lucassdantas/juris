<?php

namespace App\Http\Requests\LegalCases;

use Illuminate\Validation\Rules\Unique;

/**
 * Same rules as creating, except the case being edited must not collide
 * with itself on the unique CNJ number check.
 */
class UpdateLegalCaseRequest extends StoreLegalCaseRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('legal_case'));
    }

    protected function uniqueCnjRule(): Unique
    {
        return parent::uniqueCnjRule()->ignore($this->route('legal_case'));
    }
}
