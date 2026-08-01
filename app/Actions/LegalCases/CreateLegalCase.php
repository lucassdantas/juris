<?php

namespace App\Actions\LegalCases;

use App\Enums\CasePartyRole;
use App\Models\CaseParty;
use App\Models\LegalCase;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateLegalCase
{
    /**
     * @param  array<string, mixed>  $data  already validated by StoreLegalCaseRequest
     */
    public function execute(array $data, User $actor): LegalCase
    {
        return DB::transaction(function () use ($data, $actor) {
            $data['responsible_id'] ??= $actor->teamMember?->id;

            $legalCase = LegalCase::query()->create($data);

            // The client is always a party of its own case, so the two
            // vocabularies (Pessoas' "cliente" and the processo's parties)
            // stay in sync from the moment the case is created.
            // workspace_id intentionally absent — see StoreDocumentVersion.
            CaseParty::query()->create([
                'legal_case_id' => $legalCase->id,
                'person_id' => $legalCase->client_id,
                'role' => CasePartyRole::Client,
                'is_client' => true,
            ]);

            return $legalCase;
        });
    }
}
