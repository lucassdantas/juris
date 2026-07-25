<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\LegalCase;
use App\Models\User;

/**
 * Second layer of authorization. The workspace global scope already makes
 * other firms' data unreachable; this decides what each ROLE may do with
 * the data of its own firm. Parties and movements are authorized through
 * `update` on the parent case — they have no policy of their own.
 */
class LegalCasePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, LegalCase $legalCase): bool
    {
        return $this->sameWorkspace($user, $legalCase);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, LegalCase $legalCase): bool
    {
        return $this->sameWorkspace($user, $legalCase);
    }

    /**
     * Assistants may register and edit cases, but not archive them —
     * archiving a case loses its place in the active docket.
     */
    public function archive(User $user, LegalCase $legalCase): bool
    {
        return $this->sameWorkspace($user, $legalCase)
            && in_array($user->role, [UserRole::Admin, UserRole::Lawyer], true);
    }

    /**
     * Defence in depth: the global scope should have made this impossible,
     * so a mismatch here means something upstream is wrong.
     */
    private function sameWorkspace(User $user, LegalCase $legalCase): bool
    {
        return $user->workspace_id === $legalCase->workspace_id;
    }
}
