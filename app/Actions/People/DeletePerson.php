<?php

namespace App\Actions\People;

use App\Models\Person;

/**
 * Soft delete: legal data is archived, never destroyed. A person removed
 * today may still be referenced by a case's history.
 */
class DeletePerson
{
    public function execute(Person $person): void
    {
        $person->delete();
    }
}
