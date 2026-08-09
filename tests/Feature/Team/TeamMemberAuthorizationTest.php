<?php

use App\Enums\UserRole;
use App\Models\TeamMember;
use App\Models\User;

test('advogado e assistente veem a lista de equipe', function (UserRole $role) {
    $user = User::factory()->create(['role' => $role]);
    TeamMember::factory()->withoutAccess()->recycle($user->workspace)->create();

    $this->actingAs($user)->get(route('team.index'))->assertOk();
})->with([UserRole::Lawyer, UserRole::Assistant]);

test('advogado e assistente não conseguem cadastrar, editar, remover ou convidar', function (UserRole $role) {
    $user = User::factory()->create(['role' => $role]);
    $member = TeamMember::factory()->withoutAccess()->recycle($user->workspace)->create();

    $this->actingAs($user)->post(route('team.store'), ['name' => 'Alguém'])->assertForbidden();
    $this->actingAs($user)->put(route('team.update', $member), ['name' => 'Outro'])->assertForbidden();
    $this->actingAs($user)->delete(route('team.destroy', $member))->assertForbidden();
    $this->actingAs($user)->post(route('team.invite'), [
        'name' => 'Convidado',
        'email' => 'convidado@example.com',
        'role' => UserRole::Assistant->value,
    ])->assertForbidden();

    expect(TeamMember::count())->toBe(1);
})->with([UserRole::Lawyer, UserRole::Assistant]);

test('advogado e assistente não conseguem trocar papel, desativar ou reativar', function (UserRole $role) {
    $actor = User::factory()->create(['role' => $role]);
    $seatedUser = User::factory()->create(['workspace_id' => $actor->workspace_id, 'role' => UserRole::Lawyer]);
    $member = TeamMember::factory()->recycle($actor->workspace)->create(['user_id' => $seatedUser->id]);

    $this->actingAs($actor)->put(route('team.change-role', $member), ['role' => UserRole::Assistant->value])->assertForbidden();
    $this->actingAs($actor)->post(route('team.deactivate', $member))->assertForbidden();
    $this->actingAs($actor)->post(route('team.resend-invite', $member))->assertForbidden();

    expect($seatedUser->fresh()->role)->toBe(UserRole::Lawyer);
})->with([UserRole::Lawyer, UserRole::Assistant]);
