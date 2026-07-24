<?php

namespace App\Actions\People;

use App\Models\Person;

class UpdatePerson
{
    /**
     * @param  array<string, mixed>  $data  already validated by UpdatePersonRequest
     */
    public function execute(Person $person, array $data): Person
    {
        $person->update($data);

        return $person->refresh();
    }
}
