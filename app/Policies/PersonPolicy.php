<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Person;
use App\Models\User;

/**
 * Second layer of authorization. The workspace global scope already makes
 * other firms' data unreachable; this decides what each ROLE may do with
 * the data of its own firm.
 */
class PersonPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Person $person): bool
    {
        return $this->sameWorkspace($user, $person);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Person $person): bool
    {
        return $this->sameWorkspace($user, $person);
    }

    /**
     * Assistants may register and edit people, but not remove them —
     * deleting a party wipes history that a case may depend on.
     */
    public function delete(User $user, Person $person): bool
    {
        return $this->sameWorkspace($user, $person)
            && in_array($user->role, [UserRole::Admin, UserRole::Lawyer], true);
    }

    /**
     * Defence in depth: the global scope should have made this impossible,
     * so a mismatch here means something upstream is wrong.
     */
    private function sameWorkspace(User $user, Person $person): bool
    {
        return $user->workspace_id === $person->workspace_id;
    }
}
