<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\WorkspaceExport;

/**
 * A single ZIP here is the whole firm. Only admin requests one, and only the
 * admin who requested a given export may download it — narrower than every
 * other Policy in the app on purpose, the same way DocumentPolicy narrows
 * deletion to admin/advogado but tighter still, because there is no
 * legitimate reason for two different admins to share one download link.
 */
class WorkspaceExportPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function download(User $user, WorkspaceExport $export): bool
    {
        return $this->isAdmin($user)
            && $user->workspace_id === $export->workspace_id
            && $user->id === $export->requested_by;
    }

    private function isAdmin(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }
}
