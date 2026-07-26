<?php

namespace App\Actions\Holidays;

use App\Models\Holiday;
use App\Models\User;

class CreateHoliday
{
    /**
     * @param  array<string, mixed>  $data  already validated
     */
    public function execute(array $data, User $actor): Holiday
    {
        return Holiday::query()->create([
            ...$data,
            'created_by' => $actor->id,
        ]);
    }
}
