<?php

use App\Enums\WorkspacePlan;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Team\SeatLimitGuard;

test('plano sem teto nunca excede', function () {
    $workspace = Workspace::factory()->create(['plan' => WorkspacePlan::Office]);

    expect(SeatLimitGuard::wouldExceedPlanLimit($workspace, WorkspacePlan::Office))->toBeFalse();
});

test('Individual com 0 assentos ocupados ainda cabe 1', function () {
    $workspace = Workspace::factory()->create(['plan' => WorkspacePlan::Individual]);

    expect(SeatLimitGuard::wouldExceedPlanLimit($workspace, WorkspacePlan::Individual))->toBeFalse();
});

test('Individual com 1 assento ocupado já excede', function () {
    $workspace = Workspace::factory()->create(['plan' => WorkspacePlan::Individual]);
    $admin = User::factory()->create(['workspace_id' => $workspace->id]);
    TeamMember::factory()->recycle($workspace)->create(['user_id' => $admin->id]);

    expect(SeatLimitGuard::wouldExceedPlanLimit($workspace, WorkspacePlan::Individual))->toBeTrue();
});
