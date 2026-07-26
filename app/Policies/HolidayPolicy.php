<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Holiday;
use App\Models\User;

/**
 * Second layer of authorization for the workspace's holiday table.
 *
 * Everyone may LOOK at the calendar, but only admin/lawyer may change it:
 * adding or removing a holiday moves every deadline date the office
 * calculates from then on — the same reasoning that keeps an assistant from
 * deleting a fatal deadline.
 */
class HolidayPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $this->manages($user);
    }

    public function delete(User $user, Holiday $holiday): bool
    {
        return $this->sameWorkspace($user, $holiday) && $this->manages($user);
    }

    private function manages(User $user): bool
    {
        return in_array($user->role, [UserRole::Admin, UserRole::Lawyer], true);
    }

    /**
     * Defence in depth: the global scope should have made this impossible,
     * so a mismatch here means something upstream is wrong.
     */
    private function sameWorkspace(User $user, Holiday $holiday): bool
    {
        return $user->workspace_id === $holiday->workspace_id;
    }
}
