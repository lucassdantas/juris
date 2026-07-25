<?php

namespace App\Actions\CaseMovements;

use App\Models\CaseMovement;
use App\Models\LegalCase;
use App\Models\User;

class AddMovement
{
    /**
     * @param  array<string, mixed>  $data  already validated by StoreCaseMovementRequest
     */
    public function execute(LegalCase $legalCase, array $data, User $actor): CaseMovement
    {
        return $legalCase->movements()->create([
            ...$data,
            'created_by' => $actor->id,
        ]);
    }
}
