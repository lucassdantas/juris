<?php

use App\Enums\UserRole;
use App\Enums\WorkspacePlan;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\Workspace;

function invitePayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Convidado Teste',
        'email' => 'convidado@example.com',
        'role' => UserRole::Lawyer->value,
    ], $overrides);
}

test('plano Individual barra o segundo convite', function () {
    $workspace = Workspace::factory()->create(['plan' => WorkspacePlan::Individual]);
    $admin = User::factory()->create(['workspace_id' => $workspace->id]);
    TeamMember::factory()->recycle($workspace)->create(['user_id' => $admin->id]);

    $this->actingAs($admin)
        ->post(route('team.invite'), invitePayload())
        ->assertSessionHasErrors('email');

    expect(User::query()->where('email', 'convidado@example.com')->exists())->toBeFalse();
});

test('plano Escritório não tem teto de assentos', function () {
    $workspace = Workspace::factory()->create(['plan' => WorkspacePlan::Office]);
    $admin = User::factory()->create(['workspace_id' => $workspace->id]);
    TeamMember::factory()->recycle($workspace)->create(['user_id' => $admin->id]);

    $this->actingAs($admin)
        ->post(route('team.invite'), invitePayload())
        ->assertSessionHasNoErrors();

    expect(User::query()->where('email', 'convidado@example.com')->exists())->toBeTrue();
});

test('reativar no plano Individual com o admin já ocupando o único assento é barrado', function () {
    $workspace = Workspace::factory()->create(['plan' => WorkspacePlan::Individual]);
    $admin = User::factory()->create(['workspace_id' => $workspace->id]);
    TeamMember::factory()->recycle($workspace)->create(['user_id' => $admin->id]);

    $deactivated = User::factory()->create([
        'workspace_id' => $workspace->id,
        'role' => UserRole::Lawyer,
        'deactivated_at' => now(),
    ]);
    $member = TeamMember::factory()->recycle($workspace)->create(['user_id' => $deactivated->id]);

    $this->actingAs($admin)
        ->post(route('team.reactivate', $member))
        ->assertSessionHasErrors('seats');

    expect($deactivated->fresh()->deactivated_at)->not->toBeNull();
});
