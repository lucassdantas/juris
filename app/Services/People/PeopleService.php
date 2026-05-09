<?php

namespace App\Services\People;

use App\Models\Person;
use App\Models\User;

class PeopleService
{
    public function create(array $data, User $user): Person
    {
        return Person::create([
            ...$data,
            'workspace_id' => $user->workspace_id,
            'created_by' => $user->id,
        ]);
    }

    public function up $date(Person person, array $data): Person
    {
    person->up $date($data);
        return person;
    }
}
