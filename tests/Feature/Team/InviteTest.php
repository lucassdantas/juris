<?php

use App\Enums\UserRole;
use App\Models\TeamMember;
use App\Models\User;
use App\Notifications\InviteToWorkspace;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

test('convidar alguém novo cria um usuário pendente e um team_member ligado a ele', function () {
    Notification::fake();
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('team.invite'), [
            'name' => 'Beatriz Alves',
            'email' => 'beatriz@example.com',
            'role' => UserRole::Lawyer->value,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $invited = User::query()->where('email', 'beatriz@example.com')->sole();
    $member = TeamMember::query()->where('name', 'Beatriz Alves')->sole();

    expect($invited->workspace_id)->toBe($admin->workspace_id)
        ->and($invited->role)->toBe(UserRole::Lawyer)
        ->and($invited->email_verified_at)->toBeNull()
        ->and($invited->invited_by)->toBe($admin->id)
        ->and($member->user_id)->toBe($invited->id)
        ->and($member->status()->value)->toBe('pendente');

    Notification::assertSentTo($invited, InviteToWorkspace::class);
    Notification::assertNotSentTo($invited, ResetPassword::class);
});

test('aceitar o convite define a senha, verifica o e-mail e permite logar', function () {
    Notification::fake();
    $admin = User::factory()->create();

    $this->actingAs($admin)->post(route('team.invite'), [
        'name' => 'Carlos Souza',
        'email' => 'carlos@example.com',
        'role' => UserRole::Assistant->value,
    ]);

    $invited = User::query()->where('email', 'carlos@example.com')->sole();

    // O admin autenticado sai antes de aceitar o convite: /reset-password
    // fica atrás do middleware "guest" — um browser real do convidado nunca
    // teria a sessão do admin.
    $this->post(route('logout'));

    Notification::assertSentTo($invited, InviteToWorkspace::class, function (InviteToWorkspace $notification) use ($invited) {
        $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $invited->email,
            'password' => 'segredo-forte',
            'password_confirmation' => 'segredo-forte',
        ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

        return true;
    });

    expect($invited->fresh()->email_verified_at)->not->toBeNull();

    $this->post(route('login'), ['email' => 'carlos@example.com', 'password' => 'segredo-forte'])
        ->assertRedirect(route('dashboard', absolute: false));
});

test('promover um responsável sem acesso liga o user existente sem duplicar a linha', function () {
    Notification::fake();
    $admin = User::factory()->create();
    $member = TeamMember::factory()->withoutAccess()->recycle($admin->workspace)->create(['name' => 'Diego Prado']);

    $this->actingAs($admin)
        ->post(route('team.invite'), [
            'team_member_id' => $member->id,
            'email' => 'diego@example.com',
            'role' => UserRole::Assistant->value,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(TeamMember::count())->toBe(1);

    $member->refresh();
    expect($member->user_id)->not->toBeNull()
        ->and($member->name)->toBe('Diego Prado')
        ->and($member->status()->value)->toBe('pendente');
});

test('não é possível convidar um team_member que já tem acesso', function () {
    Notification::fake();
    $admin = User::factory()->create();
    $seatedUser = User::factory()->create(['workspace_id' => $admin->workspace_id]);
    $member = TeamMember::factory()->recycle($admin->workspace)->create(['user_id' => $seatedUser->id]);

    $this->actingAs($admin)
        ->post(route('team.invite'), [
            'team_member_id' => $member->id,
            'email' => 'outro@example.com',
            'role' => UserRole::Assistant->value,
        ])
        ->assertSessionHasErrors('team_member_id');

    expect(User::count())->toBe(2);
});

test('e-mail já cadastrado em qualquer escritório é recusado, não vira erro 500', function () {
    Notification::fake();
    $admin = User::factory()->create();
    $existing = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('team.invite'), [
            'name' => 'Fulano',
            'email' => $existing->email,
            'role' => UserRole::Assistant->value,
        ])
        ->assertSessionHasErrors('email');

    expect(User::count())->toBe(2);
});

test('reenviar convite dispara a notificação de novo para quem ainda está pendente', function () {
    Notification::fake();
    $admin = User::factory()->create();
    $this->actingAs($admin)->post(route('team.invite'), [
        'name' => 'Gina Melo',
        'email' => 'gina@example.com',
        'role' => UserRole::Assistant->value,
    ]);
    $member = TeamMember::query()->where('name', 'Gina Melo')->sole();

    // O broker de "esqueci a senha" do Laravel já recusa reenviar antes de
    // 60s para o mesmo e-mail — viaja no tempo para além disso, como um
    // reenvio de verdade aconteceria.
    $this->travel(61)->seconds();

    $this->actingAs($admin)->post(route('team.resend-invite', $member))->assertRedirect();

    Notification::assertSentToTimes($member->user, InviteToWorkspace::class, 2);
});
