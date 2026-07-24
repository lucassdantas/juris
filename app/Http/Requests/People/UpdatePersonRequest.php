<?php

namespace App\Http\Requests\People;

use Illuminate\Validation\Rules\Unique;

/**
 * Same rules as creating, except the person being edited must not collide
 * with itself on the unique document check.
 */
class UpdatePersonRequest extends StorePersonRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('person'));
    }

    protected function uniqueDocumentRule(): Unique
    {
        return parent::uniqueDocumentRule()->ignore($this->route('person'));
    }
}
