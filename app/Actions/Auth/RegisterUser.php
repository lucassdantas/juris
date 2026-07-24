<?php

namespace App\Actions\Auth;

use App\Enums\UserRole;
use App\Enums\WorkspacePlan;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Registers the first user of a new workspace: creates the workspace and
 * its admin user atomically.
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
            ]);

            return User::query()->create([
                'workspace_id' => $workspace->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => UserRole::Admin,
            ]);
        });
    }
}
