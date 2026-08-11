<?php

namespace App\Actions\Auth;

use App\Enums\UserRole;
use App\Enums\WorkspacePlan;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Registers the first user of a new workspace: creates the workspace, its
 * admin user, and the matching team_member (so legal_cases.responsible_id
 * has someone to point to from the very first case) atomically.
 */
class RegisterUser
{
    /**
     * @param  array{name: string, email: string, password: string, workspace_name?: string|null}  $data
     */
    public function execute(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $workspace = Workspace::query()->create([
                'name' => ($data['workspace_name'] ?? null) ?: 'Escritório de '.$data['name'],
                'plan' => WorkspacePlan::Individual,
                // Fato gravado sempre, mesmo com BILLING_ENABLED desligado —
                // só passa a valer quando a flag liga a fiscalização (ver
                // WorkspaceBillingStatusCalculator e config/billing.php).
                'trial_ends_at' => now()->addDays(config('billing.trial_days')),
            ]);

            $user = User::query()->create([
                'workspace_id' => $workspace->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => UserRole::Admin,
            ]);

            // workspace_id can't come from mass assignment here: the trait's
            // auto-fill hook needs an authenticated user, and registration
            // happens before login — so the relation is set explicitly.
            $teamMember = new TeamMember([
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ]);
            $teamMember->workspace()->associate($workspace);
            $teamMember->save();

            return $user;
        });
    }
}
