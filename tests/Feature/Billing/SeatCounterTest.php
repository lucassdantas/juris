<?php

use App\Enums\UserRole;
use App\Models\TeamMember;
use App\Models\User;
use App\Support\Billing\SeatCounter;

test('admin conta como um assento assim que o workspace é criado', function () {
    $admin = User::factory()->create();
    TeamMember::factory()->recycle($admin->workspace)->create(['user_id' => $admin->id]);

    expect(SeatCounter::occupiedSeats($admin->workspace))->toBe(1);
});

test('convite pendente já conta como assento — é o login que custa, não o aceite', function () {
    $admin = User::factory()->create();
    TeamMember::factory()->recycle($admin->workspace)->create(['user_id' => $admin->id]);

    $invited = User::factory()->unverified()->create(['workspace_id' => $admin->workspace_id]);
    TeamMember::factory()->recycle($admin->workspace)->create(['user_id' => $invited->id]);

    expect(SeatCounter::occupiedSeats($admin->workspace))->toBe(2);
});

test('responsável sem acesso não conta como assento', function () {
    $admin = User::factory()->create();
    TeamMember::factory()->recycle($admin->workspace)->create(['user_id' => $admin->id]);
    TeamMember::factory()->recycle($admin->workspace)->create(['user_id' => null]);

    expect(SeatCounter::occupiedSeats($admin->workspace))->toBe(1);
});

test('membro desativado deixa de contar como assento', function () {
    $admin = User::factory()->create();
    TeamMember::factory()->recycle($admin->workspace)->create(['user_id' => $admin->id]);

    $deactivated = User::factory()->create(['workspace_id' => $admin->workspace_id, 'role' => UserRole::Lawyer, 'deactivated_at' => now()]);
    TeamMember::factory()->recycle($admin->workspace)->create(['user_id' => $deactivated->id]);

    expect(SeatCounter::occupiedSeats($admin->workspace))->toBe(1);
});

test('conta só assentos do próprio workspace — isolamento de tenant', function () {
    $admin = User::factory()->create();
    TeamMember::factory()->recycle($admin->workspace)->create(['user_id' => $admin->id]);

    $otherAdmin = User::factory()->create();
    TeamMember::factory()->recycle($otherAdmin->workspace)->create(['user_id' => $otherAdmin->id]);

    expect(SeatCounter::occupiedSeats($admin->workspace))->toBe(1)
        ->and(SeatCounter::occupiedSeats($otherAdmin->workspace))->toBe(1);
});
