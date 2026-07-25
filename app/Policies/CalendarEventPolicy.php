<?php

namespace App\Policies;

use App\Enums\CalendarEventType;
use App\Enums\UserRole;
use App\Models\CalendarEvent;
use App\Models\User;

/**
 * Second layer of authorization for agenda events. The workspace global scope
 * already makes other firms' events unreachable (404); this decides what each
 * role may do with its own firm's events.
 */
class CalendarEventPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, CalendarEvent $event): bool
    {
        return $this->sameWorkspace($user, $event);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, CalendarEvent $event): bool
    {
        return $this->sameWorkspace($user, $event);
    }

    /** Completing/reopening a deadline is a routine, low-risk action. */
    public function complete(User $user, CalendarEvent $event): bool
    {
        return $this->sameWorkspace($user, $event);
    }

    /**
     * Deleting a fatal deadline destroys the record that a prazo ever existed —
     * an admin/lawyer decision, never an assistant's (same spirit as archiving
     * a case). Other event types may be deleted by anyone in the workspace.
     */
    public function delete(User $user, CalendarEvent $event): bool
    {
        if (! $this->sameWorkspace($user, $event)) {
            return false;
        }

        if ($event->type === CalendarEventType::FatalDeadline) {
            return in_array($user->role, [UserRole::Admin, UserRole::Lawyer], true);
        }

        return true;
    }

    private function sameWorkspace(User $user, CalendarEvent $event): bool
    {
        return $user->workspace_id === $event->workspace_id;
    }
}
