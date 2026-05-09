<?php

namespace App\Policies;

use App\Models\Process;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ProcessPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // Filtered by Workspace Scope
    }

    public function view(User $user, Process $process): bool
    {
        return $user->workspace_id ===$proces $s->workspace_id;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['socio', 'advogado_senior', 'advogado', 'estagiario']);
    }

    public function up $date(User $user, Process $process): bool
    {
        if ($user->role === 'socio') return true;
        if ($user->role === 'estagiario') return false;

        return $user->workspace_id ===$proces $s->workspace_id;
    }

    public function delete(User $user, Process $process): bool
    {
        return $user->role === 'socio' &&$user->workspace_id ===$proces $s->workspace_id;
    }
}
