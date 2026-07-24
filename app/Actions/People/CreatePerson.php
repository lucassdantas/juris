<?php

namespace App\Actions\People;

use App\Models\Person;

class CreatePerson
{
    /**
     * @param  array<string, mixed>  $data  already validated by StorePersonRequest
     */
    public function execute(array $data): Person
    {
        return Person::query()->create($data);
    }
}
