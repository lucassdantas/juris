<?php

use App\Enums\UserRole;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function seatedMember(User $workspaceOwner, UserRole $role = UserRole::Lawyer): TeamMember
{
    $user = User::factory()->create(['workspace_id' => $workspaceOwner->workspace_id, 'role' => $role]);

    return TeamMember::factory()->recycle($workspaceOwner->workspace)->create(['user_id' => $user->id]);
}

test('admin troca o papel de um usuário ativo', function () {
    $admin = User::factory()->create();
    $member = seatedMember($admin, UserRole::Assistant);

    $this->actingAs($admin)
        ->put(route('team.change-role', $member), ['role' => UserRole::Lawyer->value])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($member->user->fresh()->role)->toBe(UserRole::Lawyer);
});

test('não é possível rebaixar o único admin do escritório', function () {
    $admin = User::factory()->create();
    $member = TeamMember::factory()->recycle($admin->workspace)->create(['user_id' => $admin->id]);

    $this->actingAs($admin)
        ->put(route('team.change-role', $member), ['role' => UserRole::Lawyer->value])
        ->assertSessionHasErrors('role');

    expect($admin->fresh()->role)->toBe(UserRole::Admin);
});

test('trocar o papel de um segundo admin para outro papel é permitido', function () {
    $admin = User::factory()->create();
    $secondAdmin = seatedMember($admin, UserRole::Admin);

    $this->actingAs($admin)
        ->put(route('team.change-role', $secondAdmin), ['role' => UserRole::Lawyer->value])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($secondAdmin->user->fresh()->role)->toBe(UserRole::Lawyer);
});

test('desativar revoga o acesso sem apagar o cadastro nem quem ele foi responsável', function () {
    $admin = User::factory()->create();
    $member = seatedMember($admin);

    $this->actingAs($admin)->post(route('team.deactivate', $member))->assertRedirect();

    $member->refresh();
    expect($member->user->fresh()->deactivated_at)->not->toBeNull()
        ->and($member->status()->value)->toBe('desativado')
        ->and(TeamMember::count())->toBe(1);
});

test('não é possível desativar o único admin do escritório', function () {
    $admin = User::factory()->create();
    $member = TeamMember::factory()->recycle($admin->workspace)->create(['user_id' => $admin->id]);

    $this->actingAs($admin)->post(route('team.deactivate', $member))->assertSessionHasErrors('user');

    expect($admin->fresh()->deactivated_at)->toBeNull();
});

test('reativar devolve o acesso', function () {
    $admin = User::factory()->create();
    $member = seatedMember($admin);
    $this->actingAs($admin)->post(route('team.deactivate', $member));

    $this->actingAs($admin)->post(route('team.reactivate', $member))->assertRedirect();

    expect($member->user->fresh()->deactivated_at)->toBeNull();
});

test('um usuário desativado não consegue logar', function () {
    $admin = User::factory()->create();
    $member = seatedMember($admin);
    $user = $member->user;
    $user->update(['password' => bcrypt('segredo-forte')]);

    $this->actingAs($admin)->post(route('team.deactivate', $member));

    // /login fica atrás do middleware "guest" — sai da sessão do admin
    // antes, como um browser real do usuário desativado faria.
    $this->post(route('logout'));

    $this->post(route('login'), ['email' => $user->email, 'password' => 'segredo-forte'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('desativar encerra a sessão aberta do usuário na hora', function () {
    $admin = User::factory()->create();
    $member = seatedMember($admin);
    $user = $member->user;

    // Simula uma sessão de banco já aberta para o usuário (driver "database"
    // em produção — o teste usa a tabela sessions diretamente).
    DB::table('sessions')->insert([
        'id' => 'sessao-de-teste',
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'pest',
        'payload' => base64_encode('dados'),
        'last_activity' => now()->timestamp,
    ]);

    $this->actingAs($admin)->post(route('team.deactivate', $member));

    expect(DB::table('sessions')->where('user_id', $user->id)->exists())->toBeFalse();
});

test('isolamento de tenant: trocar papel e desativar um team_member de outro escritório dá 404', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();
    $foreignMember = seatedMember($theirs);

    $this->actingAs($mine)->put(route('team.change-role', $foreignMember), ['role' => UserRole::Lawyer->value])->assertNotFound();
    $this->actingAs($mine)->post(route('team.deactivate', $foreignMember))->assertNotFound();

    expect($foreignMember->user->fresh()->deactivated_at)->toBeNull();
});
