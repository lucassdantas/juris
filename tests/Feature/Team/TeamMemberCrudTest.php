<?php

use App\Models\TeamMember;
use App\Models\User;

test('an admin cadastra um responsável sem acesso', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('team.store'), [
            'name' => 'Dr. Fábio Ramos',
            'oab_number' => 'OAB/SP 90.100',
            'phone' => '11988887777',
            'title' => 'Correspondente',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $member = TeamMember::query()->where('name', 'Dr. Fábio Ramos')->sole();

    expect($member->workspace_id)->toBe($admin->workspace_id)
        ->and($member->user_id)->toBeNull()
        ->and($member->status()->value)->toBe('sem_acesso');
});

test('validação recusa cadastro sem nome', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('team.store'), ['name' => ''])
        ->assertSessionHasErrors('name');

    expect(TeamMember::count())->toBe(0);
});

test('editar atualiza os dados de cadastro', function () {
    $admin = User::factory()->create();
    $member = TeamMember::factory()->withoutAccess()->recycle($admin->workspace)->create(['name' => 'Nome Antigo']);

    $this->actingAs($admin)
        ->put(route('team.update', $member), [
            'name' => 'Nome Novo',
            'title' => 'Estagiário',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($member->fresh())->name->toBe('Nome Novo')->title->toBe('Estagiário');
});

test('remover só é permitido para quem nunca teve acesso', function () {
    $admin = User::factory()->create();
    $withoutAccess = TeamMember::factory()->withoutAccess()->recycle($admin->workspace)->create();
    $seatedUser = User::factory()->create(['workspace_id' => $admin->workspace_id]);
    $withAccess = TeamMember::factory()->recycle($admin->workspace)->create(['user_id' => $seatedUser->id]);

    $this->actingAs($admin)->delete(route('team.destroy', $withoutAccess))->assertRedirect();
    $this->actingAs($admin)->delete(route('team.destroy', $withAccess))->assertForbidden();

    expect(TeamMember::count())->toBe(1)
        ->and(TeamMember::withTrashed()->count())->toBe(2);
});

test('isolamento de tenant: editar, remover e ver o cadastro de outro escritório dá 404', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();
    $foreign = TeamMember::factory()->withoutAccess()->recycle($theirs->workspace)->create();

    $this->actingAs($mine)->put(route('team.update', $foreign), ['name' => 'Invasão'])->assertNotFound();
    $this->actingAs($mine)->delete(route('team.destroy', $foreign))->assertNotFound();

    expect(TeamMember::withoutGlobalScope('workspace')->count())->toBe(1);
});
