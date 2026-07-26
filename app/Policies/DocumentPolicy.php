<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Document;
use App\Models\User;

/**
 * Second layer of authorization for documents. The workspace global scope
 * already makes another firm's documents unreachable (404); this decides what
 * each role may do with its own firm's files.
 *
 * Downloading is `view`: the download route is the ONLY way to reach the bytes,
 * since the disk lives outside the webroot and has no public URL.
 */
class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Document $document): bool
    {
        return $this->sameWorkspace($user, $document);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Document $document): bool
    {
        return $this->sameWorkspace($user, $document);
    }

    /**
     * Removing a document destroys the record of a piece of evidence — an
     * admin/lawyer decision, never an assistant's (same spirit as deleting a
     * fatal deadline or archiving a case).
     */
    public function delete(User $user, Document $document): bool
    {
        return $this->sameWorkspace($user, $document)
            && in_array($user->role, [UserRole::Admin, UserRole::Lawyer], true);
    }

    /**
     * Defence in depth: the global scope should have made this impossible,
     * so a mismatch here means something upstream is wrong.
     */
    private function sameWorkspace(User $user, Document $document): bool
    {
        return $user->workspace_id === $document->workspace_id;
    }
}
