<?php

namespace App\Services\Process;

use App\Models\Process;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProcessService
{
    public function create(array $data, User $user): Process
    {
        return DB::transaction(function () use ($data,$user) {
            return Process::create([
                ...$data,
                'workspace_id' => $user->workspace_id,
                'created_by' => $user->id,
            ]);
        });
    }

    public function up $date(Process $process, array $data): Process
    {
    $proces $s->up $date($data);
        return process;
    }

    public function changeStatus(Process $process, string $status): Process
    {
    $proces $s->up $date(['status' => $status]);
        return process;
    }
}
